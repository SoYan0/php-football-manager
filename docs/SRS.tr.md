# Yazılım Gereksinim Belirtimi (SRS)
## Futbol Menajerlik Oyunu — PHP Programlama Dönem Projesi (Proje #3)

| Alan | Değer |
|---|---|
| Belge sürümü | 1.0 (Aşama 2 – JSON ile veri saklama) |
| Tarih | 09.12.2026 |
| Ders | PHP Programlama |
| Öğretim üyesi | Mustafa Nuri Ural |
| Proje | #3 Futbol Menajerlik Oyunu (zorluk 4 / 5) |
| Grup üyeleri | Abdulaziz Wakah (2207231586) · Abdirisak Abdulle (2207231516) |
| Uyulan standart | IEEE 830 / ISO/IEC/IEEE 29148 yapısından uyarlanmıştır |

> Bu belge, İngilizce [SRS.md](SRS.md) belgesinin Türkçe karşılığıdır. İki belge aynı gereksinimleri içerir.

---

## 1. Giriş

### 1.1 Amaç
Bu belge, tarayıcı üzerinden oynanan bir futbol menajerlik oyununun gereksinimlerini tanımlar. Tasarım, geliştirme, test ve değerlendirme için başvuru kaynağıdır. Her gereksinimin bir numarası (`FR-xx`, `NFR-xx`) vardır ve bu numaralar [traceability.md](traceability.md) dosyasında testlere bağlanmıştır.

### 1.2 Kapsam
Her menajer ligde bir kulübü yönetir: kadroyu düzenler, diziliş seçer ve bütçesiyle transfer pazarında oyuncu alıp satar. Yönetici (admin) çift devreli bir lig fikstürü oluşturur ve ligi hafta hafta oynatır. Maçlar, oyuncu güçlerine göre sunucuda, **tohumlanabilir** (seed) bir rastgele sayı üreteciyle simüle edilir; aynı tohum her zaman aynı sonucu verir. Puan tablosu puan, averaj ve atılan gole göre sıralanır.

**Aşama 2 (bu teslim)** tüm verileri repository arayüzlerinin arkasında JSON dosyalarında tutar. **Aşama 3**'te yalnızca repository uygulamaları PDO + MySQL ile değiştirilecek; servisler, controller'lar ve testler aynı kalacaktır.

**Kapsam dışı** (proje kartından): maç animasyonu, oyuncu gelişimi, sakatlık ve altyapı. Ayrıca kapsam dışı: gerçek para, e-posta, sohbet.

### 1.3 Tanımlar

| Terim | Anlamı |
|---|---|
| Çift devreli lig (double round-robin) | Her takım diğer her takımla iki kez oynar: bir kez kendi sahasında, bir kez deplasmanda. |
| Hafta | Her takımın en fazla bir maç oynadığı maçlar kümesi. |
| Bay | Takım sayısı tek olduğunda, o hafta rakibi olmayan takım. |
| Averaj (GD) | Atılan gol − yenilen gol. |
| Diziliş | Kaç defans, orta saha ve forvet oyuncusunun başlayacağını belirleyen ve takım gücünü değiştiren taktik düzen (ör. 4-4-2). |
| İlk 11 | Bir maçta oynamak üzere seçilen 11 oyuncu. |
| Tohum (seed) | Rastgele sayı üretecini başlatan tam sayı; aynı tohum ⇒ aynı sayı dizisi. |
| Transfer listesindeki oyuncu | Kulübü tarafından istenen bir fiyatla satışa çıkarılmış oyuncu. |
| Serbest oyuncu | Kulübü olmayan oyuncu. |

### 1.4 Kaynaklar
- *PHP Programlama – Öğrenci Kılavuzu* (2026)
- *PHP Programlama – Proje Konuları ve Beklentiler*, proje kartı #3
- PSR-4, PSR-12 (PHP-FIG)

---

## 2. Genel Tanım

### 2.1 Ürün bakış açısı
Framework kullanılmadan, düz PHP 8.2+ ile yazılmış bağımsız bir web uygulamasıdır. Tüm istekler tek giriş noktası olan `public/index.php` üzerinden karşılanır.

