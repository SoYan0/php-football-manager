# Software Requirements Specification (SRS)
## Football Manager Game — PHP Programming Term Project (Project #3)

| Item | Value |
|---|---|
| Document version | 1.0 (Stage 2 – JSON storage) |
| Date | 2026-12-09 |
| Course | PHP Programming |
| Instructor | Mustafa Nuri Ural |
| Project | #3 Football Manager Game (difficulty 4 / 5) |
| Team members | Abdulaziz Wakah (2207231586) · Abdirisak Abdulle (2207231516) |
| Standard followed | Structure adapted from IEEE 830 / ISO/IEC/IEEE 29148 |


> **Archived:** this is the English SRS version 1.0 as handed in for Stage 2. The current requirements document is the Turkish [srs.md](../srs.md) (version 2.0, Stage 3: MySQL, FR-26 – FR-30).

---

## 1. Introduction

### 1.1 Purpose
This document specifies the requirements of a browser-based football manager game. It is the reference for design, implementation, testing and grading. Every requirement has an ID (`FR-xx`, `NFR-xx`) that is traced to tests in [izlenebilirlik.md](../izlenebilirlik.md) (Turkish).

### 1.2 Scope
Managers each run one club in a league: they manage the squad, choose a formation and trade players on a transfer market with a budget. An administrator generates a double round-robin fixture list and plays the league week by week. Matches are simulated on the server from player strengths using a **seeded** random generator, so the same seed always gives the same result. A league table is kept sorted by points, goal difference and goals scored.

**Stage 2 (this delivery)** stores all data in JSON files behind repository interfaces. **Stage 3** will replace only the repository implementations with PDO + MySQL; services, controllers and tests stay the same.

**Out of scope** (from the project card): match animation, player development, injuries, youth academy. Also out of scope: real money, e-mail, chat.

### 1.3 Definitions

| Term | Meaning |
|---|---|
| Double round-robin | Every team plays every other team twice: once at home, once away. |
| Week (matchday) | A set of fixtures in which every team plays at most once. |
| Bye | With an odd number of teams, the team without an opponent in a week. |
| Goal difference (GD, *averaj*) | Goals for − goals against. |
| Formation | Tactical shape (e.g. 4-4-2) that decides how many defenders, midfielders and forwards start and changes team strength. |
| Starting XI | The 11 players chosen to play a match. |
| Seed | Integer that initialises the random generator; same seed ⇒ same sequence. |
| Listed player | A player put on the transfer list with an asking price. |
| Free agent | A player with no club. |

### 1.4 References
- *PHP Programlama – Öğrenci Kılavuzu* (2026)
- *PHP Programlama – Proje Konuları ve Beklentiler*, project card #3
- PSR-4, PSR-12 (PHP-FIG)

---

## 2. Overall Description

### 2.1 Product perspective
A stand-alone web application written in plain PHP 8.2+ (no framework), served through a single front controller `public/index.php`.

```mermaid
flowchart LR
    B([Browser]) -- HTTP --> FC[public/index.php<br>front controller]
    FC --> R[Router] --> C[Controller]
    C --> S[Service]
    C --> V[View<br>templates, output escaping]
    S --> RI[[Repository interface]]
    RI --> J[(Json*Repository<br>Stage 2)]
    RI -.-> P[(Pdo*Repository<br>Stage 3)]
```

### 2.2 User classes

| Role | Description |
|---|---|
| Visitor | Not logged in. Can view the league table, fixtures and match summaries, register and log in. |
| Manager | Registered user. Claims one unmanaged club, sets its formation, buys and sells players, sees transfer history. |
| Administrator | Generates the season (with a seed), plays the next week or the whole season, resets the season. |

### 2.3 Operating environment
- PHP ≥ 8.2 with `json`, `session`, `mbstring`; Composer 2.
- Any modern browser; usable at 375 px width.
- Stage 2: writable `data/` directory. Stage 3: MySQL/MariaDB.

### 2.4 Constraints
- No PHP framework (Laravel, Symfony…). Composer dev tools (PHPUnit, PHPStan) are allowed.
- Layered architecture: router → controller → service → repository → view.
- Only `public/` is reachable from the browser.
- All game rules and randomness run on the server. Nothing the browser sends about scores or results is trusted.

