# Tasarım Belgesi

Proje #3 – Futbol Menajerlik · Aşama 3 (MySQL) · 15.12.2026

Bu belge uygulamanın nasıl kurulduğunu anlatır: katmanlar, tasarım desenleri, sınıflar, veritabanı şeması, transaction ve kilit stratejisi, JSON'dan veritabanına geçiş. Gereksinimler [srs.md](srs.md) belgesindedir.

## 1. Mimari

Framework kullanılmaz. Her istek tek giriş noktasından (`public/index.php`) geçer ve aşağıdaki katmanlardan sırayla ilerler. Her katman yalnızca bir alttakini bilir.

```mermaid
flowchart TB
    B([Tarayıcı]) -->|HTTP| FC["public/index.php<br>(Front Controller)"]
    FC --> RT[Router<br>yol + metot → controller]
    RT --> C[Controller<br>HTTP girdi/çıktı, yetki, CSRF]
    C --> S[Servis<br>iş kuralları, algoritmalar]
    C --> V[View<br>şablon + e() kaçışı]
    S --> TX[[TransactionManagerInterface]]
    S --> RI[[Repository arayüzleri]]
    RI --> PDO["Pdo*Repository<br>(MySQL – varsayılan)"]
    RI -.-> JS["Json*Repository<br>(STORAGE=json)"]
    PDO --> DB[(MySQL / MariaDB)]
    JS -.-> F[(data/*.json)]
    C -->|JSON| API[/api/standings, /api/market/]
```

| Katman | Klasör | Sorumluluk | Bilmediği şey |
|---|---|---|---|
| Adres üretimi | `BaseUrl`, `url()` | Uygulamanın bulunduğu klasörü algılar, tüm bağlantıları ona göre üretir | Sabit yol |
| Front controller | `public/index.php` | Oturumu başlatır, rotaları tanımlar, hataları yakalar (404/403/405/419/500) | İş kuralları |
| Router | `src/Core/Router.php` | `GET /teams/{id}` gibi kalıpları eşler; yanlış metotta 405 | Controller'ın içi |
| Controller | `src/Controller/` | Girdiyi okur, yetkiyi ve CSRF'i kontrol eder, servisi çağırır, görünümü seçer, POST'tan sonra yönlendirir (PRG) | SQL, dosya |
| Servis | `src/Service/` | Tüm oyun kuralları: fikstür, simülasyon, transfer, oyuncu yönetimi, istatistik | HTTP, SQL |
| Repository | `src/Repository/` | Veriyi okur/yazar; arayüz + iki uygulama | İş kuralları |
| Model | `src/Model/` | Varlıklar (`Player`, `Team` …) ve değer nesneleri (`TeamStrength`, `MarketSearch` …), enum'lar | Veri saklama |
| View | `views/` | HTML üretir; her değer `e()` ile kaçışlanır | Veri saklama |

**Bağımlılıkların kurulması.** `src/bootstrap.php` bir `Container` kurar. `.env` içindeki `STORAGE` değerine göre `mysql` ise `Pdo*` repository'leri ve `Database`, `json` ise `Json*` repository'leri ve `JsonStore` bağlanır. Servisler bu farkı hiç görmez. Testler de aynı bootstrap'ı kullanır, yalnızca saat (`ClockInterface`) ve veritabanı adı değiştirilir.

## 2. Tasarım desenleri