```mermaid
flowchart LR
    B([Tarayıcı]) -- HTTP --> FC["public/index.php<br>tek giriş noktası"]
    FC --> R[Router] --> C[Controller]
    C --> S[Servis]
    C --> V["Görünüm<br>şablonlar, çıktı kaçışı"]
    S --> RI[[Repository arayüzü]]
    RI --> J[("Json*Repository<br>Aşama 2")]
    RI -.-> P[("Pdo*Repository<br>Aşama 3")]
```

### 2.2 Kullanıcı sınıfları

| Rol | Açıklama |
|---|---|
| Ziyaretçi | Giriş yapmamış kullanıcı. Puan tablosunu, fikstürü ve maç özetlerini görebilir; kayıt olabilir ve giriş yapabilir. |
| Menajer | Kayıtlı kullanıcı. Menajeri olmayan bir kulübü üstlenir, dizilişini belirler, oyuncu alıp satar, transfer geçmişini görür. |
| Yönetici (admin) | Sezonu (bir tohumla) oluşturur, sonraki haftayı veya tüm sezonu oynatır, sezonu sıfırlar. |

### 2.3 Çalışma ortamı
- `json`, `session`, `mbstring` eklentileriyle PHP ≥ 8.2; Composer 2.
- Güncel herhangi bir tarayıcı; 375 px genişlikte kullanılabilir.
- Aşama 2: yazılabilir `data/` klasörü. Aşama 3: MySQL/MariaDB.

### 2.4 Kısıtlar
- PHP framework'ü (Laravel, Symfony…) kullanılmaz. Composer geliştirme araçları (PHPUnit, PHPStan) serbesttir.
- Katmanlı mimari: router → controller → servis → repository → görünüm.
- Tarayıcıdan yalnızca `public/` klasörüne erişilebilir.
- Tüm oyun kuralları ve rastgelelik sunucuda çalışır. Tarayıcıdan gelen skor veya sonuç bilgisine güvenilmez.

### 2.5 Varsayımlar
- Aynı anda tek lig, tek sezon vardır.
- Kulüp parası, kayan nokta yuvarlama hatalarını önlemek için tam sayı (avro) olarak tutulur.

---

## 3. Fonksiyonel Gereksinimler

### 3.1 Hesaplar ve yetkilendirme

| No | Gereksinim | Öncelik |
|---|---|---|
| FR-01 | Ziyaretçi ad, e-posta ve şifreyle (en az 8 karakter, tekrar girilerek doğrulanır) kayıt olabilir. E-posta geçerli ve benzersiz olmalıdır. Yeni kullanıcılar **menajer** rolünü alır. | Zorunlu |
| FR-02 | Kullanıcı e-posta ve şifreyle giriş ve çıkış yapabilir. Girişte oturum kimliği yenilenir. Hatalı bilgilerde tek ve genel bir hata mesajı gösterilir. | Zorunlu |
| FR-03 | İki rol vardır: **admin** ve **menajer**. Her işlemde rol kontrol edilir; kulüp işlemlerinde ayrıca kulübün giriş yapmış menajere ait olduğu kontrol edilir. | Zorunlu |

### 3.2 Kulüpler ve kadrolar