### 2.5 Assumptions
- One league, one season at a time.
- Club money is kept as whole euros (integers) to avoid floating-point rounding.

---

## 3. Functional Requirements

### 3.1 Accounts and authorisation

| ID | Requirement | Priority |
|---|---|---|
| FR-01 | A visitor can register with name, e-mail and password (min. 8 characters, confirmed). E-mail must be valid and unique. New users get the **manager** role. | Must |
| FR-02 | A user can log in with e-mail and password and log out. The session ID is regenerated at login. Wrong credentials show one generic error. | Must |
| FR-03 | There are two roles, **admin** and **manager**. Every action checks the role and, for team actions, that the team belongs to the logged-in manager. | Must |

### 3.2 Clubs and squads

| ID | Requirement | Priority |
|---|---|---|
| FR-04 | The league has at least 8 clubs, each with at least 14 players (seed data: 10 clubs × 16 players + free agents). | Must |
| FR-05 | A manager without a club can claim one club that has no manager. A manager has at most one club. | Must |
| FR-06 | Anyone can view a club's squad: name, position, age, rating, market value, transfer-list status. The manager sees the current starting XI. | Must |
| FR-07 | A manager can choose a formation (4-4-2, 4-3-3, 4-5-1, 5-3-2). The best starting XI for that formation is picked automatically (best goalkeeper, then the best players per position; missing positions are filled by other outfield players with a 15 % out-of-position penalty). | Must |

### 3.3 Season, fixtures and simulation (core problem)

| ID | Requirement | Priority |
|---|---|---|
| FR-08 | The admin generates a **double round-robin** fixture list with a seed: with *n* teams (even) there are 2(n−1) weeks; every pair plays exactly twice, once at each team's home; each team plays at most once per week. With odd *n*, one team has a bye each week. | Must |
| FR-09 | The fixture list is shown by week. | Must |
| FR-10 | The admin can play the next week or all remaining weeks. A played fixture can never be played again, even if two requests arrive at once. | Must |
| FR-11 | A match is simulated from the two starting XIs, the formations and a small home advantage. Expected goals depend on attack/midfield vs. defence/goalkeeper strength; goals are drawn from a Poisson distribution; each goal gets a minute (1–90) and a scorer chosen by position weight × rating. | Must |
| FR-12 | Simulation is **seedable**: the match seed is derived from the season seed and the fixture ID. Same seed and same line-ups ⇒ identical score and goal events. | Must |
| FR-13 | Each match has a summary page: score, goal events (minute, scorer), formations and team strength values. | Must |
| FR-14 | The admin can reset the season (removes fixtures and results). | Should |

### 3.4 League table

| ID | Requirement | Priority |
|---|---|---|
| FR-15 | The table shows played, won, drawn, lost, goals for, goals against, goal difference and points (win 3, draw 1, loss 0). | Must |
| FR-16 | Order: points ↓, goal difference ↓, goals for ↓, then club name A→Z. | Must |

### 3.5 Transfer market

| ID | Requirement | Priority |
|---|---|---|
| FR-17 | The market lists players that are on the transfer list or free agents. It can be **searched** by name and **filtered** by position and maximum price, with pagination. | Must |
| FR-18 | A manager can **buy** a listed player or a free agent. Rules: enough budget for the price; the squad must stay ≤ 25; the seller must stay ≥ 14; a manager cannot buy their own player. The price is the asking price (listed) or market value (free agent). Money moves from buyer to seller in one atomic operation. | Must |
| FR-19 | A manager can **list** their own player with an asking price (> 0) or remove them from the list. | Must |
| FR-20 | A manager can **quick-sell** their own player to the free-agent pool for 75 % of market value. The squad must stay ≥ 14. | Must |
| FR-21 | Every completed transfer is recorded (player, from, to, fee, type, date) and shown in a transfer history. | Must |

### 3.6 Reports and AJAX

| ID | Requirement | Priority |
|---|---|---|
| FR-22 | A statistics page shows top scorers, league summary (matches played, total and average goals, home/draw/away win percentages) and the biggest win. | Must |
| FR-23 | A JSON endpoint returns the current league table; the table page refreshes from it without reloading. | Must |
| FR-24 | A JSON endpoint returns market search results; the market page updates while the user types. | Must |
| FR-25 | Forms that fail validation show clear messages and keep the values the user entered. | Must |

---

## 4. Non-Functional Requirements