| Desen | Nerede | Neden seçildi | Alternatif ve neden seçilmedi |
|---|---|---|---|
| **Repository** | `*RepositoryInterface`, `Pdo*Repository`, `Json*Repository` | Aşama 2'de JSON, Aşama 3'te MySQL. Servisler arayüze bağlı olduğu için geçişte servisler ve 67 test değişmedi; aynı test paketi iki depolamada da çalışır. | Active Record (`$player->save()` modelin içinde): model veritabanına bağlanır, JSON/MySQL değişimi tüm modelleri etkilerdi. |
| **Strategy** | `FormationStrategyInterface` → `Formation442`, `Formation433`, `Formation451`, `Formation532`; `FormationRegistry` | Her diziliş ilk 11 yerlerini ve güç çarpanlarını değiştirir. Yeni diziliş = yeni sınıf; `MatchSimulator` ve `LineupSelector` değişmez (açık/kapalı ilkesi). | `switch ($formation)` blokları: her yeni dizilişte simülatörü değiştirmek gerekirdi. |
| Front Controller | `public/index.php` + `Router` | Oturum, CSRF, hata sayfaları ve güvenlik başlıkları tek yerde. | Her sayfa için ayrı `.php` dosyası: kontroller her dosyada tekrarlanırdı. |
| Dependency Injection | `Container`, constructor injection | Testler sabit saat, tohumlu üreteç, test veritabanı verebilir. | Servislerin `new` ile kendi bağımlılıklarını kurması: test edilemezdi. |
| Unit of Work (basit) | `TransactionManagerInterface::transactional()` | Çok adımlı işlemler (transfer: oyuncu + iki bütçe + kayıt) ya tamamen olur ya hiç olmaz. | Her repository çağrısının ayrı commit'i: yarıda kalan transfer para kaybettirirdi. |

## 3. Sınıf diyagramları

### 3.1 Lig ve simülasyon (çekirdek problem)

```mermaid
classDiagram
    direction LR
    class LeagueService {
      +generateSeason(seed) Season
      +playNextWeek() list
      +playRemaining() int
      +reset() void
      +table() list~StandingRow~
    }
    class FixtureGenerator { +generate(teamIds, random) list~Fixture~ }
    class MatchSimulator { +simulate(home, homeSquad, away, awaySquad, seed) SimulationOutcome }
    class StandingsCalculator { +calculate(teams, fixtures, results) list~StandingRow~ }
    class StandingRow { +form list~string~ +points() int +goalDifference() int }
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
    StandingsCalculator ..> StandingRow
    MatchSimulator --> LineupSelector
    MatchSimulator --> RandomGeneratorInterface
    LineupSelector --> FormationStrategyInterface
    FormationStrategyInterface <|.. Formation442
    FormationStrategyInterface <|.. Formation433
    FormationStrategyInterface <|.. Formation451
    FormationStrategyInterface <|.. Formation532
    RandomGeneratorInterface <|.. SeededRandom
```

### 3.2 Transfer, oyuncu yönetimi, istatistik

```mermaid
classDiagram
    direction LR
    class TransferService {
      +buy(teamId, playerId) Transfer
      +listPlayer(teamId, playerId, price) Player
      +delist(teamId, playerId) Player
      +quickSell(teamId, playerId) Transfer
    }
    class PlayerAdminService {
      +create(input) Player
      +update(id, input) Player
      +delete(id) Player
    }
    class ClubStatsService {
      +clubStats(teamId) array
      +playerGoals(playerId) int
    }
    class ReportService {
      +topScorers(limit) list
      +summary() array
      +biggestWin() array
    }
    class ReportRepositoryInterface {
      <<interface>>
      +topScorers(limit) list
      +totals() array
      +biggestWin() array
    }
    TransferService --> TransactionManagerInterface
    TransferService --> PlayerRepositoryInterface
    TransferService --> TeamRepositoryInterface
    TransferService --> TransferRepositoryInterface
    PlayerAdminService --> TransactionManagerInterface
    PlayerAdminService --> PlayerRepositoryInterface
    PlayerAdminService --> TeamRepositoryInterface
    ClubStatsService --> FixtureRepositoryInterface
    ClubStatsService --> ResultRepositoryInterface
    ReportService --> ReportRepositoryInterface
    ReportRepositoryInterface <|.. PdoReportRepository
    ReportRepositoryInterface <|.. JsonReportRepository
```

### 3.3 Veri erişimi (Repository deseni)