| No | Gereksinim | Öncelik |
|---|---|---|
| FR-04 | Ligde en az 8 kulüp ve her kulüpte en az 14 oyuncu bulunur (örnek veri: 16'şar oyunculu 10 kulüp + serbest oyuncular). | Zorunlu |
| FR-05 | Kulübü olmayan bir menajer, menajeri olmayan bir kulübü üstlenebilir. Bir menajerin en fazla bir kulübü olur. | Zorunlu |
| FR-06 | Herkes bir kulübün kadrosunu görebilir: ad, mevki, yaş, güç puanı, piyasa değeri, transfer listesi durumu. Menajer güncel ilk 11'i görür. | Zorunlu |
| FR-07 | Menajer bir diziliş seçebilir (4-4-2, 4-3-3, 4-5-1, 5-3-2). O dizilişe göre en iyi ilk 11 otomatik seçilir (en iyi kaleci, sonra her mevkinin en iyileri; eksik mevkiler diğer saha oyuncularıyla, %15 mevki dışı cezasıyla doldurulur). | Zorunlu |

### 3.3 Sezon, fikstür ve simülasyon (çekirdek problem)

| No | Gereksinim | Öncelik |
|---|---|---|
| FR-08 | Admin bir tohumla **çift devreli** fikstür oluşturur: *n* takım (çift) için 2(n−1) hafta vardır; her eşleşme tam iki kez, bir kez her takımın sahasında oynanır; her takım haftada en fazla bir maç oynar. *n* tek ise her hafta bir takım bay geçer. | Zorunlu |
| FR-09 | Fikstür haftalara göre gösterilir. | Zorunlu |
| FR-10 | Admin sonraki haftayı veya kalan tüm haftaları oynatabilir. Oynanmış bir maç, iki istek aynı anda gelse bile asla tekrar oynanamaz. | Zorunlu |
| FR-11 | Maç, iki takımın ilk 11'i, dizilişleri ve küçük bir ev sahibi avantajıyla simüle edilir. Beklenen gol sayısı hücum/orta saha ile defans/kaleci gücüne bağlıdır; goller Poisson dağılımından üretilir; her gole bir dakika (1–90) ve mevki ağırlığı × güç puanına göre seçilen bir golcü atanır. | Zorunlu |
| FR-12 | Simülasyon **tohumlanabilir**dir: maç tohumu sezon tohumundan ve maç numarasından türetilir. Aynı tohum ve aynı kadrolar ⇒ aynı skor ve aynı gol olayları. | Zorunlu |
| FR-13 | Her maçın bir özet sayfası vardır: skor, gol olayları (dakika, golcü), dizilişler ve takım güç değerleri. | Zorunlu |
| FR-14 | Admin sezonu sıfırlayabilir (fikstür ve sonuçlar silinir). | Olmalı |

### 3.4 Puan tablosu

| No | Gereksinim | Öncelik |
|---|---|---|
| FR-15 | Tabloda oynanan, galibiyet, beraberlik, mağlubiyet, atılan gol, yenilen gol, averaj ve puan gösterilir (galibiyet 3, beraberlik 1, mağlubiyet 0). | Zorunlu |
| FR-16 | Sıralama: puan ↓, averaj ↓, atılan gol ↓, sonra kulüp adı A→Z. | Zorunlu |

### 3.5 Transfer pazarı

| No | Gereksinim | Öncelik |
|---|---|---|
| FR-17 | Pazar, transfer listesindeki oyuncuları ve serbest oyuncuları listeler. Ada göre **aranabilir**, mevkiye ve en yüksek fiyata göre **filtrelenebilir**, sayfalara bölünür. | Zorunlu |
| FR-18 | Menajer listedeki bir oyuncuyu veya serbest oyuncuyu **satın alabilir**. Kurallar: bütçe fiyata yetmelidir; kadro 25'i geçemez; satan kulüp 14'ün altına düşemez; menajer kendi oyuncusunu alamaz. Fiyat, listedeki oyuncu için istenen fiyat, serbest oyuncu için piyasa değeridir. Para alıcıdan satıcıya tek ve bölünmez bir işlemde geçer. | Zorunlu |
| FR-19 | Menajer kendi oyuncusunu bir fiyatla (> 0) transfer listesine koyabilir veya listeden çıkarabilir. | Zorunlu |
| FR-20 | Menajer kendi oyuncusunu piyasa değerinin %75'ine serbest oyuncu havuzuna **hızlı satabilir**. Kadro 14'ün altına düşemez. | Zorunlu |
| FR-21 | Tamamlanan her transfer kaydedilir (oyuncu, nereden, nereye, ücret, tür, tarih) ve transfer geçmişinde gösterilir. | Zorunlu |

### 3.6 Raporlar ve AJAX

| No | Gereksinim | Öncelik |
|---|---|---|
| FR-22 | İstatistik sayfasında gol krallığı, lig özeti (oynanan maç, toplam ve ortalama gol, ev sahibi/beraberlik/deplasman galibiyeti yüzdeleri) ve en farklı galibiyet gösterilir. | Zorunlu |
| FR-23 | Bir JSON uç noktası güncel puan tablosunu döndürür; tablo sayfası kendini sayfa yenilenmeden bu uç noktadan günceller. | Zorunlu |
| FR-24 | Bir JSON uç noktası pazar arama sonuçlarını döndürür; pazar sayfası kullanıcı yazarken güncellenir. | Zorunlu |
| FR-25 | Doğrulamadan geçemeyen formlar anlaşılır mesajlar gösterir ve kullanıcının girdiği değerleri korur. | Zorunlu |

---

## 4. Fonksiyonel Olmayan Gereksinimler

| No | Kategori | Gereksinim |
|---|---|---|
| NFR-01 | Mimari | PHP 8.2+, Composer ile PSR-4 otomatik yükleme, namespace, PSR-12. Katmanlar: router, controller, servis, repository, görünüm. İş mantığı yalnızca servislerde. |
| NFR-02 | Tasarım | Gerekçelendirilmiş en az iki tasarım deseni (bkz. §6). |
| NFR-03 | Veri erişimi | Repository arayüzleri. Aşama 2: JSON uygulaması; Aşama 3: servislerde ve testlerde değişiklik gerektirmeyen PDO + MySQL uygulaması. |
| NFR-04 | Eşzamanlılık | Çok adımlı yazma işlemleri (transfer, hafta oynatma) bir transaction içinde çalışır. Aşama 2: dosya üzerinde özel kilit + birlikte kaydedilen, hata olursa atılan tamponlu yazmalar. Aşama 3: veritabanı transaction'ı + `SELECT … FOR UPDATE`. |
| NFR-05 | Güvenlik | Şifre özeti (`password_hash`), her değerde çıktı kaçışı (`htmlspecialchars`), her POST'ta CSRF token, girişte `session_regenerate_id`, HttpOnly + SameSite oturum çerezi, her işlemde rol kontrolü, her durum değişikliği için POST. |
| NFR-06 | Belirlenebilirlik | Her rastgele adım (fikstür sırası, simülasyon, örnek veri) dışarıdan verilen, tohumlanabilir bir üreteç kullanır; global rastgele durum yoktur. |
| NFR-07 | Test | Çekirdek problem (fikstür, simülasyon, tablo) için en az 10 PHPUnit testi, ayrıca transfer ve veri saklama testleri. Gereksinim–test izlenebilirlik tablosu. |
| NFR-08 | Kod kalitesi | PHPStan hatasız geçer; anlaşılır hata mesajları; PHP uyarısı yok. |
| NFR-09 | Kullanılabilirlik | 375 px genişlikte yatay kaydırma olmadan kullanılabilen responsive tasarım. |
| NFR-10 | Performans | 10 kulüp için sezon oluşturmak ve tüm haftaları oynatmak 2 saniyeden kısa sürer. |
| NFR-11 | Süreç | Anlamlı commit geçmişi olan GitHub deposu, gereksinim numaralarına bağlı GitHub Projects backlog'u, `docs/ai-gunlugu.md`, kurulum talimatlı README. |

---

## 5. Kullanım Senaryoları (Use Case)

```mermaid
flowchart LR
    V([Ziyaretçi])
    M([Menajer])
    A([Admin])
    subgraph System[Futbol Menajerlik sistemi]
        direction TB
        UC1(Kayıt ol)
        UC2(Giriş yap)
        UC3(Tablo / fikstür / maçı görüntüle)
        UC4(Kulüp üstlen)
        UC5(Diziliş belirle)
        UC6(Pazarda ara)
        UC7(Oyuncu satın al)
        UC8(Oyuncu listele / hızlı sat)
        UC9(Sezon oluştur)
        UC10(Hafta / sezon oynat)
        UC11(Sezonu sıfırla)
    end
    V --- UC1
    V --- UC2
    V --- UC3
    M --- UC3
    M --- UC4
    M --- UC5
    M --- UC6
    M --- UC7
    M --- UC8
    UC3 --- A
    UC9 --- A
    UC10 --- A
    UC11 --- A
```
Menajer de kayıtlı bir kullanıcı olduğundan ziyaretçinin yapabildiği her şeyi yapabilir.

### UC7 – Oyuncu satın alma
- **Aktör:** Menajer. **Ön koşul:** giriş yapmış ve bir kulübü var.
- **Ana akış:** 1) Menajer pazarı açar, arar/filtreler. 2) Bir oyuncuda *Satın al*'a tıklar. 3) Sistem veriyi kilitler, kulübü ve oyuncuyu yeniden okur, FR-18'deki kuralları kontrol eder. 4) Sistem oyuncuyu taşır, fiyatı alıcının bütçesinden düşer, satıcıya (varsa) ekler, transferi kaydeder ve işlemi tamamlar. 5) Başarı mesajı gösterilir.
- **Alternatif akışlar:** 3a) Bütçe yetersiz → "Bütçe yetersiz: fiyat €X, bütçe €Y". 3b) Kadro dolu → "Kadronuzda zaten 25 oyuncu var". 3c) Oyuncu artık satışta değil → "Bu oyuncu satılık değil". Hiçbir veri değişmez.

