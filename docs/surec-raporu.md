# Süreç Raporu

Proje #3 – Futbol Menajerlik · PHP Programlama · Aşama 3 teslimi (15.12.2026)

Grup: Abdulaziz Wakah (2207231586) · Abdirisak Abdulle (2207231516)
Depo: https://github.com/SoYan0/php-football-manager

## 1. Zaman çizelgesi

| Tarih | Aşama | Ne yapıldı | Commit / PR |
|---|---|---|---|
| 09.12.2026 | Aşama 1 | SRS (FR-01 – FR-25, NFR-01 – NFR-11), İngilizce ve Türkçe PDF | `27ca5aa`, `f1801f3`, `fd04eba` |
| 09.12.2026 | Aşama 2 | Katmanlı uygulama, JSON veri saklama, çekirdek algoritmalar, 67 test | `2eb2495` … `2e71cc4` (9 commit) |
| 15.12.2026 | Aşama 3 | MySQL şeması, migration, PDO repository'ler, seed, eşzamanlılık testleri | PR #1 (4 commit, 3 eşzamanlılık testi) |
| 15.12.2026 | Aşama 3 | FR-26 – FR-30 yeni özellikler, 26 yeni test (Aşama 3 toplamı: 29), Türkçe arayüz | PR #2 (2 commit) |
| 15.12.2026 | Aşama 3 | Türkçe belgeler, README, teslim paketi | PR #3 |
| 15.12.2026 | Aşama 3 | Belgelerin açık bölümleri, uçtan uca senaryolar | PR #4 |
| 15.12.2026 | Aşama 3 | [GitHub Projects panosu](https://github.com/users/SoYan0/projects/1): her gereksinim (FR-01 – FR-30, NFR-01 – NFR-11) bir kart; kartta gereksinim, testleri ve hangi aşamada/PR'da yapıldığı | PR #5 |
| 22.12.2026 | Son teslim | Her klasörde çalışma (sabit yol yok), anlaşılır veritabanı hataları, `PROJE_BILGISI.txt`, 15 yeni test | PR #6 |

## 2. Aşama 3'te yapılan işler

1. **Veritabanı şeması:** 8 tablo (3NF), 7 sıralı migration dosyası, tüm FK/UNIQUE/CHECK kısıtları, `schema_migrations` tablosuyla migration takibi (`bin/migrate.php`).
2. **PDO repository'ler:** 8 `Pdo*Repository`, prepared statement, `Database` sınıfı (transaction, iç içe çağrı, deadlock'ta yeniden deneme, `FOR UPDATE`).
3. **Raporlar SQL'de:** gol krallığı, lig özeti ve en farklı galibiyet `JOIN` + `GROUP BY` ile (`PdoReportRepository`).
4. **Örnek veri:** `bin/seed.php` (3 hesap, 10 kulüp, 184 oyuncu, 6 haftası oynanmış sezon, 3 transfer), phpMyAdmin için `database/schema.sql` ve `database/seed.sql`.
5. **Eşzamanlılık testleri:** iki gerçek paralel PHP süreciyle üç yarış senaryosu; kilidin gerekliliği kilit kaldırılarak ayrıca gösterildi.
6. **Yeni özellikler (FR-26 – FR-30):** admin oyuncu yönetimi, form sütunu, kulüp istatistikleri, oyuncu sayfası, pazar sıralaması.
7. **Türkçe arayüz:** tüm sayfalar, mesajlar ve konsol çıktıları.
8. **Belgeler:** SRS 2.0, tasarım, izlenebilirlik, test raporu, güvenlik, süreç raporu, YZ günlüğü, README.

## 3. JSON'dan veritabanına geçiş

Aşama 2'de bilinçli olarak her veri erişimi bir **repository arayüzünün** arkasına konmuştu. Bu sayede geçiş şu adımlarla yapıldı:

1. Her JSON dosyası için bir tablo tasarlandı. İç içe veriler ayrıldı: sonucun içindeki gol dizisi → `goal_events` tablosu; takım gücü nesnesi → 8 sayısal sütun.
2. Her arayüz için bir `Pdo*` sınıfı yazıldı; `src/bootstrap.php` `.env` içindeki `STORAGE` değerine göre `Pdo*` veya `Json*` sınıflarını bağlıyor.
3. Test yardımcısı (`UsesTempDataDir`) her testte ya geçici JSON klasörü ya da boşaltılmış test veritabanı kuruyor. **Aynı test paketi iki depolamada çalıştırıldı:** Aşama 2'nin 67 testinin hiçbiri değişmeden MySQL'de de geçti.
4. Aynı tohumlarla iki depolamada tüm sezon oynatıldı; puan tablosu ve gol krallığı birebir aynı çıktı.
5. Raporlar PHP'den SQL'e taşındı (yeni `ReportRepositoryInterface`).