```mermaid
classDiagram
    direction LR
    class TransactionManagerInterface {
      <<interface>>
      +transactional(work) mixed
    }
    class PlayerRepositoryInterface {
      <<interface>>
      +findById(id) Player
      +findByTeam(teamId) list
      +countByTeam(teamId) int
      +searchMarket(MarketSearch) MarketPage
      +save(Player) Player
      +delete(id) void
      +hasHistory(id) bool
    }
    class Database {
      +connect(Config) Database
      +transactional(work) mixed
      +lock() string
      +run(sql, params) void
      +all(sql, params) list
      +one(sql, params) array
    }
    class JsonStore {
      +read(collection) list
      +write(collection, rows) void
      +transactional(work) mixed
    }
    class Migrator {
      +createDatabase(name) void
      +migrate(Database) list
    }
    TransactionManagerInterface <|.. Database
    TransactionManagerInterface <|.. JsonStore
    PlayerRepositoryInterface <|.. PdoPlayerRepository
    PlayerRepositoryInterface <|.. JsonPlayerRepository
    PdoPlayerRepository --> Database
    JsonPlayerRepository --> JsonStore
    Migrator --> Database
```

Aynı yapı `Team`, `User`, `Fixture`, `Result`, `Season`, `Transfer` ve `Report` repository'leri için de geçerlidir (her birinin `Pdo*` ve `Json*` uygulaması vardır).

## 4. Veritabanı

### 4.1 Şema ve ER diyagramı