| ID | Category | Requirement |
|---|---|---|
| NFR-01 | Architecture | PHP 8.2+, Composer PSR-4 autoloading, namespaces, PSR-12. Layers: router, controller, service, repository, view. Business logic only in services. |
| NFR-02 | Design | At least two justified design patterns (see §6). |
| NFR-03 | Data access | Repository interfaces. Stage 2: JSON implementation; Stage 3: PDO + MySQL implementation with no change to services or tests. |
| NFR-04 | Concurrency | Multi-step writes (transfer, playing a week) run in a transaction. Stage 2: exclusive file lock + buffered writes committed together, discarded on error. Stage 3: DB transaction + `SELECT … FOR UPDATE`. |
| NFR-05 | Security | Password hashing (`password_hash`), output escaping (`htmlspecialchars`) on every value, CSRF token on every POST, `session_regenerate_id` at login, HttpOnly + SameSite session cookie, role check on every action, POST for every state change. |
| NFR-06 | Determinism | Every random step (fixture order, simulation, seed data) uses an injected seedable generator; no global random state. |
| NFR-07 | Testing | ≥ 10 PHPUnit tests for the core problem (fixtures, simulation, table), plus tests for transfers and storage. Requirement–test traceability table. |
| NFR-08 | Code quality | PHPStan passes with no errors; clear error messages; no PHP warnings. |
| NFR-09 | Usability | Responsive layout with no horizontal scroll at 375 px. |
| NFR-10 | Performance | Generating a season and playing all weeks for 10 clubs takes under 2 s. |
| NFR-11 | Process | GitHub repo with meaningful commits, GitHub Projects backlog linked to requirement IDs, `docs/ai-gunlugu.md`, README with setup steps. |

---

## 5. Use Cases

