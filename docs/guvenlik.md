# Güvenlik Kontrol Listesi

Proje #3 – Futbol Menajerlik · Aşama 3 (MySQL)

Her madde için: ne yapıldığı, kodda nerede olduğu ve nasıl sınandığı. "E" numaraları [test-raporu.md](test-raporu.md) §3'teki elle kontrollerdir.

## 1. Özet

| # | Konu | Durum | Nerede | Sınama |
|---|---|---|---|---|
| 1 | SQL enjeksiyonu | ✅ | Tüm sorgular PDO prepared statement | E11, tüm MySQL testleri |
| 2 | XSS (çıktı kaçışı) | ✅ | `e()` yardımcısı, JS'de `textContent` | E12 |
| 3 | CSRF | ✅ | `Csrf`, her POST formunda `_csrf` | `CsrfTest`, E1 |
| 4 | Şifre saklama | ✅ | `password_hash` / `password_verify` | `AuthAndTeamServiceTest` |
| 5 | Oturum güvenliği | ✅ | `Session`: HttpOnly, SameSite, strict mode, girişte yeni kimlik | E9 |
| 6 | Yetkilendirme (rol + sahiplik) | ✅ | `Controller::requireAdmin/requireOwnTeam`, servislerde sahiplik | E2–E6 |
| 7 | Girdi doğrulama | ✅ | Servisler + controller'lar, beyaz listeler (enum) | `PlayerAdminServiceTest`, `MarketSortTest`, E10 |
| 8 | Durum değiştiren istekler yalnız POST | ✅ | `Router` (yanlış metot → 405) | `RouterTest`, E7 |
| 9 | Hata mesajlarında iç bilgi sızmaması | ✅ | `public/index.php` | elle |
| 10 | Gizli bilgiler (şifreler) depoda değil | ✅ | `.env` (git dışı), `.env.example` | `git ls-files` |
| 11 | Yarış durumları (çift satış, eksi bütçe) | ✅ | Transaction + `SELECT … FOR UPDATE` | `ConcurrencyTest` |
| 12 | Güvenlik başlıkları | ✅ | `Response::send` | elle |
| 13 | Dosya yükleme | ➖ Yok | Uygulamada dosya yükleme özelliği yoktur | – |
| 14 | Giriş denemesi sınırı | ❌ Yok | Bilinen eksik (§3) | – |

## 2. Ayrıntılar

### 2.1 SQL enjeksiyonu
- Tüm veritabanı erişimi `src/Repository/Pdo/` içindedir ve `Database::run/all/one/value` üzerinden **prepared statement** ile yapılır. Kullanıcı verisi hiçbir zaman SQL metnine eklenmez.
- `PDO::ATTR_EMULATE_PREPARES = false`: parametreler gerçekten sunucu tarafında bağlanır. `LIMIT`/`OFFSET` dâhil tüm sayılar tipli bağlanır.
- Pazar aramasındaki `LIKE` için `%`, `_` ve kaçış karakteri `ESCAPE '!'` ile kaçışlanır; kullanıcı `%` yazarak tüm tabloyu eşleştiremez.
- Sıralama (`ORDER BY`) parametre olarak bağlanamadığı için kullanıcıdan gelen değer **beyaz listeden** (`MarketSort` enum) seçilir; her enum değerinin karşılığı kodda sabit SQL parçasıdır. Bilinmeyen değer → 422 ve varsayılan sıralama (E10).
- Bağlantıda `sql_mode = STRICT_ALL_TABLES`: geçersiz veri sessizce kırpılmaz, hata verir.

### 2.2 XSS
- Görünümlerde her değişken `e()` (= `htmlspecialchars(…, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`) ile yazdırılır. Kaçışsız yazdırılan tek yer, aynı şablonda daha önce kaçışlanmış rozet HTML'idir (`teams/show.php`, yorumla işaretli).
- `public/js/app.js` sunucudan gelen veriyi DOM'a yalnızca `textContent` ve `setAttribute` ile koyar; `innerHTML` kullanılmaz.
- Sınama: admin formundan adı `<script>alert(1)</script>` olan oyuncu eklendi; sayfada ham etiket 0 kez, kaçışlı hâli 3 kez çıktı (E12).

### 2.3 CSRF
- Oturum başına 64 karakterlik rastgele token (`random_bytes(32)`), her POST formunda gizli `_csrf` alanı, karşılaştırma `hash_equals` ile (zamanlama saldırısına karşı).
- Controller'lar her POST'ta önce `verifyCsrf()` çağırır; yanlış/eksik token → 419 (E1).
- Girişte ve kayıtta token yenilenir (`Csrf::rotate`), girişten önce ele geçirilen token işe yaramaz (`CsrfTest::testRotateInvalidatesTheOldToken`).
- Oturum çerezi `SameSite=Lax`: başka siteden gelen POST isteklerine çerez eklenmez (ikinci katman).