### UC10 – Sonraki haftayı oynatma
- **Aktör:** Admin. **Ön koşul:** sezon oluşturulmuş, oynanmamış hafta var.
- **Ana akış:** 1) Admin *Sonraki haftayı oynat*'a tıklar. 2) Sistem veriyi kilitler, oynanmamış maçı olan ilk haftayı bulur. 3) Her maç için: iki ilk 11'i oluşturur, maç tohumunu türetir, simüle eder, sonucu kaydeder ve maçı oynandı olarak işaretler. 4) İşlemi tamamlar; sonuçları gösterir.
- **Alternatif akış:** 2a) Tüm haftalar oynanmış → "Sezon bitti".

### Kullanıcı hikâyeleri (backlog)

| Hikâye | Gereksinim |
|---|---|
| Ziyaretçi olarak ligi takip edebilmek için puan tablosunu görmek istiyorum. | FR-15, FR-16, FR-23 |
| Menajer olarak takımımın daha hücumcu veya daha savunmacı oynaması için diziliş seçmek istiyorum. | FR-07 |
| Menajer olarak daha çok gol atmak için bütçeme uygun bir forvet almak istiyorum. | FR-17, FR-18 |
| Menajer olarak para kazanmak için oyuncu satmak istiyorum. | FR-19, FR-20 |
| Admin olarak her takımın her takımla iç ve dış sahada oynadığı adil bir fikstür oluşturmak istiyorum. | FR-08 |
| Admin olarak sonuçların tekrar üretilip kontrol edilebilmesi için aynı tohumun aynı sezonu vermesini istiyorum. | FR-12 |