```mermaid
flowchart LR
    V([Visitor])
    M([Manager])
    A([Admin])
    subgraph System[Football Manager system]
        direction TB
        UC1(Register)
        UC2(Log in)
        UC3(View table / fixtures / match)
        UC4(Claim club)
        UC5(Set formation)
        UC6(Search market)
        UC7(Buy player)
        UC8(List / quick-sell player)
        UC9(Generate season)
        UC10(Play week / season)
        UC11(Reset season)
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
A manager is also a registered user, so the manager can do everything a visitor can.

### UC7 – Buy player
- **Actor:** Manager. **Pre-condition:** logged in, owns a club.
- **Main flow:** 1) Manager opens the market, searches/filters. 2) Clicks *Buy* on a player. 3) System locks storage, re-reads club and player, checks the rules in FR-18. 4) System moves the player, subtracts the price from the buyer, adds it to the seller (if any), records the transfer, commits. 5) Shows a success message.
- **Alternative flows:** 3a) Budget too low → "Not enough budget: price €X, budget €Y". 3b) Squad full → "Your squad already has 25 players". 3c) Player no longer available → "This player is not for sale". Nothing is changed.

### UC10 – Play next week
- **Actor:** Admin. **Pre-condition:** season generated, weeks remaining.
- **Main flow:** 1) Admin clicks *Play next week*. 2) System locks storage, finds the first week with unplayed fixtures. 3) For each fixture: builds both starting XIs, derives the match seed, simulates, stores the result and marks the fixture played. 4) Commits; shows results.
- **Alternative flow:** 2a) All weeks played → "The season is finished".

### User stories (backlog)

| Story | Requirement |
|---|---|
| As a visitor I want to see the league table so that I can follow the league. | FR-15, FR-16, FR-23 |
| As a manager I want to pick a formation so that my team plays more attacking or defensive. | FR-07 |
| As a manager I want to buy a striker within my budget so that I score more goals. | FR-17, FR-18 |
| As a manager I want to sell a player so that I raise money. | FR-19, FR-20 |
| As an admin I want to generate a fair fixture list so that every team plays every other team home and away. | FR-08 |
| As an admin I want the same seed to give the same season so that results can be reproduced and checked. | FR-12 |

---

## 6. Design

### 6.1 Layers and folders

```
public/        index.php (front controller), css, js
src/Core       Router, Request, Response, Session, Csrf, View, Container, exceptions
src/Controller HTTP handling only: validates input, calls a service, picks a view
src/Service    Business rules and core algorithms
src/Repository Interfaces + Json/ implementations (Stage 3 adds Pdo/)
src/Model      Entities and value objects (Player, Team, Fixture, MatchResult, …)
views/         Templates (display only)
data/          JSON files (Stage 2 storage, created by bin/seed.php)
tests/         PHPUnit tests
docs/          SRS, traceability, AI log
```

### 6.2 Design patterns

| Pattern | Where | Why |
|---|---|---|
| **Repository** | `src/Repository/*Interface`, `Json*Repository` | Services depend on interfaces, not on JSON or SQL. The Stage 2 → Stage 3 switch changes only the repository classes and the container wiring; tests keep working. |
| **Strategy** | `FormationStrategyInterface` with `Formation442`, `Formation433`, `Formation451`, `Formation532` | Each formation changes the line-up slots and the strength modifiers. New formations are added as new classes without touching `MatchSimulator` (open/closed principle). |
| Front Controller | `public/index.php` + `Router` | One entry point for sessions, CSRF and error handling. |
| Dependency Injection | `Container`, constructor injection | Lets tests pass a fixed-seed random generator and a temporary data directory. |

### 6.3 Core algorithms

**Fixture generation (circle method).** Fix team 0, rotate the others one place each round. In round *r*, pair position *i* with position *n−1−i*. The first half has *n−1* rounds; home/away alternate each round to balance home games. The second half repeats the first with home and away swapped. With odd *n* a "bye" placeholder is added. Time complexity O(n²), which is optimal because there are n(n−1) matches.

**Match simulation.**
```
attackPower  = (0.6·attack + 0.4·midfield) × homeAdvantage(1.05 for home team)
defencePower =  0.7·defence + 0.3·goalkeeping            (of the opponent)
λ (expected goals) = 1.2 × (attackPower / defencePower)^2.2   clamped to [0.15, 4.5]
goals ~ Poisson(λ)   (Knuth's algorithm on the seeded generator)
```
Each goal gets a minute in 1–90 and a scorer chosen with weight `positionWeight × rating` (FWD 5, MID 3, DEF 1, GK 0). Complexity O(players + goals) per match.

**League table.** One pass over played results to accumulate rows (O(m)), then `usort` with the spaceship operator on (points, GD, GF, name): O(n log n).

### 6.4 Class diagrams (main classes)

**Domain services and the Strategy pattern**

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

**Storage and the Repository pattern** (Stage 3 adds `Pdo*` classes next to the `Json*` ones)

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

### 6.5 Data model
Each JSON file in Stage 2 corresponds to a table in Stage 3 (3NF).

```mermaid
erDiagram
    users ||--o| teams : manages
    teams ||--o{ players : has
    teams ||--o{ fixtures : "home / away"
    fixtures ||--o| results : produces
    results ||--o{ goal_events : contains
    players ||--o{ goal_events : scores
    players ||--o{ transfers : "is moved in"
    teams ||--o{ transfers : "from / to"
```

| Table (file) | Columns |
|---|---|
| users | id, name, email (unique), password_hash, role, created_at |
| teams | id, name, short_name, city, budget, formation, manager_id (FK users, unique, nullable) |
| players | id, team_id (FK, nullable = free agent), name, position, age, rating, value, is_listed, asking_price |
| season | seed, generated_at, total_weeks |
| fixtures | id, week, home_team_id (FK), away_team_id (FK), played |
| results | fixture_id (PK/FK), home_goals, away_goals, seed, home_formation, away_formation, home_strength, away_strength, played_at |
| goal_events | id, fixture_id (FK), minute, team_id (FK), player_id (FK) — stored inside the result in Stage 2 |
| transfers | id, player_id (FK), from_team_id, to_team_id, fee, type, created_at |

Report query planned for Stage 3 (JOIN + GROUP BY), top scorers:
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

## 7. Acceptance criteria for the presentation

1. **Same seed ⇒ same result:** generate the season twice with seed 42 and play all weeks; the tables are identical (test `LeagueServiceTest::testSameSeedReproducesTheWholeSeason`).
2. **Every team plays every other team exactly twice**, once home and once away (`FixtureGeneratorTest`).
3. **Goal difference tie-break:** two teams on equal points are ordered by goal difference, then goals scored (`StandingsCalculatorTest`).
4. A purchase with too little budget is rejected and nothing changes (`TransferServiceTest`).