### 2.4 Şifreler ve giriş
- Şifreler `password_hash(…, PASSWORD_DEFAULT)` (bcrypt) ile saklanır; düz metin hiçbir yerde tutulmaz. Uzunluk 8–72 (bcrypt yalnızca ilk 72 baytı kullanır).
- Yanlış e-posta ve yanlış şifre için **aynı** genel mesaj: "E-posta veya şifre hatalı." (E14). E-posta bilinmiyorsa da sahte bir özet (`DUMMY_HASH`) doğrulanır; böylece yanıt süresinden kayıtlı e-postalar anlaşılamaz.
- E-posta benzersizliği veritabanında da `UNIQUE` kısıtıyla korunur; aynı anda iki kayıt gelirse ikincisi 1062 hatası alır ve kullanıcıya doğrulama hatası olarak gösterilir.

### 2.5 Oturum
- Çerez adı `fmsess`; `HttpOnly` (JavaScript okuyamaz), `SameSite=Lax`, HTTPS'te otomatik `Secure` (E9).
- `session.use_strict_mode = 1`: sunucunun üretmediği oturum kimlikleri kabul edilmez.
- Giriş ve kayıttan sonra `session_regenerate_id(true)`: oturum sabitleme (session fixation) engellenir.
- Çıkış POST ile yapılır ve oturumu tamamen siler.

### 2.6 Yetkilendirme
- Her controller işlemi rolü kontrol eder: admin sayfaları `requireAdmin()` (menajere 403, ziyaretçiye giriş sayfası), kulüp işlemleri `requireOwnTeam()` (E2–E5).
- Sahiplik servis katmanında da kontrol edilir: menajer yalnızca kendi kadrosundaki oyuncuyu listeleyebilir, listeden çıkarabilir, hızlı satabilir (E6, `TransferServiceTest`). Bir menajer en fazla bir kulübü yönetir (`UNIQUE(manager_id)`).
- URL'deki id'ler router tarafından yalnızca rakam olarak kabul edilir (`RouterTest::testNonNumericIdDoesNotMatch`).

### 2.7 Girdi doğrulama
- Tüm iş kuralları servislerdedir ve tarayıcıdan bağımsızdır; HTML `min/max/required` yalnızca kolaylık içindir (formlarda `novalidate`).
- Sayısal alanlar `ctype_digit` ile doğrulanır (`20.5`, `7e1`, `-3` kabul edilmez – `testAgeAndRatingMustBeWholeNumbers`).
- Mevki, sıralama, diziliş gibi seçimler enum / kayıt defteri üzerinden beyaz listeyle doğrulanır.
- Veritabanı son savunma hattıdır: `CHECK` kısıtları (bütçe ≥ 0, yaş, güç, dakika 1–90), `FOREIGN KEY`, `UNIQUE`.

### 2.8 Hatalar ve bilgi sızıntısı
- Beklenmeyen her hata `error_log` ile sunucu günlüğüne yazılır; kullanıcıya yalnızca genel bir mesaj gösterilir ("Bizim tarafımızda bir hata oluştu…"). Yığın izi, SQL veya dosya yolu gösterilmez.
- Tarayıcıdan yalnızca `public/` klasörüne erişilebilir; `src/`, `views/`, `database/`, `.env` web kökünün dışındadır. Proje `htdocs` içine kopyalanırsa bunu kökteki `.htaccess` sağlar (Apache'de denendi: `/.env` 404).

### 2.9 Gizli bilgiler
- Veritabanı bilgileri `.env` dosyasındadır; `.env` `.gitignore` içindedir ve depoya hiç girmemiştir. Depoda yalnızca boş değerli `.env.example` vardır.
- README ve `database/seed.sql` içindeki hesaplar yalnızca **örnek/test** hesaplarıdır (`@example.test`); gerçek bir kurulumda değiştirilmeleri gerekir.

### 2.10 Eşzamanlılık
- Satın alma, listeleme, hızlı satış, hafta oynatma ve oyuncu yönetimi tek bir transaction içinde yapılır; okunan satırlar `SELECT … FOR UPDATE` ile kilitlenir. Ayrıntılar [tasarim.md](tasarim.md) §5'te, testler [test-raporu.md](test-raporu.md) §4'tedir.

### 2.11 HTTP başlıkları
Her yanıtta: `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY` (clickjacking), `Referrer-Policy: same-origin`.

## 3. Bilinen eksikler

| Eksik | Risk | Olası çözüm |
|---|---|---|
| Giriş denemesi sınırı yok | Kaba kuvvetle şifre deneme | IP + e-posta başına deneme sayacı (ör. 15 dakikada 5 deneme) |
| Content-Security-Policy başlığı yok | XSS'e karşı ek katman eksik (kaçış zaten var) | `Content-Security-Policy: default-src 'self'` |
| Şifre sıfırlama / e-posta doğrulama yok | Kapsam dışı (SRS §1.2: e-posta yok) | – |
| HTTPS yalnızca sunucu ayarına bağlı | Yerel geliştirmede HTTP | Üretimde HTTPS zorunlu kılınmalı |
