# Requirement – Test Traceability

Run all tests with `composer test` (PHPUnit 11). Static analysis: `composer analyse` (PHPStan level 8).
Requirement IDs refer to [SRS.md](SRS.md).

| Requirement | Description | Test(s) | Type |
|---|---|---|---|
| FR-01 | Register, validation, unique e-mail | `AuthAndTeamServiceTest::testRegisterHashesThePasswordAndLoginWorks`, `testRegistrationValidatesEveryField`, `testEmailMustBeUniqueAndPasswordsMustMatch` | Integration |
| FR-02 | Login with hashed password | `AuthAndTeamServiceTest::testRegisterHashesThePasswordAndLoginWorks` | Integration |
| FR-03 | Roles and authorisation | `AuthAndTeamServiceTest::testCannotClaimAClubThatHasAManagerOrAsAdmin`; `TransferServiceTest::testCannotBuyOwnPlayer`, `testListingRequiresOwnPlayerAndPositivePrice` (only own players); controller checks verified manually (see below) | Integration + manual |
| FR-04 | ≥ 8 clubs × ≥ 14 players | `LeagueServiceTest::testPlayNextWeekPlaysOneWeekAtATime` (seeded 10 clubs → 5 matches/week) | Integration |
| FR-05 | Claim one free club | `AuthAndTeamServiceTest::testManagerCanClaimOnlyOneFreeClub`, `testCannotClaimAClubThatHasAManagerOrAsAdmin` | Integration |
| FR-07 | Formation and best XI | `LineupSelectorTest` (all 5 tests), `AuthAndTeamServiceTest::testFormationMustBeKnown` | Unit |
| **FR-08** | **Double round-robin** | `FixtureGeneratorTest::testEveryPairPlaysExactlyTwiceOnceAtEachGround` (6 data sets incl. odd), `testNoTeamPlaysTwiceInTheSameWeek`, `testEvenLeagueHasTwoTimesNMinusOneWeeksWithEveryTeamPlayingEachWeek`, `testOddLeagueGivesEachTeamOneByePerHalf`, `testSecondHalfMirrorsFirstHalfWithHomeAndAwaySwapped`, `testHomeGamesAreBalanced`, `testRejectsFewerThanTwoTeams`, `testRejectsDuplicateTeamIds` | Unit |
| FR-10 | Play week / no double play | `LeagueServiceTest::testPlayNextWeekPlaysOneWeekAtATime`, `testAPlayedFixtureIsNeverPlayedAgain`, `testCannotRegenerateAfterMatchesWerePlayed`, `testPlayingWithoutASeasonGivesAClearError` | Integration |
| **FR-11** | **Simulation from player strength** | `MatchSimulatorTest::testStrongerTeamWinsMostMatchesOverManySeeds`, `testEventsMatchTheScoreAndAreOrderedByMinute`, `testGoalkeepersNeverScore`, `testExpectedGoalsGrowWithAttackAndAreClamped`, `testPoissonSampleMeanIsCloseToLambda` | Unit |
| **FR-12** | **Seedable: same seed ⇒ same result** | `MatchSimulatorTest::testSameSeedGivesExactlyTheSameMatch`, `testDifferentSeedsProduceDifferentResults`; `FixtureGeneratorTest::testSameSeedGivesSameFixturesAndDifferentSeedGivesDifferentOrder`; `LeagueServiceTest::testSameSeedReproducesTheWholeSeason`, `testMatchSeedDependsOnSeasonAndFixture`; `SeededRandomTest` | Unit + integration |
| FR-14 | Reset season | `LeagueServiceTest::testResetRemovesFixturesAndResults` | Integration |
| **FR-15** | **Table columns, 3/1/0 points** | `StandingsCalculatorTest::testPointsAreThreeForAWinOneForADraw`, `testTotalsAreConsistent`, `testUnplayedFixturesAndMissingResultsAreIgnored` | Unit |
| **FR-16** | **Tie-breakers: points, GD, GF, name** | `StandingsCalculatorTest::testGoalDifferenceBreaksAPointsTie`, `testGoalsScoredBreakAPointsAndGoalDifferenceTie`, `testClubNameBreaksAFullTie` | Unit |
| FR-17 | Market search, filter, pagination | `JsonStoreTest::testMarketSearchFiltersByNamePositionAndPrice` | Integration |
| FR-18 | Buy with budget/squad rules | `TransferServiceTest::testBuyingMovesPlayerAndMoneyAndRecordsTheTransfer`, `testBuyingWithoutEnoughBudgetIsRejectedAndNothingChanges`, `testCannotBuyAnUnlistedPlayer`, `testCannotBuyOwnPlayer`, `testSquadCannotGrowAboveTheMaximum`, `testSellerMustKeepTheMinimumSquad`, `testFreeAgentsCostTheirMarketValueAndNobodyIsPaid` | Integration |
| FR-19 | List / delist | `TransferServiceTest::testListingRequiresOwnPlayerAndPositivePrice` | Integration |
| FR-20 | Quick sale 75 % | `TransferServiceTest::testQuickSaleGivesSeventyFivePercentAndCreatesAFreeAgent`, `testQuickSaleIsRefusedAtTheMinimumSquad` | Integration |
| FR-21 | Transfer history | `TransferServiceTest::testBuyingMovesPlayerAndMoneyAndRecordsTheTransfer`, `testBuyingWithoutEnoughBudgetIsRejectedAndNothingChanges` | Integration |
| NFR-04 | Transaction / rollback | `JsonStoreTest::testFailedTransactionIsRolledBack`, `testInsideATransactionReadsSeeTheBufferedWrites`; `TransferServiceTest::testBuyingWithoutEnoughBudgetIsRejectedAndNothingChanges` | Integration |
| NFR-03 | JSON storage | `JsonStoreTest::testWritesAreSavedAndReadBack`, `testCorruptedFileGivesAClearError` | Integration |
| NFR-06 | Deterministic randomness | `SeededRandomTest::testSameSeedGivesSameSequence`, `testValuesStayInRange` | Unit |
| NFR-08 | Static analysis | `vendor/bin/phpstan analyse` → 0 errors at level 8 | Tool |
| NFR-10 | Performance | `LeagueServiceTest::testSameSeedReproducesTheWholeSeason` plays 3 full seasons (270 matches); whole suite < 10 s | Integration |

**Core-problem tests (fixtures, simulation, table): 32** (minimum required: 10).
Total: 67 tests, ~10 000 assertions.

## Checked manually in the browser (FR-06, FR-09, FR-13, FR-22 – FR-25, NFR-05, NFR-09)

| Check | Expected |
|---|---|
| POST without `_csrf` field | 419 "Your form expired" page |
| Manager opens `/admin` | 403 page |
| Visitor posts to `/transfers/5/buy` | Redirect to `/login` |
| Club name / player name containing `<script>` | Shown as text (escaped) |
| Register with a short password | Error under the field, name and e-mail kept |
| Typing in the market name box | Table updates without reload (`/api/market`) |
| Table page open while admin plays a week | Table updates within 10 s (`/api/standings`) |
| Browser width 375 px | No horizontal page scroll; less important columns hidden |
