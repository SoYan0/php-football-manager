# Yazılım Gereksinim Belirtimi (SRS)
## Futbol Menajerlik Oyunu — PHP Programlama Dönem Projesi (Proje #3)

| Alan | Değer |
|---|---|
| Belge sürümü | 2.0 (Aşama 3 – MySQL veritabanı) |
| Tarih | 15.12.2026 |
| Ders | PHP Programlama |
| Öğretim üyesi | Mustafa Nuri Ural |
| Proje | #3 Futbol Menajerlik Oyunu (zorluk 4 / 5) |
| Grup üyeleri | Abdulaziz Wakah (2207231586) · Abdirisak Abdulle (2207231516) |
| Uyulan standart | IEEE 830 / ISO/IEC/IEEE 29148 yapısından uyarlanmıştır |

---

> Bu belge projenin ana gereksinim belgesidir. Aşama 2'de teslim edilen İngilizce sürüm (1.0) [en/SRS.md](en/SRS.md) dosyasında ek olarak durmaktadır; Aşama 3 eklemeleri (FR-26 – FR-30, MySQL) yalnızca bu Türkçe belgededir.
>
> İlgili belgeler: [tasarim.md](tasarim.md) (mimari ve diyagramlar), [izlenebilirlik.md](izlenebilirlik.md), [test-raporu.md](test-raporu.md), [guvenlik.md](guvenlik.md), [surec-raporu.md](surec-raporu.md), [ai-gunlugu.md](ai-gunlugu.md).

### Sürüm geçmişi

| Sürüm | Tarih | Değişiklik |
|---|---|---|
| 1.0 | 09.12.2026 | Aşama 2: gereksinimler FR-01 – FR-25, JSON ile veri saklama. |
| 2.0 | 15.12.2026 | Aşama 3: veriler MySQL'de; FR-26 – FR-30 eklendi; NFR-03, NFR-04, NFR-07, NFR-11 güncellendi; ER diyagramı şemaya göre yenilendi. |

---

## 1. Giriş

### 1.1 Amaç
Bu belge, tarayıcı üzerinden oynanan bir futbol menajerlik oyununun gereksinimlerini tanımlar. Tasarım, geliştirme, test ve değerlendirme için başvuru kaynağıdır. Her gereksinimin bir numarası (`FR-xx`, `NFR-xx`) vardır ve bu numaralar [izlenebilirlik.md](izlenebilirlik.md) dosyasında testlere bağlanmıştır.

### 1.2 Kapsam
Her menajer ligde bir kulübü yönetir: kadroyu düzenler, diziliş seçer ve bütçesiyle transfer pazarında oyuncu alıp satar. Yönetici (admin) çift devreli bir lig fikstürü oluşturur ve ligi hafta hafta oynatır. Maçlar, oyuncu güçlerine göre sunucuda, **tohumlanabilir** (seed) bir rastgele sayı üreteciyle simüle edilir; aynı tohum her zaman aynı sonucu verir. Puan tablosu puan, averaj ve atılan gole göre sıralanır.

**Aşama 2** tüm verileri repository arayüzlerinin arkasında JSON dosyalarında tutuyordu. **Aşama 3 (bu teslim)** verileri MySQL/MariaDB'de tutar: yalnızca repository uygulamaları PDO ile yeniden yazıldı; servisler, controller'lar ve testler değişmedi. JSON uygulaması `.env` içinde `STORAGE=json` ile hâlâ seçilebilir; aynı test paketi iki depolamada da çalışır.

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
    RI --> P[("Pdo*Repository<br>MySQL – Aşama 3")]
    RI -.-> J[("Json*Repository<br>JSON – Aşama 2")]
