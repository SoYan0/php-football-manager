# Test Raporu

Proje #3 – Futbol Menajerlik · Aşama 3 (MySQL) · Rapor tarihi: 15.12.2026, güncelleme: 22.12.2026

Bu rapor otomatik testleri, tarayıcıda ve komut satırında yapılan elle kontrolleri, eşzamanlılık testlerini, geliştirme sırasında bulunan hataları ve bilinen eksikleri anlatır. Gereksinim–test eşleşmesi [izlenebilirlik.md](izlenebilirlik.md) dosyasındadır.

## 1. Test ortamı

| Öğe | Sürüm / değer |
|---|---|
| İşletim sistemi | macOS (Apple Silicon) |
| PHP | 8.6 (CLI ve yerleşik sunucu `php -S`) |
| Veritabanı | MySQL 9.6 (Homebrew), InnoDB, utf8mb4; test veritabanı `football_manager_test` |
| PHPUnit | 11 |
| PHPStan | seviye 8 |
| Tarayıcı | Chromium (Claude masaüstü uygulamasının tarayıcı paneli); 1280 px ve 375 px genişlik |

Testler kendi veritabanında (`DB_TEST_NAME`) çalışır; her testten önce tüm tablolar boşaltılır (`Database::truncateAll`). Geliştirme veritabanı etkilenmez.

## 2. Otomatik testler

### 2.1 Sonuç özeti

| Komut | Depolama | Sonuç |
|---|---|---|
| `composer test` | JSON | **OK – 111 test, 10 217 doğrulama** (~13 sn) |
| `composer test:mysql` | MySQL | **OK – 111 test, 10 217 doğrulama** (~15 sn) |
| `composer analyse` | – | **[OK] No errors** (PHPStan seviye 8, `src/`, `tests/`, `bin/`, `public/`) |

