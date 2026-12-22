# Futbol Menajerlik (PHP Programlama – Proje #3)

Tarayıcıda oynanan, framework kullanılmadan düz PHP ile yazılmış bir futbol menajerlik oyunu.
Menajerler bir kulüp yönetir, diziliş seçer ve oyuncu alıp satar. Yönetici (admin) çift devreli
bir lig fikstürü oluşturur ve ligi **tohumlu** (seed) bir maç motoruyla hafta hafta oynatır:
aynı tohum her zaman aynı sonuçları verir.

**Aşama 3 (bu teslim):** veriler MySQL/MariaDB'de tutulur. Aşama 2'nin JSON sürümü de hâlâ
seçilebilir (`.env` içinde `STORAGE=json`); aynı 111 test iki depolamada da geçer.

| Grup üyesi | Öğrenci no |
|---|---|
| Abdulaziz Wakah | 2207231586 |
| Abdirisak Abdulle | 2207231516 |

## Belgeler

| Belge | İçerik |
|---|---|
| [PROJE_BILGISI.txt](PROJE_BILGISI.txt) | Kısa özet: konu, grup üyeleri, iş bölümü, çalıştırma adımları |
| [docs/srs.md](docs/srs.md) · [PDF](docs/srs.pdf) | Yazılım gereksinim belirtimi (SRS 2.0), ER diyagramı |
| [docs/tasarim.md](docs/tasarim.md) | Mimari, tasarım desenleri, sınıf diyagramları, kilit stratejisi, JSON → MySQL geçişi |
| [docs/izlenebilirlik.md](docs/izlenebilirlik.md) | Gereksinim – test tablosu |
| [docs/test-raporu.md](docs/test-raporu.md) | Test senaryoları, beklenen/gerçekleşen, eşzamanlılık testleri, bilinen eksikler |
| [docs/guvenlik.md](docs/guvenlik.md) | Güvenlik kontrol listesi |
| [docs/surec-raporu.md](docs/surec-raporu.md) | Süreç raporu, kararlar, sorunlar, üyelerin katkıları |
| [docs/ai-gunlugu.md](docs/ai-gunlugu.md) | Yapay zekâ kullanım günlüğü |
| [docs/katki.md](docs/katki.md) | Grup içi katkı belgesi |
| [GitHub Projects panosu](https://github.com/users/SoYan0/projects/1) | Her gereksinim için bir kart: metin, testler, hangi PR'da yapıldığı |
| [docs/en/SRS.md](docs/en/SRS.md) | Aşama 2'de teslim edilen İngilizce SRS (1.0), ek olarak |

## Gereksinimler (sürümler)

| Yazılım | Sürüm | Not |
|---|---|---|
| PHP | 8.2 veya üstü (8.6 ile denendi) | Eklentiler: `pdo_mysql`, `mbstring`, `json`, `session` |
| Composer | 2.x (2.11 ile denendi) | |
| MySQL / MariaDB | MySQL 8.0.16+ veya MariaDB 10.4+ (MySQL 9.6 ile denendi) | CHECK kısıtları için bu sürümler gerekir |
| Tarayıcı | Güncel herhangi bir tarayıcı | 375 px genişlikte de kullanılabilir |

XAMPP, WAMP veya Laragon bu yazılımların hepsini birlikte kurar.

## Kurulum

### 1. Bağımlılıklar

```bash
composer install
```

### 2. Veritabanı ayarları

`.env.example` dosyasını `.env` adıyla kopyalayın ve kendi bilgilerinizi yazın:

```bash
cp .env.example .env
```

```ini
STORAGE=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=football_manager
DB_TEST_NAME=football_manager_test
DB_USER=root
DB_PASS=
```

`.env` Git'e eklenmez; depoda gerçek şifre yoktur. Ortam değişkenleri `.env` içindeki değerlerin önüne geçer.

> macOS/Homebrew'da `localhost` bazen bulunmayan bir Unix soketine gider; bu durumda `DB_HOST=127.0.0.1` yazın (TCP).

### 3. Şemayı ve örnek veriyi yükleme

**Yol A – komut satırı (önerilen).** Veritabanını, tabloları ve örnek veriyi oluşturur:

```bash
composer db:migrate
```

```bash
composer seed
```

- `composer db:migrate` veritabanı yoksa oluşturur ve `database/migrations/` içindeki dosyaları **ad sırasıyla** (001 → 007) uygular. Uygulanan dosyalar `schema_migrations` tablosuna yazılır; komutu tekrar çalıştırmak güvenlidir.
- `composer seed` tabloları boşaltıp örnek veriyi yükler: 3 hesap, 10 kulüp, 184 oyuncu, 18 haftalık sezon (ilk 6 haftası oynanmış) ve 3 transfer. Boş sezonla başlamak için: `php bin/seed.php 2026 --empty-season`.
- Her şeyi silip baştan kurmak için: `composer db:fresh` ve ardından `composer seed`.

**Yol B – phpMyAdmin.** *İçe Aktar (Import)* sekmesinden sırayla:

1. `database/schema.sql` – `football_manager` veritabanını ve 8 tabloyu oluşturur.
2. `database/seed.sql` – örnek veriyi yükler.

Bu iki dosya, Yol A ile aynı veriyi verir (`composer db:export` ile üretilir). Farklı bir veritabanı adı kullanacaksanız dosyaların başındaki `CREATE DATABASE` / `USE` satırlarını ve `.env` içindeki `DB_NAME` değerini birlikte değiştirin.

> mysql komut satırı istemcisinde Türkçe karakterler `?` görünürse istemciyi `--default-character-set=utf8mb4` ile açın; veride sorun yoktur.

### 4. Uygulamayı başlatma

```bash
composer serve
```

Tarayıcıda http://localhost:8000 adresini açın.

**XAMPP / WAMP / Laragon (Apache).** Klasörü `htdocs` (veya `www`) içine istediğiniz adla kopyalayın ve http://localhost/football-manager/ adresini açın. Sabit yol yoktur: uygulama bulunduğu klasörü kendisi algılar (`src/Core/BaseUrl.php`). Kökteki `.htaccess` her isteği `public/` klasörüne yönlendirir; `.env`, `src/` ve `database/` tarayıcıdan açılamaz. Bunun için `mod_rewrite` ve `AllowOverride All` gerekir (XAMPP'ta varsayılan olarak açıktır). İsterseniz DocumentRoot'u doğrudan `public/` klasörüne de yönlendirebilirsiniz.

Veritabanına bağlanılamazsa sayfa nedenini ve ne yapılması gerektiğini Türkçe olarak gösterir (MySQL kapalı, şifre yanlış, veritabanı yüklenmemiş).

### Test hesapları

`composer seed` (veya `seed.sql`) ile oluşturulan yerel **test** hesaplarıdır:

| Rol | E-posta | Şifre |
|---|---|---|
| Yönetici (admin) | admin@example.test | admin12345 |
| Menajer (Anatolian Eagles kulübü) | manager@example.test | manager12345 |
| Menajer (kulübü yok) | manager2@example.test | manager12345 |

Yeni bir menajer olarak kayıt olup menajeri olmayan bir kulübü de seçebilirsiniz.

## Kısa tanıtım

1. **admin** ile giriş → *Yönetim*: sezon 6. haftada; *7. haftayı oynat*.
2. *Puan tablosu*: Form sütunu (son 5 maç) ve tablo 10 saniyede bir kendiliğinden yenilenir.
3. *Yönetim → Oyuncu yönetimi*: oyuncu ekle, düzenle, sil (kurallar: SRS FR-26).
4. **manager** ile giriş → *Kulübüm*: diziliş değiştir, oyuncu listeye koy veya hızlı sat; sayfanın altında sezon istatistikleri.
5. *Transfer*: ad yazınca sonuçlar canlı güncellenir; mevki, fiyat ve sıralama seçilebilir; oyuncu satın al.
6. Bir oyuncu adına tıkla: oyuncu sayfası (goller, transfer geçmişi).
7. admin: *Kalan tüm haftaları oynat*, sonra *Sezonu sıfırla* ve aynı tohumla (42) tekrar oluşturup oynat: son tablo birebir aynıdır.

## Testler ve kod kalitesi

```bash
composer test:all
```

| Komut | Ne yapar |
|---|---|
| `composer test` | 111 testi JSON depolamada çalıştırır (veritabanı gerekmez) |
| `composer test:mysql` | Test veritabanını (`DB_TEST_NAME`) kurar, 111 testi MySQL'de çalıştırır |
| `composer test:all` | İkisini de çalıştırır |
| `composer analyse` | PHPStan seviye 8 |

Eşzamanlılık testleri (`tests/Integration/ConcurrencyTest.php`) iki ayrı PHP süreci başlatır; bu yüzden `php` komutunun PATH'te olması gerekir. Test veritabanı her testten önce boşaltılır; geliştirme veritabanınız etkilenmez.

## Veritabanı olmadan (Aşama 2 modu)

`.env` içinde `STORAGE=json` yazıp `composer seed` çalıştırın; veriler `data/*.json` dosyalarına yazılır (`data/` yazılabilir olmalıdır).

## Komutların listesi

| Komut | Açıklama |
|---|---|
| `composer db:migrate` | Veritabanını oluşturur, yeni migration'ları uygular |
| `composer db:fresh` | Tüm tabloları silip migration'ları baştan uygular |
| `composer seed` | Örnek veriyi yükler (`STORAGE`'a göre MySQL veya JSON) |
| `composer db:export` | Geçerli veritabanından `database/schema.sql` ve `seed.sql` üretir |
| `composer serve` | Yerleşik PHP sunucusu, http://localhost:8000 |
| `sh tools/srs-pdf/build.sh` | `docs/srs.pdf` ve `docs/en/SRS.pdf` dosyalarını yeniden üretir (Node.js + Google Chrome gerekir) |

## Klasör yapısı

```
public/            index.php (tek giriş noktası, rotalar), css/, js/
src/Core/          Router, BaseUrl, Request, Response, Session, Csrf, View, Container, Config
src/Controller/    Yalnızca HTTP katmanı
src/Service/       İş kuralları: FixtureGenerator, MatchSimulator, StandingsCalculator, LeagueService,
                   TransferService, PlayerAdminService, ClubStatsService, ReportService, AuthService …
src/Service/Formation/  Strategy deseni: 4-4-2, 4-3-3, 4-5-1, 5-3-2
src/Repository/    Arayüzler + Pdo/ (MySQL) ve Json/ (JSON) uygulamaları
src/Model/         Varlıklar, değer nesneleri, enum'lar
views/             Şablonlar (her değer e() ile kaçışlanır)
database/          migrations/ (001–007), schema.sql, seed.sql
bin/               migrate.php, seed.php, export-sql.php
tests/             Unit/, Integration/ (eşzamanlılık dâhil), Support/
docs/              Belgeler (yukarıdaki tablo)
```

## Güvenlik (özet)

Prepared statement (SQL enjeksiyonu), `e()` ile çıktı kaçışı (XSS), her POST'ta CSRF token,
`password_hash`, girişte oturum kimliği yenileme, HttpOnly/SameSite çerez, her işlemde rol ve
sahiplik kontrolü, transaction + satır kilidi (çift satış ve eksi bütçe yok). Ayrıntılar: [docs/guvenlik.md](docs/guvenlik.md).