---

## 6. Tasarım

### 6.1 Katmanlar ve klasörler

```
public/        index.php (tek giriş noktası), css, js
src/Core       Router, Request, Response, Session, Csrf, View, Container, istisnalar
src/Controller Yalnızca HTTP: girdiyi doğrular, servisi çağırır, görünümü seçer
src/Service    İş kuralları ve çekirdek algoritmalar
src/Repository Arayüzler + Json/ uygulamaları (Aşama 3'te Pdo/ eklenecek)
src/Model      Varlık ve değer nesneleri (Player, Team, Fixture, MatchResult, …)
views/         Şablonlar (yalnızca gösterim)
data/          JSON dosyaları (Aşama 2 verisi, bin/seed.php ile oluşturulur)
tests/         PHPUnit testleri
docs/          SRS, izlenebilirlik tablosu, yapay zekâ günlüğü
```

### 6.2 Tasarım desenleri

| Desen | Nerede | Neden |
|---|---|---|
| **Repository** | `src/Repository/*Interface`, `Json*Repository` | Servisler JSON'a veya SQL'e değil, arayüzlere bağımlıdır. Aşama 2 → Aşama 3 geçişinde yalnızca repository sınıfları ve container bağlantıları değişir; testler çalışmaya devam eder. |
| **Strategy** | `FormationStrategyInterface` ve `Formation442`, `Formation433`, `Formation451`, `Formation532` | Her diziliş ilk 11 yerlerini ve güç çarpanlarını değiştirir. Yeni bir diziliş, `MatchSimulator`'a dokunmadan yeni bir sınıf olarak eklenir (açık/kapalı ilkesi). |
| Front Controller | `public/index.php` + `Router` | Oturum, CSRF ve hata yönetimi için tek giriş noktası. |
| Dependency Injection | `Container`, constructor injection | Testlerin sabit tohumlu üreteç ve geçici veri klasörü verebilmesini sağlar. |

