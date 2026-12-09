# Football Manager (PHP term project #3)

A browser-based football manager game in plain PHP 8.2+ (no framework).
Managers run a club, choose a formation and trade players; the administrator generates
a double round-robin season and simulates it week by week with a **seeded** match engine.

**Stage 2:** data is stored in JSON files (`data/`). Stage 3 will add MySQL by
replacing only the repository classes (`src/Repository/Json` → `src/Repository/Pdo`) and the
wiring in `src/bootstrap.php`.

Documents: [SRS (PDF)](docs/SRS.pdf) · [SRS – Türkçe (PDF)](docs/SRS.tr.pdf) · [SRS source](docs/SRS.md) · [Traceability table](docs/traceability.md) · [AI log](docs/ai-gunlugu.md) · [Team contributions](docs/katki.md)

## Team

| Name | Student number |
|---|---|
| Abdulaziz Wakah | 2207231586 |
| Abdirisak Abdulle | 2207231516 |

## Requirements

- PHP 8.2 or newer with `json`, `mbstring`, `session`
- Composer 2

## Setup

```bash
composer install
composer seed          # creates data/*.json: 10 clubs, 184 players, 2 users
composer serve         # http://localhost:8000
```

With WAMP/XAMPP/Laragon, point the virtual host's document root to the `public/` folder
(only `public/` may be reachable from the browser) and make `data/` writable.

### Demo accounts (local test data created by the seed script)

| Role | E-mail | Password |
|---|---|---|
| Admin | admin@example.test | admin12345 |
| Manager (Anatolian Eagles) | manager@example.test | manager12345 |

Or register a new manager and claim any club without a manager.

## Quick demo

1. Log in as **admin** → *Season control* → generate the season with seed `42` → *Play week 1*.
2. Log in as **manager** → *My club*: change the formation, list or quick-sell a player.
3. *Market*: type a name (the results update live through AJAX), filter by position and price, buy a player.
4. Admin → *Play all remaining*; see *Table*, *Fixtures*, a match page and *Stats*.
5. Reset and generate with seed `42` again, then play all: the final table is identical.

## Quality

```bash
composer test          # PHPUnit: 67 tests
composer analyse       # PHPStan level 8
```

## Structure

```
public/            index.php (front controller, routes), css/, js/
src/Core/          Router, Request, Response, Session, Csrf, View, Container
src/Controller/    HTTP layer only
src/Service/       Business rules: FixtureGenerator, MatchSimulator, StandingsCalculator,
                   LeagueService, TransferService, AuthService, TeamService, ReportService
src/Service/Formation/  Strategy pattern: 4-4-2, 4-3-3, 4-5-1, 5-3-2
src/Repository/    Interfaces + Json/ implementations, JsonStore (file lock + transaction)
src/Model/         Entities and value objects
views/             Templates (display only, every value escaped with e())
data/              JSON data (git-ignored, created by the seed script)
tests/             Unit/ and Integration/ PHPUnit tests
docs/              SRS, traceability table, AI log
```

## SRS as PDF

`docs/SRS.pdf` and the Turkish `docs/SRS.tr.pdf` are generated from `docs/SRS.md` and `docs/SRS.tr.md`. After editing the Markdown, rebuild it
(needs Node.js and Google Chrome):

```bash
sh tools/srs-pdf/build.sh
```

## Security

Password hashing (`password_hash`), output escaping (`htmlspecialchars` through `e()`),
CSRF token on every POST, `session_regenerate_id` at login, HttpOnly/SameSite cookie,
role and ownership checks on every action, PRG (redirect after POST).
