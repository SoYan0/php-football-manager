# Yapay Zekâ Kullanım Günlüğü

Proje #3 – Futbol Menajerlik

Her kayıt: tarih, amaç, kullanılan araç, istem (özet), sonuç ve **kabul edilen / değiştirilen / reddedilen** öneriler, nedenleriyle. Tablolarda üç tür satır vardır: **Kabul** (YZ'nin önerisi olduğu gibi kullanıldı), **Değiştirildi / Düzeltildi** (önerinin ilk hâli bir kontrol sonucunda değiştirildi), **Seçilmedi** (tasarım sırasında değerlendirilip kullanılmayan alternatif). Sunumda her satırın açıklanabilmesi gerekir; bu yüzden her kaydın sonunda "kontrol edilecekler" listesi vardır.

Kullanılan araç: **Claude Code** (Anthropic, model Claude Opus 5.5), proje klasöründe çalışan, dosya okuyup yazabilen ve komut çalıştırabilen bir kodlama asistanı. Kod, testler ve belgelerin büyük bölümü bu araçla, grup üyesinin istemleri ve onayıyla üretildi. Tüm commit'ler Abdulaziz Wakah'ın hesabından yapıldı ve commit mesajlarında `Co-Authored-By: Claude` satırıyla işaretlendi.

---

## 1. 09.12.2026 – SRS ve Aşama 2 (JSON)

- **Amaç:** SRS'i yazmak ve Aşama 2'yi (veritabanı olmadan, JSON ile) uygulamak.
- **İstem (özet):** "SRS belgesini hazırla ve projenin yalnızca ikinci aşamasını uygula; veritabanına bağlama." Verilen bağlam: öğrenci kılavuzu, standartlar belgesi, proje kartı #3.
- **Sonuç:** `docs/srs.md` (o zaman İngilizce `SRS.md`), framework'süz katmanlı uygulama, çember yöntemiyle fikstür, tohumlu Poisson simülasyonu, puan tablosu, 67 PHPUnit testi, PHPStan seviye 8.

| Öneri | Karar | Neden |
|---|---|---|
| Proje kartındaki `mt_srand` yerine `Random\Randomizer` + `Mt19937` motoru | **Kabul** | Aynı algoritma (Mersenne Twister), ama her maçın kendi üreteci var. `mt_srand` global durumu değiştirir; başka bir `mt_rand()` çağrısı maç sonuçlarını bozar ve "aynı tohum ⇒ aynı sonuç" kuralı çiğnenirdi. |
| Simülasyonda temel gol oranı 1,35 | **Değiştirildi** → 1,2 | İlk sürümde maç başına ortalama 3,4 gol çıktı (gerçekçi değil); 1,2 ile ≈ 2,9. |
| PHPStan'ın bulduğu 5 sorunu `@phpstan-ignore` ile susturmak | **Seçilmedi** | Hepsi kodda düzeltildi (ör. gereksiz `?->`, sonucu kullanılmayan `password_verify`). |
| Test yardımcısının adı `result()` | **Değiştirildi** | `TestCase::result()` final olduğu için PHPUnit çöktü; ad değiştirildi. |
| JSON için "transaction" | **Kabul** | `JsonStore`: özel `flock()` + hata olursa atılan tamponlu yazma (`JsonStoreTest::testFailedTransactionIsRolledBack`). |

- **Kontrol edilecekler:** `FixtureGenerator` (çember yöntemi), `MatchSimulator` (Poisson formülü), `StandingsCalculator`, `TransferService`, `JsonStore`.

## 2. 09.12.2026 – Türkçe SRS ve PDF

- **Amaç:** SRS'in Türkçe sürümü ve hocaya gönderilecek PDF'ler.
- **Sonuç:** `SRS.tr.md` (bugün `docs/srs.md`), `tools/srs-pdf/build.sh` ile Markdown → HTML → PDF (Mermaid diyagramlarıyla).
- **Kararlar:** Terimler Türkçeleştirildi (averaj, bay, tohum); sınıf ve dosya adları İngilizce bırakıldı (kod İngilizce).

## 3. 15.12.2026 – Aşama 3: MySQL'e geçiş (PR #1)

- **Amaç:** Verileri MySQL'e taşımak; migration, seed, eşzamanlılık.
- **İstem (özet):** Aşama 3 teslim metni verildi: "Bu projeyi şimdiye kadarki hâliyle hocaya teslim edilecek şekilde hazırla."
- **Sonuç:** 7 migration dosyası, 8 `Pdo*Repository`, `Database` (transaction + yeniden deneme), `Migrator`, `Config` (`.env`), `bin/migrate.php`, `bin/export-sql.php`, `database/schema.sql` + `seed.sql`, `ConcurrencyTest` (3 test). Aşama 2'nin 67 testi değiştirilmeden MySQL'de geçti.

| Öneri | Karar | Neden |
|---|---|---|
| Servislere dokunmadan yalnızca repository'leri değiştirmek | **Kabul** | Repository deseninin amacı buydu; testler kanıt: aynı paket iki depolamada geçiyor. |
| Çakışmalar için iyimser kilit (sürüm sütunu) | **Seçilmedi** | Her tabloya sürüm sütunu ve her yazmada kontrol gerekirdi; `SELECT … FOR UPDATE` bu ölçekte daha basit ve doğrudan. |
| `results` için ayrı `id` + `fixture_id` üzerinde UNIQUE | **Seçilmedi** → `fixture_id` birincil anahtar | Aynı garanti, bir sütun eksik; "bir maçın tek sonucu" kuralı şemada açıkça görünür. |
| Takım güçlerini JSON sütununda saklamak | **Seçilmedi** | 1NF'yi bozar ve sorgulanamaz; 8 `DECIMAL(5,2)` sütun kullanıldı. |
| PDO varsayılanı `ATTR_EMULATE_PREPARES = true` | **Seçilmedi** → `false` | Parametreler gerçekten sunucuda bağlansın, `LIMIT` sayıları tipli gitsin. |
| Deadlock'ta (1213) ve kilit zaman aşımında (1205) en fazla 3 kez, kısa rastgele beklemeyle yeniden denemek | **Kabul** | MySQL deadlock'ta transaction'ı geri alır; kullanıcıya hata göstermek yerine işlem güvenle tekrarlanabilir. |
| Eşzamanlılığı tek süreç içinde test etmek | **Seçilmedi** | Tek süreçte gerçek yarış olmaz; testler `proc_open` ile iki ayrı PHP süreci başlatıyor. |
| Kilidin gerçekten gerekli olduğunu kanıtlamak için kilidi geçici kaldırıp testleri çalıştırmak | **Kabul** | 3 testten 2'si başarısız oldu (çift satış; iki oyuncu alınıp yalnızca birinin ödenmesi); hafta testi birincil anahtar sayesinde geçti. Değişiklik geri alındı. Ayrıntı: test raporu §4. |
| Örnek senaryoda az önce alınan oyuncuyu listeye koymak | **Düzeltildi** | Seed çıktısı okunurken fark edildi; alınan oyuncular adaylardan çıkarıldı. |

- **Kontrol edilecekler:** `Database::transactional` ve `lock()`, `PdoPlayerRepository::searchMarket` (LIKE kaçışı), `PdoReportRepository::topScorers` (JOIN + GROUP BY), `ConcurrencyTest` ve `tests/Support/concurrency_worker.php`.

## 4. 15.12.2026 – Yeni özellikler FR-26 – FR-30 ve Türkçe arayüz (PR #2)

- **Amaç:** Aşama 2'de grup arkadaşına önerilen görev listesindeki özellikler (admin oyuncu yönetimi, form sütunu, kulüp istatistikleri, oyuncu sayfası, pazar sıralaması, ek testler) ve arayüzün Türkçeye çevrilmesi.
- **Not:** Bu görevler başlangıçta Abdirisak Abdulle için hazırlanmıştı; teslim tarihine yetişmesi için bu oturumda yapay zekâ ile uygulandı ve Abdulaziz Wakah'ın hesabından commit edildi (bkz. [surec-raporu.md](surec-raporu.md) §4).

| Öneri | Karar | Neden |
|---|---|---|
| Pazar sıralamasında sütun adını URL'den alıp `ORDER BY`'a koymak | **Seçilmedi** | SQL enjeksiyonu riski. `MarketSort` enum'u ile beyaz liste; her değerin SQL'i kodda sabit. |
| Geçmişi olan oyuncu silinince gollerini ve transferlerini de silmek (`CASCADE`) | **Seçilmedi** | Geçmiş maç sonuçları ve istatistikler bozulurdu. Silme reddedilir; oyuncu serbest bırakılabilir. |
| Form sütununu maçların veritabanından geldiği sırayla hesaplamak | **Seçilmedi** | Sıra garanti değil; maçlar önce hafta numarasına göre sıralanıyor (`testFormShowsTheLastFiveResultsInWeekOrder`). |
| Aşama 2'deki canlı arama yalnızca `input` olayını dinliyordu | **Değiştirildi** | Yeni sıralama kutusu eklenince açılır kutular için `change` olayı da dinlenmeye başlandı (bazı tarayıcılar açılır kutuda yalnızca `change` verir). |
| Silme hatasında "kulübünü Serbest yapın" mesajı | **Düzeltildi** | Tarayıcı kontrolünde, zaten serbest olan oyuncu için yanlış olduğu görüldü; mesaj yeniden yazıldı. |
| Test raporu taslağında C2 senaryosu için "bütçe €1M, iki €800K oyuncu" | **Düzeltildi** | Belge taslağı test koduyla karşılaştırıldı; gerçek değerler €700K ve iki €500K. |
| Elle kontrolde "başka kulübün oyuncusunu hızlı satma" için 20 numaralı oyuncu | **Düzeltildi** (kontrol tekrarlandı) | Oyuncu 20 aslında menajerin kendi kulübündeydi (örnek senaryoda alınmıştı), yani satış geçerliydi. Kontrol başka kulüpten bir oyuncuyla tekrarlandı: reddedildi. Örnek veri sonra yeniden yüklendi. |

- **Kontrol edilecekler:** `PlayerAdminService`, `ClubStatsService`, `StandingRow::addMatch` (form), `MarketSort`, `PlayerAdminController`, `views/admin/player_form.php`.

## 5. 15.12.2026 – Belgeler ve teslim paketi

- **Amaç:** Teslim için istenen belgeler (Türkçe): `srs.md` (2.0), `tasarim.md`, `izlenebilirlik.md`, `test-raporu.md`, `guvenlik.md`, `surec-raporu.md`, bu günlük ve Türkçe README; zip paketi.
- **Kararlar:** Belgelerdeki her sayı ölçülerek yazıldı (test sayıları, süreler, elle kontrol sonuçları `curl` ve tarayıcıyla yeniden yapıldı). Yapılmamış işler uydurulmadı: bağımsız çapraz test yapılmadığı ve grup arkadaşının commit'i olmadığı belgelerde açıkça yazıldı.

## 6. 15.12.2026 – Uçtan uca senaryolar ve belgelerin tamamlanması (PR #4)

- **Amaç:** Belgelerdeki açık bölümleri kapatmak.
- **Sonuç:** Test raporu §6'daki senaryolar teslim zip'inden açılan kopyada ve gerçek HTTP istekleriyle çalıştırıldı (temiz kurulum, iki SQL yükleme yolu, iki menajerin aynı anda aynı oyuncuyu alması, tüm sezonun oynatılması). Süreç raporu ve katkı belgesi, commit geçmişinden doğrulanabilen bilgilerle tamamlandı.

| Öneri | Karar | Neden |
|---|---|---|
| Grup arkadaşının katkısını ve bağımsız çapraz test sonuçlarını belgeye yazmak | **Seçilmedi** | Bu işler yapılmadı; yazılsaydı belge gerçeği yansıtmazdı ve commit geçmişiyle çelişirdi. Bunun yerine gerçekten yapılan testler, kimin yaptığıyla birlikte yazıldı. |

## 7. 22.12.2026 – Her klasörde çalışma (PR #6)

- **Amaç:** Son teslim koşulu: proje hocanın bilgisayarında nereye kopyalanırsa kopyalansın çalışmalı.
- **Sonuç:** Yapay zekânın önceki kodunda tüm bağlantılar `/` ile başlıyordu ve proje `htdocs` alt klasöründe açılmıyordu. `BaseUrl` ve `url()` eklendi, veritabanı hataları anlaşılır hale getirildi.

| Öneri | Karar | Neden |
|---|---|---|
| Bağlantıların `/standings` gibi site kökünden başlaması (Aşama 2 kodu) | **Düzeltildi** | Yalnızca site kökünde çalışıyordu; alt klasörde 404 veriyordu. |
| Klasör adını `.env` içinde ayar olarak istemek | **Seçilmedi** | Kopyalayan kişinin ayar yapması gerekirdi; klasör `SCRIPT_NAME` değerinden otomatik bulunuyor. |

- **Kontrol edilecekler:** `BaseUrl::detect`, `BaseUrl::strip`, `url()`, `DatabaseProblem`, iki `.htaccess` dosyası.

## Yapay zekâ çıktısı nasıl doğrulandı

- Her değişiklikten sonra `composer test:all` (JSON ve MySQL) ve `composer analyse` çalıştırıldı; hepsi geçmeden commit yapılmadı.
- Arayüz tarayıcıda (1280 px ve 375 px) ve `curl` ile denendi ([test-raporu.md §3](test-raporu.md#3-elle-yapılan-kontroller-15122026)).
- Kilidin gerçekten gerekli olduğu, kilit kaldırılıp testlerin başarısız olduğu görülerek kanıtlandı.
- Belgelerdeki sayılar kodla ve ölçümlerle karşılaştırıldı; yanlış çıkanlar düzeltildi (yukarıdaki tablolar).