```

### 2.2 Kullanıcı sınıfları

| Rol | Açıklama |
|---|---|
| Ziyaretçi | Giriş yapmamış kullanıcı. Puan tablosunu, fikstürü ve maç özetlerini görebilir; kayıt olabilir ve giriş yapabilir. |
| Menajer | Kayıtlı kullanıcı. Menajeri olmayan bir kulübü üstlenir, dizilişini belirler, oyuncu alıp satar, transfer geçmişini görür. |
| Yönetici (admin) | Sezonu (bir tohumla) oluşturur, sonraki haftayı veya tüm sezonu oynatır, sezonu sıfırlar. |

### 2.3 Çalışma ortamı
- `pdo_mysql`, `json`, `session`, `mbstring` eklentileriyle PHP ≥ 8.2; Composer 2.
- MySQL ≥ 8.0.16 veya MariaDB ≥ 10.4 (CHECK kısıtları için), InnoDB, utf8mb4.
- Güncel herhangi bir tarayıcı; 375 px genişlikte kullanılabilir.
- Aşama 3: MySQL/MariaDB veritabanı (varsayılan). Aşama 2 modu (`STORAGE=json`) için yazılabilir `data/` klasörü.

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

### 3.7 Aşama 3 eklemeleri

| No | Gereksinim | Öncelik |
|---|---|---|
| FR-26 | Admin oyuncu ekleyebilir, düzenleyebilir ve silebilir (`/admin/players`). Ad 2–50 karakter, yaş 16–40, güç 40–99, mevki GK/DEF/MID/FWD, kulüp mevcut olmalı veya boş (serbest) bırakılmalıdır; piyasa değeri güç ve yaştan hesaplanır. Kadro sınırları (14–25) burada da geçerlidir. Gol veya transfer geçmişi olan oyuncu silinmez (geçmiş kayıtlar korunur). | Olmalı |
| FR-27 | Puan tablosunda her kulübün son 5 maçı (G/B/M) "Form" sütununda gösterilir; otomatik yenilemede de güncellenir. | Olmalı |
| FR-28 | Kulüp sayfasında sezon istatistikleri gösterilir: iç saha ve deplasman G/B/M ve gol sayıları, maç başına gol, gol yenmeyen maç sayısı, en farklı galibiyet ve kulübün golcüsü. | Olmalı |
| FR-29 | Her oyuncunun bir sayfası vardır (`/players/{id}`): bilgiler, bu sezondaki golleri ve transfer geçmişi. Bilinmeyen numara 404 verir. Oyuncu adları kadro, pazar, gol krallığı, maç ve transfer listelerinden bu sayfaya bağlanır. | Olmalı |
| FR-30 | Transfer pazarı güç, fiyat (artan/azalan) ve yaşa göre sıralanabilir. Sıralama değeri beyaz listeden (enum) seçilir; bilinmeyen değer varsayılana döner ve hata mesajı gösterilir. | Olabilir |

---

## 4. Fonksiyonel Olmayan Gereksinimler

| No | Kategori | Gereksinim |
|---|---|---|
| NFR-01 | Mimari | PHP 8.2+, Composer ile PSR-4 otomatik yükleme, namespace, PSR-12. Katmanlar: router, controller, servis, repository, görünüm. İş mantığı yalnızca servislerde. |
| NFR-02 | Tasarım | Gerekçelendirilmiş en az iki tasarım deseni (bkz. §6). |
| NFR-03 | Veri erişimi | Repository arayüzleri. Aşama 3: PDO + MySQL uygulaması (prepared statement, `ATTR_EMULATE_PREPARES = false`); şema `database/migrations/` içinde sıralı migration dosyalarıyla kurulur; servislerde ve testlerde değişiklik gerekmez. Raporlar SQL'de JOIN + GROUP BY ile hesaplanır. |
| NFR-04 | Eşzamanlılık | Çok adımlı yazma işlemleri (transfer, hafta oynatma, oyuncu yönetimi) bir transaction içinde çalışır. Aşama 3: InnoDB transaction'ı (READ COMMITTED) + değiştirilecek satırlarda `SELECT … FOR UPDATE`; deadlock (1213) veya kilit zaman aşımında (1205) işlem en fazla 3 kez yeniden denenir. Veritabanı kısıtları son savunma hattıdır: `results.fixture_id` birincil anahtar (bir maç iki kez sonuç alamaz), benzersiz e-posta, CHECK (bütçe ≥ 0). Aşama 2 (JSON): dosya üzerinde özel kilit + tamponlu yazma. |
| NFR-05 | Güvenlik | Şifre özeti (`password_hash`), her değerde çıktı kaçışı (`htmlspecialchars`), her POST'ta CSRF token, girişte `session_regenerate_id`, HttpOnly + SameSite oturum çerezi, her işlemde rol kontrolü, her durum değişikliği için POST. |
| NFR-06 | Belirlenebilirlik | Her rastgele adım (fikstür sırası, simülasyon, örnek veri) dışarıdan verilen, tohumlanabilir bir üreteç kullanır; global rastgele durum yoktur. |
| NFR-07 | Test | Çekirdek problem (fikstür, simülasyon, tablo) için en az 10 PHPUnit testi, ayrıca transfer, rapor, güvenlik ve veri saklama testleri. Aynı paket JSON ve MySQL üzerinde çalışır. Eşzamanlılık testleri gerçek paralel süreçlerle yapılır. Gereksinim–test izlenebilirlik tablosu ve test raporu. |
| NFR-08 | Kod kalitesi | PHPStan hatasız geçer; anlaşılır hata mesajları; PHP uyarısı yok. |
| NFR-09 | Kullanılabilirlik | 375 px genişlikte yatay kaydırma olmadan kullanılabilen responsive tasarım. |
| NFR-10 | Performans | 10 kulüp için sezon oluşturmak ve tüm haftaları oynatmak 2 saniyeden kısa sürer. |
| NFR-11 | Süreç | Anlamlı commit geçmişi ve pull request'leri olan GitHub deposu, gereksinim numaralarına bağlı backlog, `docs/ai-gunlugu.md`, `docs/surec-raporu.md`, kurulum talimatlı Türkçe README. |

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
        UC12(Oyuncu ekle / düzenle / sil)
        UC13(Kulüp ve oyuncu istatistiklerini gör)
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
    UC12 --- A
    V --- UC13
    M --- UC13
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
- **Eşzamanlılık:** iki admin aynı anda tıklarsa ikinci istek sezon satırının kilidini bekler; kilit açıldığında ilk hafta artık oynanmış olduğundan ikinci istek bir sonraki haftayı oynatır. Hiçbir maç iki kez oynanmaz.

### UC12 – Oyuncu yönetimi (Aşama 3)
- **Aktör:** Admin. **Ön koşul:** admin olarak giriş yapılmış.
- **Ana akış:** 1) Admin *Yönetim → Oyuncu yönetimi* sayfasını açar, isterse kulübe göre süzer. 2) *Yeni oyuncu* veya *Düzenle* ile formu doldurur. 3) Sistem FR-26 kurallarını kontrol eder, piyasa değerini hesaplar ve kaydeder. 4) Listeye dönülür, başarı mesajı gösterilir.
- **Alternatif akışlar:** 3a) Geçersiz alan → alanın altında hata mesajı, girilen değerler korunur. 3b) Hedef kulübün kadrosu dolu (25) → hata. 3c) Silinecek oyuncunun maç veya transfer geçmişi var ya da kulübü 14 oyuncuya düşecek → silme reddedilir, hiçbir veri değişmez.

### Kullanıcı hikâyeleri (backlog)

| Hikâye | Gereksinim |
|---|---|
| Ziyaretçi olarak ligi takip edebilmek için puan tablosunu görmek istiyorum. | FR-15, FR-16, FR-23 |
| Menajer olarak takımımın daha hücumcu veya daha savunmacı oynaması için diziliş seçmek istiyorum. | FR-07 |
| Menajer olarak daha çok gol atmak için bütçeme uygun bir forvet almak istiyorum. | FR-17, FR-18 |
| Menajer olarak para kazanmak için oyuncu satmak istiyorum. | FR-19, FR-20 |
| Admin olarak her takımın her takımla iç ve dış sahada oynadığı adil bir fikstür oluşturmak istiyorum. | FR-08 |
| Admin olarak sonuçların tekrar üretilip kontrol edilebilmesi için aynı tohumun aynı sezonu vermesini istiyorum. | FR-12 |
| Admin olarak ligi dengelemek için oyuncu ekleyip düzenlemek istiyorum. | FR-26 |
| Ziyaretçi olarak kulüplerin gidişatını görmek için son maç formunu görmek istiyorum. | FR-27 |
| Menajer olarak rakibimi tanımak için kulüp ve oyuncu istatistiklerini görmek istiyorum. | FR-28, FR-29 |
| Menajer olarak bütçeme göre oyuncu bulmak için pazarı fiyata göre sıralamak istiyorum. | FR-30 |

---

## 6. Tasarım

> Ayrıntılı tasarım (sıralı diyagramlar, kilit stratejisi, tüm sınıflar) [tasarim.md](tasarim.md) dosyasındadır. Bu bölüm özetidir.

### 6.1 Katmanlar ve klasörler

```
public/        index.php (tek giriş noktası), css, js
src/Core       Router, Request, Response, Session, Csrf, View, Container, istisnalar
src/Controller Yalnızca HTTP: girdiyi doğrular, servisi çağırır, görünümü seçer
src/Service    İş kuralları ve çekirdek algoritmalar
src/Repository Arayüzler + Pdo/ (MySQL, Aşama 3) + Json/ (Aşama 2) uygulamaları
src/Model      Varlık ve değer nesneleri (Player, Team, Fixture, MatchResult, …)
views/         Şablonlar (yalnızca gösterim)
database/      migrations/ (sıralı şema dosyaları), schema.sql, seed.sql
bin/           migrate.php, seed.php, export-sql.php (komut satırı araçları)
data/          JSON dosyaları (yalnızca STORAGE=json modunda)
tests/         PHPUnit testleri (Unit, Integration, eşzamanlılık)
docs/          SRS, tasarım, izlenebilirlik, test raporu, güvenlik, süreç raporu, YZ günlüğü
```

### 6.2 Tasarım desenleri

| Desen | Nerede | Neden |
|---|---|---|
| **Repository** | `src/Repository/*Interface`, `Pdo*Repository`, `Json*Repository` | Servisler JSON'a veya SQL'e değil, arayüzlere bağımlıdır. Aşama 2 → Aşama 3 geçişinde yalnızca repository sınıfları ve container bağlantıları değişti; 67 testin hiçbiri değiştirilmeden MySQL'de de geçti. |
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

**Veri saklama ve Repository deseni** (Aşama 3: `Pdo*` sınıfları ve `Database` eklendi)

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
    class Database {
      +transactional(work) mixed
      +lock() string
      +all(sql, params) list
      +run(sql, params) void
    }
    class JsonStore {
      +read(collection) list
      +write(collection, rows) void
      +transactional(work) mixed
    }
    TransferService --> TransactionManagerInterface
    TransferService --> PlayerRepositoryInterface
    TransferService --> TeamRepositoryInterface
    TransactionManagerInterface <|.. Database
    TransactionManagerInterface <|.. JsonStore
    PlayerRepositoryInterface <|.. PdoPlayerRepository
    PlayerRepositoryInterface <|.. JsonPlayerRepository
    TeamRepositoryInterface <|.. PdoTeamRepository
    TeamRepositoryInterface <|.. JsonTeamRepository
    PdoPlayerRepository --> Database
    PdoTeamRepository --> Database
    JsonPlayerRepository --> JsonStore
    JsonTeamRepository --> JsonStore
```

### 6.5 Veri modeli (Aşama 3 – MySQL şeması)
Şema `database/migrations/001…007` dosyalarındadır (tek dosya hâli: `database/schema.sql`). Tüm tablolar InnoDB, `utf8mb4_unicode_ci`; 3. normal formdadır. Aşağıdaki ER diyagramı şemayla birebir aynıdır.

```mermaid
erDiagram
    users ||--o| teams : "yönetir (manager_id)"
    teams |o--o{ players : "sahiptir (team_id)"
    teams ||--o{ fixtures : "ev sahibi (home_team_id)"
    teams ||--o{ fixtures : "deplasman (away_team_id)"
    fixtures ||--o| results : "sonuç (fixture_id)"
    results ||--o{ goal_events : "içerir (fixture_id)"
    players ||--o{ goal_events : "atar (player_id)"
    teams ||--o{ goal_events : "takım (team_id)"
    players ||--o{ transfers : "transfer edilir (player_id)"
    teams |o--o{ transfers : "nereden / nereye"

    users {
        int id PK
        varchar name
        varchar email UK
        varchar password_hash
        enum role "admin | manager"
        datetime created_at
    }
    teams {
        int id PK
        varchar name UK
        varchar short_name
        varchar city
        bigint budget "CHECK >= 0"
        varchar formation
        int manager_id FK,UK "NULL = menajersiz"
    }
    players {
        int id PK
        int team_id FK "NULL = serbest"
        varchar name
        enum position "GK | DEF | MID | FWD"
        tinyint age
        tinyint rating
        bigint value
        tinyint is_listed
        bigint asking_price "NULL olabilir"
    }
    seasons {
        tinyint id PK "her zaman 1"
        int seed
        smallint total_weeks
        datetime generated_at
    }
    fixtures {
        int id PK
        smallint week
        int home_team_id FK
        int away_team_id FK
        tinyint played
    }
    results {
        int fixture_id PK,FK
        tinyint home_goals
        tinyint away_goals
        int seed
        varchar home_formation
        varchar away_formation
        decimal home_gk_def_mid_att "4 sütun"
        decimal away_gk_def_mid_att "4 sütun"
        datetime played_at
    }
    goal_events {
        int id PK
        int fixture_id FK
        tinyint minute "1-90"
        int team_id FK
        int player_id FK
    }
    transfers {
        int id PK
        int player_id FK
        int from_team_id FK "NULL = serbest"
        int to_team_id FK "NULL = serbest"
        bigint fee
        enum type "purchase | quick_sale"
        datetime created_at
    }
```

| Tablo | Önemli kısıtlar ve indeksler |
|---|---|
| users | `UNIQUE(email)` – aynı e-postayla iki kayıt aynı anda gelse bile ikincisi reddedilir. |
| teams | `UNIQUE(name)`, `UNIQUE(manager_id)` (bir menajer = bir kulüp), FK users `ON DELETE SET NULL`, `CHECK(budget >= 0)`. |
| players | FK teams `ON DELETE SET NULL`, `CHECK` yaş/güç/değer/fiyat, pazar araması için `INDEX(is_listed, rating)`. |
| seasons | Tek satır: `CHECK(id = 1)`. Hafta oynatırken kilitlenen satır budur. |
| fixtures | `UNIQUE(home_team_id, away_team_id)` (her eşleşme bir kez), `CHECK(home <> away)`, `INDEX(week, id)`. |
| results | Birincil anahtar `fixture_id`: bir maçın ikinci sonucu veritabanı düzeyinde imkânsızdır. Takım güçleri 8 ayrı `DECIMAL(5,2)` sütunda (`home_gk … away_att`). |
| goal_events | FK results `ON DELETE CASCADE`, FK players, FK teams, `CHECK(minute BETWEEN 1 AND 90)`. |
| transfers | FK players; from/to FK teams `ON DELETE SET NULL` (NULL = serbest oyuncu havuzu); `CHECK(fee >= 0)`. |
| schema_migrations | Uygulanan migration dosyalarının listesi (`bin/migrate.php` tarafından tutulur). |

Rapor sorgusu (JOIN + GROUP BY), gol krallığı (`PdoReportRepository::topScorers`):
```sql
SELECT p.id AS player_id, p.name, t.name AS team, s.goals
FROM (SELECT player_id, COUNT(*) AS goals, MAX(fixture_id) AS last_fixture
      FROM goal_events GROUP BY player_id) s
JOIN players p ON p.id = s.player_id
JOIN goal_events lg ON lg.player_id = s.player_id AND lg.fixture_id = s.last_fixture
JOIN teams t ON t.id = lg.team_id
GROUP BY p.id, p.name, t.name, s.goals
ORDER BY s.goals DESC, p.name COLLATE utf8mb4_bin, p.id
LIMIT 10;
```
Golcünün kulübü, son golünü attığı takımdır; böylece sezon içinde transfer olan oyuncu doğru kulüpte gösterilir.

---

## 7. Sunum için kabul ölçütleri

1. **Aynı tohum ⇒ aynı sonuç:** sezon iki kez 42 tohumuyla oluşturulup tüm haftalar oynatılır; tablolar aynıdır (test `LeagueServiceTest::testSameSeedReproducesTheWholeSeason`).
2. **Her takım diğer her takımla tam iki kez oynar**, bir kez iç sahada, bir kez deplasmanda (`FixtureGeneratorTest`).
3. **Averaj eşitliği:** puanı eşit iki takım averaja, sonra atılan gole göre sıralanır (`StandingsCalculatorTest`).
4. Bütçesi yetmeyen bir satın alma reddedilir ve hiçbir veri değişmez (`TransferServiceTest`).
5. **Aynı oyuncuyu aynı anda iki kulüp satın almaya çalışır:** yalnızca biri alır, para bir kez el değiştirir (`ConcurrencyTest`, gerçek paralel PHP süreçleriyle).
6. **Veriler MySQL'de:** `database/schema.sql` ve `database/seed.sql` phpMyAdmin'den içe aktarılınca uygulama aynı örnek veriyle açılır.