Aşama 2'deki 67 testin **hiçbiri değiştirilmeden** MySQL'de de geçti. Bu, Repository deseninin amacına ulaştığını gösterir: servisler veri saklamanın JSON mu MySQL mi olduğunu bilmez. (Aşama 3'te yalnızca arayüz Türkçeye çevrilirken 7 testin beklediği hata mesajı metni İngilizceden Türkçeye güncellendi; testlerin mantığı aynıdır.)

### 2.2 Test grupları

| Grup | Test sayısı | Ne sınanıyor |
|---|---|---|
| `FixtureGeneratorTest` | 19 | Çift devreli lig: her ikili tam iki kez (bir kez her sahada), haftada bir maç, tek sayıda takımda bay, ikinci yarı ilk yarının aynası, tohum |
| `MatchSimulatorTest` | 7 | Poisson simülasyonu, aynı tohum ⇒ aynı maç, kaleci gol atmaz, güçlü takım çoğunlukla kazanır |
| `StandingsCalculatorTest` | 7 | 3/1/0 puan, eşitlik bozma sırası, son 5 maç formu |
| `LineupSelectorTest` | 5 | Diziliş stratejileri, mevki dışı cezası |
| `SeededRandomTest` | 2 | Tohumlu üreteç |
| `RouterTest` | 5 | `{id}` parametresi, 404, 405 |
| `CsrfTest` | 5 | Geçerli/yanlış/boş token, girişte token yenileme |
| `BaseUrlTest` | 10 | Uygulamanın bulunduğu klasörün algılanması (htdocs alt klasörü, boşluk ve Türkçe harf, yerleşik sunucu) |
| `DatabaseProblemTest` | 5 | MySQL kapalı, yanlış şifre, eksik veritabanı/tablo mesajları |
| `AuthAndTeamServiceTest` | 6 | Kayıt, giriş, kulüp üstlenme, diziliş |
| `LeagueServiceTest` | 7 | Sezon oluşturma, hafta oynatma, maç iki kez oynanmaz, sıfırlama, 3 tam sezon tekrar üretilir |
| `TransferServiceTest` | 10 | Satın alma, bütçe, kadro sınırları, listeleme, hızlı satış |
| `PlayerAdminServiceTest` | 9 | Admin oyuncu ekleme/düzenleme/silme kuralları |
| `ClubStatsServiceTest` | 2 | Kulüp ve oyuncu istatistikleri |
| `ReportServiceTest` | 2 | SQL raporlarının PHP'de yeniden sayımla karşılaştırılması |
| `MarketSortTest` | 2 | Dört sıralama, beyaz liste |
| `JsonStoreTest` | 5 | JSON dosya deposu, geri alma, bozuk dosya |
| `ConcurrencyTest` | 3 | Gerçek paralel süreçlerle yarış durumları (bkz. §4) |
| **Toplam** | **111** | |

### 2.3 Örnek senaryolar (beklenen ve gerçekleşen)

| # | Senaryo | Girdi | Beklenen | Gerçekleşen | Test |
|---|---|---|---|---|---|
| T1 | 10 takımlı fikstür | 10 kulüp, tohum 42 | 18 hafta, 90 maç, her ikili 2 kez, her takım her hafta 1 maç | Aynı | `FixtureGeneratorTest` |
| T2 | 9 takımlı (tek) fikstür | 9 kulüp | Her yarıda her takım 1 kez bay | Aynı | `testOddLeagueGivesEachTeamOneByePerHalf` |
| T3 | Aynı tohum iki kez | Tohum 42 ile 2 sezon | Tablolar ve tüm skorlar birebir aynı | Aynı | `testSameSeedReproducesTheWholeSeason` |
| T4 | Averaj eşitliği | İki takım 3 puan, 4-0 ve 1-0 | 4-0 kazanan üstte | Aynı | `testGoalDifferenceBreaksAPointsTie` |
| T5 | Bütçe yetersiz | Bütçe €100K, fiyat €600K | "Bütçe yetersiz…" hatası; bütçe, kadro, transfer sayısı değişmez | Aynı | `testBuyingWithoutEnoughBudgetIsRejectedAndNothingChanges` |
| T6 | Kadro dolu | 25 oyunculu kulüp alım yapar | "en fazla" hatası | Aynı | `testSquadCannotGrowAboveTheMaximum` |
| T7 | Oynanmış maç tekrar | Son hafta oynandıktan sonra "hafta oynat" | "Sezon bitti" hatası, sonuç sayısı aynı | Aynı | `testAPlayedFixtureIsNeverPlayedAgain` |
| T8 | Form sütunu | 6 maç, sıra dışı verilmiş | Son 5 maç hafta sırasıyla: G B M M G | Aynı | `testFormShowsTheLastFiveResultsInWeekOrder` |
| T9 | Geçersiz oyuncu formu | Ad "X", mevki "ST", yaş 15, güç 100, kulüp 99 | 5 alanın her biri için hata, oyuncu eklenmez | Aynı | `testInvalidInputGivesAnErrorPerField` |
| T10 | Geçmişi olan oyuncuyu silme | Transfer edilmiş oyuncu | "silinemez… geçmişi var" hatası, oyuncu durur | Aynı | `testPlayerWithTransferHistoryIsKept` |
| T11 | Gol krallığı (SQL) | 4 hafta oynanmış örnek lig | Her golcünün gol sayısı gol olaylarının sayımına eşit, azalan sırada | Aynı | `testReportsMatchARecountOfThePlayedMatches` |
| T12 | Pazar sıralaması | 5 oyuncu, 4 sıralama | Belirlenen sıra, JSON ve MySQL'de aynı | Aynı | `testEverySortOrder` |
| T13 | Yanlış HTTP metodu | `GET /teams/3/claim` (yalnız POST) | 405 | Aynı | `testWrongMethodGives405` |
| T14 | CSRF token yenileme | Girişten önceki token | Girişten sonra geçersiz | Aynı | `testRotateInvalidatesTheOldToken` |

## 3. Elle yapılan kontroller (15.12.2026)

Yerel sunucuda (`composer serve`, MySQL, örnek veri) yapıldı. HTTP kontrolleri `curl` ile, arayüz kontrolleri tarayıcıda yapıldı. Hepsi beklendiği gibi sonuçlandı.

| # | Kontrol | Beklenen | Gerçekleşen |
|---|---|---|---|
| E1 | `_csrf` olmadan `POST /login` | 419 | 419 |
| E2 | Ziyaretçi geçerli token ile `POST /transfers/5/buy` | `/login`'e yönlendirme | 303 → `/login` |
| E3 | Ziyaretçi `GET /admin` | `/login`'e yönlendirme | 303 → `/login` |
| E4 | Menajer `GET /admin` ve `GET /admin/players` | 403 | 403, 403 |
| E5 | Menajer `POST /admin/players/5/delete` (geçerli token) | 403, oyuncu silinmez | 403 |
| E6 | Menajer başka kulübün oyuncusunu hızlı satmaya çalışır | Hata mesajı, veri değişmez | "…yalnızca kendi kadronuzdaki oyuncularla yapabilirsiniz." Oyuncunun kulübü ve transfer sayısı aynı |
| E7 | `GET /admin/season/reset` (yalnız POST) | 405 | 405 |
| E8 | Bilinmeyen sayfa, `/players/99999` | 404 | 404 "Sayfa bulunamadı", 404 "Oyuncu bulunamadı" |
| E9 | Oturum çerezi | HttpOnly, SameSite | `fmsess=…; path=/; HttpOnly; SameSite=Lax` |
| E10 | `GET /api/market?sort=rating;DROP` | 422, hata mesajı | 422 `{"errors":["Bilinmeyen sıralama."]}` |
| E11 | `GET /api/market?name=' OR 1=1 --` | Normal arama, sonuç 0, SQL hatası yok | `{"total":0,…}` |
| E12 | Admin adı `<script>alert(1)</script>` olan oyuncu ekler | Oyuncu sayfasında metin olarak görünür | Ham `<script>` etiketi 0 kez, kaçışlı `&lt;script&gt;` 3 kez; oyuncu sonra silindi |
| E13 | Kısa şifreyle kayıt | Alanın altında hata, ad ve e-posta korunur | "Şifre 8–72 karakter olmalıdır.", ad alanı dolu |
| E14 | Yanlış şifreyle giriş | Tek ve genel mesaj | "E-posta veya şifre hatalı." |
| E15 | Admin: yaşı 55 olan oyuncu ekleme | Yaş alanında hata, diğer değerler korunur | Aynı (tarayıcıda) |
| E16 | Admin: geçerli oyuncu ekleme, sonra silme | Listeye eklenir (184 → 185), silinince 184 | Aynı (tarayıcıda) |
| E17 | Admin: transfer geçmişi olan oyuncuyu silme | Reddedilir | Reddedildi, mesaj gösterildi |
| E18 | Pazarda sıralamayı "En genç" yapmak | Tablo sayfa yenilenmeden yaşa göre sıralanır, adlar oyuncu sayfasına bağlı | Aynı (18, 19, 19, 19, 20 …) |
| E19 | Puan tablosu Form sütunu, `/api/standings` | `form` alanı ve renkli G/B/M kutuları | `"form":["W","W","L","L","W"]`, tabloda renkli kutular |
| E20 | Kulüp sayfası istatistikleri | Tabloyla tutarlı | Anatolian Eagles: 6 maç 2G-2B-2M, 10 atılan, 8 yenilen; tabloyla aynı |
| E21 | 375 px genişlik (tablo, admin oyuncu listesi) | Yatay sayfa kaydırması yok | Önemsiz sütunlar gizli, kaydırma yok |
| E22 | `database/schema.sql` + `seed.sql` boş bir veritabanına aktarılır | 184 oyuncu, 97 gol, Türkçe karakterler doğru | Aynı (`fm_import_check` veritabanıyla denendi, sonra silindi) |

## 4. Eşzamanlılık testleri

`tests/Integration/ConcurrencyTest.php` aynı anda çalışan **iki ayrı PHP süreci** başlatır (`proc_open`). İki süreç ortak bir başlama zamanını bekler, sonra aynı işi aynı anda yapar. Yarış penceresini kesinleştirmek için test süreçlerinde oyuncu ve sezon okumaları transaction içinde 300 ms bekletilir. Testler MySQL'de gerçek satır kilitlerini, JSON'da dosya kilidini sınar.

| Test | Senaryo | Beklenen | Gerçekleşen (MySQL ve JSON) |
|---|---|---|---|
| C1 `testTwoClubsBuyingTheSamePlayerAtOnceOnlyOneGetsHim` | İki kulüp aynı serbest oyuncuyu aynı anda alır (fiyat €600K) | Biri başarılı, diğeri "satılık değil"; bütçeler 400 000 ve 1 000 000; 1 transfer kaydı | Aynı |
| C2 `testOneClubBuyingTwoPlayersAtOnceCannotOverspend` | Bütçesi €700K olan kulüp €500K'lık iki serbest oyuncuyu iki sekmeden aynı anda alır | Yalnız biri alınır, bütçe 200 000 (eksiye düşmez) | Aynı |
| C3 `testTwoPlayWeekClicksAtOncePlayTwoDifferentWeeks` | İki admin isteği aynı anda "hafta oynat" | 1. ve 2. haftalar oynanır, 10 sonuç; hiçbir maç iki kez oynanmaz | Aynı |

**Kilit gerçekten gerekli mi? (kontrol deneyi).** `Database::lock()` geçici olarak boş metin döndürecek şekilde değiştirildi (yani `FOR UPDATE` kaldırıldı) ve testler yeniden çalıştırıldı:

- C1 **başarısız oldu**: oyuncu iki kez satıldı, para iki kez el değiştirdi.
- C2 **başarısız oldu**: kulüp iki oyuncuyu da aldı ama yalnızca biri için ödedi. İki istek de bütçeyi €700K okudu ve ikisi de 200 000 yazdı (kayıp güncelleme). Bütçe eksiye düşmediği için `CHECK (budget >= 0)` kısıtı bu hatayı yakalayamaz; satır kilidi gerekir. *(Düzeltme, 23.12.2026: bu maddede önce “bütçe eksiye düştü” yazıyordu; deney yeniden çalıştırılınca yanlış olduğu görüldü.)*
- C3 **geçti**: aynı haftayı oynatmaya çalışan ikinci işlem, `results.fixture_id` birincil anahtarı sayesinde hata aldı, deadlock/yeniden deneme mantığı onu tekrar çalıştırdı ve bir sonraki haftayı oynattı. Yani maçların iki kez oynanmasını veritabanı kısıtı da tek başına engelliyor.

Değişiklik geri alındı (`git diff` boş). Sonuç: satır kilitleri gerçekten gerekli ve testler kilit olmadığında bunu yakalıyor.

## 5. Geliştirme sırasında bulunan hatalar ve düzeltmeleri

| # | Hata | Nasıl bulundu | Düzeltme |
|---|---|---|---|
| H1 | Simülasyonda maç başına ortalama 3,4 gol (gerçekçi değil) | Simülasyon testi / gözlem (Aşama 2) | Temel gol oranı 1,35 → 1,2 (≈ 2,9 gol) |
| H2 | `TestCase::result()` final olduğu için test yardımcı metodu çöktü | PHPUnit hatası (Aşama 2) | Metodun adı değiştirildi |
| H3 | PHPStan: gereksiz `?->`, sonucu kullanılmayan `password_verify` vb. 5 sorun (Aşama 2), `$argv` tanımsız olabilir ve gereksiz nullsafe 3 sorun (Aşama 3) | `composer analyse` | Kodda düzeltildi; hiçbiri bastırılmadı |
| H4 | Örnek senaryo, az önce satın alınan oyuncuyu transfer listesine koyuyordu | `bin/seed.php` çıktısını okurken | Satın alınan oyuncular listeleme adaylarından çıkarıldı |
| H5 | `composer validate`: `composer.lock` güncel değildi (yeni `ext-pdo` gereksinimi) | `composer validate` | `composer update --lock` |
| H6 | Geçmişi olan *serbest* oyuncuyu silerken mesaj "kulübünü Serbest yapın" diyordu (zaten serbestti) | Tarayıcıda elle kontrol (E17) | Mesaj, her durumda doğru olacak şekilde yeniden yazıldı |
| H7 | mysql komut satırında Türkçe harfler `?` görünüyordu | İçe aktarma kontrolü (E22) | Hata uygulamada değil istemcideydi: `--default-character-set=utf8mb4` ile doğru görünüyor; README'de not edildi |
| H8 | Proje `htdocs` alt klasörüne kopyalanınca sayfalar 404 veriyor, bağlantılar ve CSS bozuluyordu | Alt klasörden açma denemesi (22.12.2026) | Tüm adresler `url()` ile üretiliyor, klasörü `BaseUrl` algılıyor; `.htaccess` dosyaları eklendi |

## 6. Çapraz test

Uygulamayı yazmayan başka bir kişi (grup arkadaşı veya başka bir grup) tarafından yapılan bağımsız bir çapraz test **yapılmadı**. Bunun yerine, kullanıcının yolunu izleyen uçtan uca senaryolar, kaynak klasör yerine **teslim zip'inden** açılan temiz bir kopya ve gerçek HTTP istekleriyle çalıştırıldı. Testi yapan, uygulamayı yazan taraftır (Abdulaziz Wakah, yapay zekâ asistanıyla); bu yüzden bu bölüm bağımsız bir çapraz testin yerini tutmaz (bkz. §7).

| Tarih | Test eden | Senaryo | Beklenen | Gerçekleşen | Bulunan hata / düzeltme |
|---|---|---|---|---|---|
| 15.12.2026 | Abdulaziz Wakah (YZ ile) | Zip boş bir klasöre açıldı; README adımları: `.env.example` → `.env`, `composer install`, `composer db:migrate`, `composer seed` | Kurulum hatasız; 3 kullanıcı, 10 kulüp, 184 oyuncu, 30 sonuç, 3 transfer | Aynı; `.env` zip'te yok (doğru) | Yok |
| 15.12.2026 | Abdulaziz Wakah (YZ ile) | Aynı kopyada phpMyAdmin yolu: `schema.sql` sonra `seed.sql` ayrı bir veritabanına | 184 oyuncu, 97 gol, 7 migration kaydı, Türkçe harfler doğru | Aynı | Yok |
| 15.12.2026 | Abdulaziz Wakah (YZ ile) | Zip kopyasında `composer test:all` ve `composer analyse` | 96 + 96 test geçer, PHPStan hatasız | Aynı | Yok |
| 15.12.2026 | Abdulaziz Wakah (YZ ile) | Zip kopyası yerleşik sunucuyla açıldı: ana sayfa, pazar (fiyata göre sıralı), istatistikler | Sayfalar Türkçe ve veriyle dolu; sunucu ve tarayıcı konsolunda hata yok | Aynı | Yok |
| 15.12.2026 | Abdulaziz Wakah (YZ ile) | İki menajer (iki ayrı oturum) aynı serbest oyuncuyu aynı anda HTTP ile satın alır | Yalnız biri alır; tek transfer kaydı; toplam para yalnızca oyuncunun fiyatı (€40K) kadar azalır | Aynı: 1 transfer, toplam bütçe 27 510 000 → 27 470 000 | Yok |
| 15.12.2026 | Abdulaziz Wakah (YZ ile) | Admin, HTTP ile "Kalan tüm haftaları oynat", sonra bir kez daha "hafta oynat" | 90 maç, her kulüp 18 maç; ikinci istek "Sezon bitti" | Aynı | Yok |
| 15.12.2026 | Abdulaziz Wakah (YZ ile) | 375 px genişlik, bozuk form verisi, yetkisiz erişim | Bkz. §3 E1–E21 | Aynı | H6 (yanlış silme mesajı) bu kontrollerde bulundu ve düzeltildi |
| 22.12.2026 | Abdulaziz Wakah (YZ ile) | Proje Apache'de `ödev 3/fm` adlı alt klasöre kopyalandı (XAMPP'taki `htdocs` kullanımı); ziyaretçi, admin ve menajer olarak, hem kök hem `/public` adresinden tüm bağlantılar izlendi (oturum başına en fazla 400 sayfa) | Kırık bağlantı yok, klasör dışına giden bağlantı yok | Aynı; satın alma ve canlı arama da çalışıyor; `.env`, `src/`, `database/` 404 | H8 bu senaryoda bulundu ve düzeltildi |
| 22.12.2026 | Abdulaziz Wakah (YZ ile) | MySQL kapalı, yanlış şifre, eksik veritabanı, boş veritabanı | Her durumda ne yapılacağını söyleyen Türkçe mesaj | Aynı | Önceden yalnızca genel hata mesajı vardı |

## 7. Bilinen eksikler ve sınırlar

- Uygulamayı yazmayan biri tarafından **bağımsız çapraz test yapılmadı**; §6'daki senaryolar uygulamayı yazan tarafça çalıştırıldı.
- Controller ve görünümler için otomatik HTTP testi yok; bunlar §3'teki elle kontrollerle sınandı. Servisler ve repository'ler otomatik testlidir.
- Tarayıcı JavaScript'i (`public/js/app.js`) için otomatik test yok; tüm sayfalar JavaScript olmadan da çalışır (aşamalı iyileştirme).
- Giriş denemesi sayısı sınırlanmıyor (kaba kuvvet koruması yok). Bkz. [guvenlik.md](guvenlik.md).
- Uygulama yalnızca HTTP ile yerelde denendi; HTTPS ortamında çerez `Secure` bayrağı otomatik açılır ama bu ortamda denenmedi.
- Windows'ta (XAMPP/WAMP) doğrudan denenmedi; alt klasörde çalışma macOS'ta Apache 2.4 ile sınandı.
- Aynı anda tek lig ve tek sezon vardır (SRS §2.5 varsayımı).
- Oyuncu gelişimi, sakatlık, maç animasyonu kapsam dışıdır (proje kartı).