Şema `database/migrations/` içindeki sıralı dosyalardır. ER diyagramı ve tablo kısıtları [srs.md §6.5](srs.md#65-veri-modeli-aşama-3--mysql-şeması) bölümündedir; diyagram şemayla birebir aynıdır.

| Dosya | İçerik |
|---|---|
| `001_create_users.sql` | `users` |
| `002_create_teams.sql` | `teams` (FK → users) |
| `003_create_players.sql` | `players` (FK → teams) |
| `004_create_seasons.sql` | `seasons` (tek satır) |
| `005_create_fixtures.sql` | `fixtures` (FK → teams ×2) |
| `006_create_results.sql` | `results` (PK/FK → fixtures), `goal_events` (FK → results, teams, players) |
| `007_create_transfers.sql` | `transfers` (FK → players, teams ×2) |

**Çalıştırma sırası:** dosyalar ad sırasıyla (001 → 007) çalışır; her tablo yalnızca kendinden önce oluşturulan tablolara FK verir. `bin/migrate.php` uygulanan dosyaları `schema_migrations` tablosuna yazar; ikinci çalıştırmada yalnızca yeni dosyaları uygular. phpMyAdmin kullanıcıları için aynı şema tek dosyada: `database/schema.sql`, örnek veri: `database/seed.sql` (bkz. README).

### 4.2 Tasarım kararları

| Karar | Neden |
|---|---|
| Para `BIGINT` (tam avro) | Kayan noktalı sayıda yuvarlama hatası olur; tam sayı kesindir. |
| `results.fixture_id` birincil anahtar | Bir maçın ikinci sonucu veritabanı düzeyinde imkânsız: kilit unutulsa bile maç iki kez oynanamaz (bkz. test raporu §4, kontrol deneyi). |
| Takım güçleri 8 `DECIMAL(5,2)` sütun | JSON'daki iç içe `home_strength` nesnesi 1NF'yi bozardı; ayrı sütunlar sorgulanabilir. |
| `goal_events` ayrı tablo | JSON'da sonucun içindeki dizi; ayrı tabloyla gol krallığı tek `GROUP BY` sorgusudur. |
| `transfers.from/to_team_id` NULL olabilir | NULL = serbest oyuncu havuzu; kulüp silinirse geçmiş kalır (`ON DELETE SET NULL`). |
| `seasons` tek satır, `CHECK(id = 1)` | Aynı anda tek sezon (SRS varsayımı); hafta oynatırken kilitlenen satır. |
| `fixtures.id` elle verilir | Maç tohumu `crc32("tohum:maçNo")` maç numarasına bağlıdır; aynı tohum ⇒ aynı numaralar ⇒ aynı sonuçlar. |
| `utf8mb4_unicode_ci` + sıralamada `utf8mb4_bin` | Türkçe karakterler doğru saklanır; ad sıralaması JSON sürümüyle aynı çıksın diye ikili karşılaştırma. |

### 4.3 Rapor sorguları (JOIN + GROUP BY)

`PdoReportRepository`:
- **Gol krallığı:** `goal_events` oyuncuya göre gruplanır (`COUNT`), `players` ve son golün takımı (`teams`) ile birleştirilir.
- **Özet:** `results` üzerinde `COUNT`, `SUM(home_goals + away_goals)`, `SUM(home_goals > away_goals)` vb.
- **En farklı galibiyet:** `results` ⨝ `fixtures` ⨝ `teams` ×2, `ORDER BY ABS(home_goals − away_goals) DESC`.

Aynı raporların JSON sürümü `JsonReportRepository`'de PHP dizileriyle hesaplanır; `ReportServiceTest` iki sürümün de sonuçların yeniden sayımıyla aynı çıktığını doğrular.

## 5. Transaction ve kilit stratejisi

### 5.1 Kurallar
1. Birden fazla satırı değiştiren her servis metodu `TransactionManagerInterface::transactional()` içinde çalışır.
2. Transaction içinde, değiştirilecek satırlar **önce okunur ve kilitlenir**: `Database::lock()` transaction açıksa `FOR UPDATE` döndürür. Kilitleyen okumalar: `players.findById`, `teams.findById`, `teams.findByManager`, `fixtures.findById`, `fixtures.findByWeek`, `seasons.get`.
3. Kurallar (bütçe, kadro sınırı, "satılık mı?") **kilit alındıktan sonra** okunan verilerle kontrol edilir. Böylece ikinci istek, ilkinin sonucunu görür.
4. Yalıtım seviyesi `READ COMMITTED`: kilit bekleyen istek, kilit açılınca satırın **son commit edilmiş** hâlini okur.
5. İç içe çağrılar (ör. bir servis başka bir servisi çağırırsa) dıştaki transaction'a katılır; tek commit vardır.
6. Deadlock (MySQL hata 1213) veya kilit zaman aşımı (1205) olursa transaction geri alınır ve kısa rastgele bir beklemeden sonra en fazla 3 kez yeniden denenir.

### 5.2 Örnek: aynı oyuncuyu iki kulüp aynı anda alıyor

```mermaid
sequenceDiagram
    participant A as İstek A (Kulüp 1)
    participant DB as MySQL
    participant B as İstek B (Kulüp 2)
    A->>DB: BEGIN
    B->>DB: BEGIN
    A->>DB: SELECT … FROM teams WHERE id=1 FOR UPDATE
    A->>DB: SELECT … FROM players WHERE id=7 FOR UPDATE
    B->>DB: SELECT … FROM teams WHERE id=2 FOR UPDATE
    B->>DB: SELECT … FROM players WHERE id=7 FOR UPDATE
    Note over B,DB: B bekler (satır A'da kilitli)
    A->>DB: kurallar OK → UPDATE players, UPDATE teams, INSERT transfers
    A->>DB: COMMIT (kilitler açılır)
    DB-->>B: oyuncu 7 (artık Kulüp 1'in, listede değil)
    B->>B: "satılık değil" → istisna
    B->>DB: ROLLBACK (hiçbir şey değişmez)
```

### 5.3 Örnek: iki "hafta oynat" tıklaması
İlk istek `seasons` satırını ve haftanın maçlarını kilitler, 1. haftayı oynatır, commit eder. İkinci istek kilit açılınca 1. haftayı oynanmış görür ve 2. haftayı oynatır. Kilit olmasa bile `results` birincil anahtarı ikinci sonucu reddeder; yeniden deneme mantığı işlemi tekrarlatır.

### 5.4 JSON modunda
`JsonStore::transactional()` `data/.lock` dosyasına özel `flock()` alır (tüm veri için tek kilit), yazmaları bellekte tutar ve yalnızca işlem başarılı biterse dosyalara yazar; hata olursa atar. Aynı `ConcurrencyTest` JSON modunda da geçer.

## 6. JSON'dan veritabanına geçiş

| Aşama 2 (JSON) | Aşama 3 (MySQL) | Değişen kod |
|---|---|---|
| `data/users.json` … `transfers.json` | 8 tablo (`database/migrations/`) | Yeni: `Pdo*Repository` (8 sınıf), `Database`, `Migrator`, `Config` |
| Sonucun içinde `events` dizisi | `goal_events` tablosu | `PdoResultRepository` olayları ayrı tabloya yazar, okurken birleştirir |
| `home_strength` nesnesi | 4 + 4 `DECIMAL` sütun | `PdoResultRepository` |
| `JsonStore` dosya kilidi | InnoDB transaction + `FOR UPDATE` | `Database::transactional`, `lock()` |
| PHP'de rapor hesaplama | SQL `JOIN` + `GROUP BY` | Yeni `ReportRepositoryInterface`; `ReportService` artık repository'yi kullanır |
| `bin/seed.php` JSON'a yazar | Aynı script MySQL'e yazar; `bin/export-sql.php` → `schema.sql`, `seed.sql` | `bin/` |
| Tarihler ISO-8601 metin | `DATETIME` | `Database::toDateTime / fromDateTime` (modeller ISO-8601 kullanmaya devam eder) |
| – | `.env` (`STORAGE`, `DB_*`) | `Config`, `bootstrap.php` |

**Değişmeyenler:** oyun kurallarını içeren tüm servisler (lig, simülasyon, transfer, kimlik doğrulama), controller'lar, görünümler, modeller ve Aşama 2'nin 67 testi. Geçiş sırasında değişen servisler yalnızca `ReportService` (raporlar SQL'e taşındı) ve `Seeder` (ikinci test hesabı eklendi) oldu.

**Geçiş nasıl doğrulandı:** (1) aynı test paketi `TEST_STORAGE=json` ve `TEST_STORAGE=mysql` ile çalıştırıldı, ikisi de geçti; (2) aynı tohumlarla (örnek veri 2026, sezon 42) iki depolamada tüm sezon oynatıldı: puan tablosu ve gol krallığı birebir aynı çıktı; (3) `schema.sql` + `seed.sql` boş bir veritabanına aktarılıp sayılar ve Türkçe karakterler kontrol edildi.

## 7. Klasör yapısı

```
public/          index.php (tek giriş), css/app.css, js/app.js
src/Core/        Router, Request, Response, Session, Csrf, View, Container, Config, istisnalar
src/Controller/  Auth, Home, Team, League, Transfer, Report, Player, Admin, PlayerAdmin, Api
src/Service/     LeagueService, FixtureGenerator, MatchSimulator, LineupSelector, StandingsCalculator,
                 TransferService, PlayerAdminService, ClubStatsService, ReportService, AuthService,
                 TeamService, Seeder, DemoScenario, Formation/, Random/, Clock/
src/Repository/  *Interface, Pdo/ (MySQL), Json/ (JSON)
src/Model/       Player, Team, Fixture, MatchResult, GoalEvent, Transfer, Season, User, enum'lar …
views/           layout, partials/, home, auth/, teams/, players/, league/, transfers/, reports/, admin/, errors/
database/        migrations/001…007, schema.sql, seed.sql
bin/             migrate.php, seed.php, export-sql.php
tests/           Unit/, Integration/, Support/
docs/            srs.md, tasarim.md, izlenebilirlik.md, test-raporu.md, guvenlik.md, ai-gunlugu.md, surec-raporu.md
```