### 6.3 Çekirdek algoritmalar

**Fikstür üretimi (çember yöntemi).** 0 numaralı takım sabit tutulur, diğerleri her turda bir sıra döndürülür. *r*. turda *i*. sıradaki takım *n−1−i*. sıradakiyle eşleşir. İlk devre *n−1* turdur; ev sahipliği dengeli olsun diye ev/deplasman her turda değiştirilir. İkinci devre, ilk devrenin ev sahibi ve deplasmanı yer değiştirmiş hâlidir. *n* tek ise bir "bay" yer tutucusu eklenir. Zaman karmaşıklığı O(n²)'dir; n(n−1) maç üretilmesi gerektiğinden bu en iyisidir.

**Maç simülasyonu.**
```
hücumGücü  = (0,6·hücum + 0,4·ortaSaha) × evSahibiAvantajı (ev sahibi için 1,05)
defansGücü =  0,7·defans + 0,3·kaleci                      (rakip takımın)
λ (beklenen gol) = 1,2 × (hücumGücü / defansGücü)^2,2   [0,15 – 4,5] ile sınırlı
goller ~ Poisson(λ)   (tohumlu üreteç üzerinde Knuth algoritması)
```
Her gole 1–90 arasında bir dakika ve `mevkiAğırlığı × güçPuanı` ağırlığıyla seçilen bir golcü atanır (FWD 5, MID 3, DEF 1, GK 0). Karmaşıklık maç başına O(oyuncu + gol).

**Puan tablosu.** Oynanan sonuçlar üzerinde tek geçişte satırlar biriktirilir (O(m)), sonra (puan, averaj, atılan gol, ad) üzerinde uzay gemisi operatörüyle (`<=>`) `usort` yapılır: O(n log n).

### 6.4 Sınıf diyagramları (ana sınıflar)

**Alan servisleri ve Strategy deseni**

```mermaid
classDiagram
    direction LR
    class LeagueService {
      +generateSeason(seed) Season
      +playNextWeek() list
      +playRemaining() int
      +reset() void
      +table() list
    }
    class FixtureGenerator { +generate(teamIds, random) list~Fixture~ }
    class MatchSimulator { +simulate(home, homeSquad, away, awaySquad, seed) SimulationOutcome }
    class StandingsCalculator { +calculate(teams, fixtures, results) list~StandingRow~ }
    class LineupSelector { +select(squad, formation) Lineup }
    class FormationStrategyInterface {
      <<interface>>
      +key() string
      +slots() array
      +adjust(TeamStrength) TeamStrength
    }
    class RandomGeneratorInterface {
      <<interface>>
      +int(min, max) int
      +float() float
    }
    LeagueService --> FixtureGenerator
    LeagueService --> MatchSimulator
    LeagueService --> StandingsCalculator
    MatchSimulator --> LineupSelector
    MatchSimulator --> RandomGeneratorInterface
    LineupSelector --> FormationStrategyInterface
    FormationStrategyInterface <|.. Formation442
    FormationStrategyInterface <|.. Formation433
    FormationStrategyInterface <|.. Formation451
    FormationStrategyInterface <|.. Formation532
    RandomGeneratorInterface <|.. SeededRandom
```