Ayrıntılı eşleme tablosu: [tasarim.md §6](tasarim.md#6-jsondan-veritabanına-geçiş).

## 4. Önemli kararlar

| Karar | Neden | Belge |
|---|---|---|
| Framework yok, katmanlı mimari | Ders kuralı; her katman tek iş yapar | tasarim.md §1 |
| Repository + Strategy desenleri | JSON → MySQL geçişi servislere dokunmadan; yeni diziliş = yeni sınıf | tasarim.md §2 |
| Kötümser kilit (`SELECT … FOR UPDATE`) | Para ve oyuncu aktarımında yarış durumu kabul edilemez; bu ölçekte en basit doğru çözüm | tasarim.md §5 |
| Veritabanı kısıtları son savunma hattı | Kod hatası olsa bile maç iki kez oynanmaz, bütçe eksiye düşmez | srs.md §6.5 |
| JSON modu korunuyor | Aynı testlerle iki uygulamayı karşılaştırmak geçişi kanıtlıyor; veritabanı olmadan da çalışabiliyor | README |
| Para tam sayı (avro) | Kayan nokta yuvarlama hatası yok | srs.md §2.5 |
| Geçmişi olan oyuncu silinmez | İstatistikler ve geçmiş maçlar bozulmasın | srs.md FR-26 |
| Kod İngilizce, arayüz ve belgeler Türkçe | Ders belgeleri Türkçe; kodda PHP/PSR alışkanlığı | – |
| Yapay zekâ kullanımı açıkça belgelenir | Ders kuralı; her öneri ve karar [ai-gunlugu.md](ai-gunlugu.md)'de | ai-gunlugu.md |

## 5. Karşılaşılan sorunlar ve çözümleri

| Sorun | Çözüm |
|---|---|
| Yerel MySQL'e Unix soketiyle bağlanılamadı (`/tmp/mysql.sock` yok) | Bağlantı TCP ile (`DB_HOST=127.0.0.1`); README'de not edildi |
| Komut satırında Türkçe karakterler `?` görünüyordu | Sorun istemcideydi; `--default-character-set=utf8mb4` ile düzeldi. Uygulama ve veri doğruydu |
| Eşzamanlılığı güvenilir şekilde test etmek | İki ayrı süreç, ortak başlama zamanı ve transaction içinde bilinçli 300 ms bekleme; kilit kaldırılınca testlerin başarısız olduğu gösterildi |
| JSON ve MySQL'de aynı sıralama | Ad sıralamasında `utf8mb4_bin` ve her sıralamaya son anahtar olarak `id` eklendi |
| Tarih biçimi (ISO-8601 ↔ `DATETIME`) | Modeller ISO-8601 kullanmaya devam ediyor; dönüşüm yalnızca `Database` içinde |
| `composer.lock` güncel değildi | `composer update --lock`; `composer validate` temiz |
| GitHub Projects panosu geç oluşturuldu | `gh` aracının önce `project` yetkisi yoktu; o zamana kadar backlog SRS'teki gereksinim numaralarıyla tutuldu. Yetki verildikten sonra (15.12.2026) pano oluşturuldu (bkz. §1) |

## 6. Üyelerin katkıları

**Commit geçmişinden görülen:** Depodaki tüm commit'ler ve PR'lar Abdulaziz Wakah'ın hesabından yapılmıştır. Kod, testler ve belgeler yapay zekâ asistanı Claude Code ile üretilmiş ve commit mesajlarında `Co-Authored-By: Claude` satırıyla işaretlenmiştir (bkz. [ai-gunlugu.md](ai-gunlugu.md)). Aşama 2 sonunda grup arkadaşı için hazırlanan görev listesindeki özellikler (FR-26 – FR-30 ve ek testler) PR #2'de yapay zekâ ile uygulanmıştır.

### Abdulaziz Wakah
| İş | Gereksinimler | Commit / PR |
|---|---|---|
| SRS (İngilizce ve Türkçe) | tümü | `27ca5aa`, `f1801f3`, `fd04eba` |
| Aşama 2 uygulaması (YZ ile) | FR-01 – FR-25 | `2eb2495` … `2e71cc4` |
| Aşama 3 MySQL geçişi (YZ ile) | NFR-03, NFR-04 | PR #1 |
| FR-26 – FR-30 ve Türkçe arayüz (YZ ile) | FR-26 – FR-30 | PR #2 |
| Belgeler ve teslim paketi (YZ ile) | NFR-11 | PR #3 |
| Her klasörde çalışma, veritabanı hata mesajları (YZ ile) | NFR-01 | PR #6 |

### Abdirisak Abdulle
Depoda Abdirisak Abdulle'nin commit'i veya PR'ı yoktur. Aşama 2 sonunda onun için hazırlanan görev listesi (admin oyuncu yönetimi, form sütunu, kulüp istatistikleri, oyuncu sayfası, pazar sıralaması, ek testler) teslim tarihine yetişmesi için Abdulaziz Wakah tarafından yapay zekâ ile PR #2'de uygulanmıştır.

## 7. Eksikler ve sonraki adımlar

- **Bağımsız çapraz test:** uygulamayı yazmayan biri tarafından yapılmadı; uçtan uca senaryolar uygulamayı yazan tarafça çalıştırıldı ([test-raporu.md §6](test-raporu.md#6-çapraz-test)).
- Giriş denemesi sınırı, Content-Security-Policy ([guvenlik.md §3](guvenlik.md#3-bilinen-eksikler)).
- Controller'lar için otomatik HTTP testleri.
