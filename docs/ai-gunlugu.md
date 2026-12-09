# Yapay Zekâ Günlüğü (AI log)

Each entry: date, goal, prompt (summary), result, what I changed or rejected and why.
**Add your own entries as you continue.** In the presentation you must be able to explain every line, so read the code the AI produced and note what you checked.

---

## 2026-12-09 – SRS and Stage 2 implementation

- **Goal:** Write the SRS and implement Stage 2 (JSON storage, no database) of project #3, Football Manager.
- **Tool:** Claude Code (Claude Opus 5.5).
- **Prompt (summary):** "Make the SRS document and implement the project, only the second phase, so don't connect the database." Context given: the course guide, the standards document and the project card (#3).
- **Result:**
  - `docs/SRS.md`: requirements FR-01…FR-25 and NFR-01…NFR-11, use cases, design patterns, algorithms, class and ER diagrams.
  - Layered app without a framework: router → controllers → services → repository interfaces → JSON repositories; views with output escaping.
  - Core algorithms: circle-method double round-robin, seeded Poisson match simulation, league table with tie-breakers.
  - 67 PHPUnit tests; PHPStan level 8 with no errors.
- **Decisions and corrections to check / explain:**
  1. The project card mentions `mt_srand`. The AI used `Random\Randomizer` with the `Mt19937` engine instead: same algorithm (Mersenne Twister), but each match has its own generator object. With `mt_srand` the random state is global, so any other `mt_rand()` call would change the match results and break "same seed ⇒ same result".
  2. The first version of the simulator gave 3.4 goals per match on average (unrealistic). The base goal rate was lowered from 1.35 to 1.2 → about 2.9 goals per match.
  3. PHPStan found five problems in the first version (e.g. an unnecessary `?->`, a timing-attack dummy `password_verify` call whose result was ignored). All were fixed in the code, none were suppressed.
  4. A test helper named `result()` crashed PHPUnit because `TestCase::result()` is final; it was renamed. A test also wrote a file before the data folder existed; fixed.
  5. Stage 2 has no database transaction, so `JsonStore` implements one: an exclusive `flock()` plus buffered writes that are discarded if an exception happens (tested in `JsonStoreTest::testFailedTransactionIsRolledBack`).
- **To do (me):** read every class, especially `FixtureGenerator`, `MatchSimulator`, `StandingsCalculator`, `TransferService`, `JsonStore`; be able to explain the circle method and the Poisson formula.