**Veri saklama ve Repository deseni** (Aşama 3'te `Json*` sınıflarının yanına `Pdo*` sınıfları eklenecek)

```mermaid
classDiagram
    direction LR
    class TransferService {
      +buy(teamId, playerId) Transfer
      +listPlayer(teamId, playerId, price) Player
      +delist(teamId, playerId) Player
      +quickSell(teamId, playerId) Transfer
    }
    class TransactionManagerInterface {
      <<interface>>
      +transactional(work) mixed
    }
    class PlayerRepositoryInterface {
      <<interface>>
      +findById(id) Player
      +findByTeam(teamId) list
      +searchMarket(search) MarketPage
      +save(player) Player
    }
    class TeamRepositoryInterface {
      <<interface>>
      +findById(id) Team
      +findByManager(userId) Team
      +save(team) Team
    }
    class JsonStore {
      +read(collection) list
      +write(collection, rows) void
      +transactional(work) mixed
    }
    TransferService --> TransactionManagerInterface
    TransferService --> PlayerRepositoryInterface
    TransferService --> TeamRepositoryInterface
    TransactionManagerInterface <|.. JsonStore
    PlayerRepositoryInterface <|.. JsonPlayerRepository
    TeamRepositoryInterface <|.. JsonTeamRepository
    JsonPlayerRepository --> JsonStore
    JsonTeamRepository --> JsonStore
```

### 6.5 Veri modeli
Aşama 2'deki her JSON dosyası, Aşama 3'te bir tabloya karşılık gelir (3NF).

```mermaid
erDiagram
    users ||--o| teams : "yönetir"
    teams ||--o{ players : "sahiptir"
    teams ||--o{ fixtures : "ev / deplasman"
    fixtures ||--o| results : "üretir"
    results ||--o{ goal_events : "içerir"
    players ||--o{ goal_events : atar
    players ||--o{ transfers : "transfer edilir"
    teams ||--o{ transfers : "nereden / nereye"
```

| Tablo (dosya) | Sütunlar |
|---|---|
| users | id, name, email (benzersiz), password_hash, role, created_at |
| teams | id, name, short_name, city, budget, formation, manager_id (FK users, benzersiz, boş olabilir) |
| players | id, team_id (FK, boşsa serbest oyuncu), name, position, age, rating, value, is_listed, asking_price |
| season | seed, generated_at, total_weeks |
| fixtures | id, week, home_team_id (FK), away_team_id (FK), played |
| results | fixture_id (PK/FK), home_goals, away_goals, seed, home_formation, away_formation, home_strength, away_strength, played_at |
| goal_events | id, fixture_id (FK), minute, team_id (FK), player_id (FK) — Aşama 2'de sonucun içinde saklanır |
| transfers | id, player_id (FK), from_team_id, to_team_id, fee, type, created_at |

Aşama 3 için planlanan rapor sorgusu (JOIN + GROUP BY), gol krallığı:
```sql
SELECT p.name, t.name AS team, COUNT(*) AS goals
FROM goal_events g
JOIN players p ON p.id = g.player_id
JOIN teams t   ON t.id = g.team_id
GROUP BY p.id, p.name, t.name
ORDER BY goals DESC, p.name
LIMIT 10;
```

---

## 7. Sunum için kabul ölçütleri

1. **Aynı tohum ⇒ aynı sonuç:** sezon iki kez 42 tohumuyla oluşturulup tüm haftalar oynatılır; tablolar aynıdır (test `LeagueServiceTest::testSameSeedReproducesTheWholeSeason`).
2. **Her takım diğer her takımla tam iki kez oynar**, bir kez iç sahada, bir kez deplasmanda (`FixtureGeneratorTest`).
3. **Averaj eşitliği:** puanı eşit iki takım averaja, sonra atılan gole göre sıralanır (`StandingsCalculatorTest`).
4. Bütçesi yetmeyen bir satın alma reddedilir ve hiçbir veri değişmez (`TransferServiceTest`).
