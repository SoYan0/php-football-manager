# Gereksinim – Test İzlenebilirlik Tablosu

Proje #3 – Futbol Menajerlik · Aşama 3 (MySQL)

Gereksinim numaraları [srs.md](srs.md) belgesindedir. Testlerin sonuçları ve senaryoları [test-raporu.md](test-raporu.md) belgesindedir.

- Tüm testler, JSON ve MySQL üzerinde: `composer test:all` (PHPUnit 11). Yalnızca MySQL: `composer test:mysql`. Yalnızca JSON: `composer test`.
- Statik analiz: `composer analyse` (PHPStan seviye 8).
- Aynı 111 test iki depolamada da çalışır, yani her "Integration" testi hem `Json*` hem `Pdo*` repository'leri sınar.

Tür sütunu: **Birim** = tek sınıf, veri saklamadan bağımsız; **Entegrasyon** = servis + repository + gerçek depolama (JSON dosyası veya MySQL test veritabanı); **Paralel** = aynı anda çalışan ayrı PHP süreçleri; **Elle** = tarayıcıda yapılan kontrol (aşağıdaki ikinci tablo).

| Gereksinim | Açıklama | Test(ler) | Tür |
|---|---|---|---|
| FR-01 | Kayıt, doğrulama, benzersiz e-posta | `AuthAndTeamServiceTest::testRegisterHashesThePasswordAndLoginWorks`, `testRegistrationValidatesEveryField`, `testEmailMustBeUniqueAndPasswordsMustMatch` | Entegrasyon |
| FR-02 | Özetlenmiş şifreyle giriş | `AuthAndTeamServiceTest::testRegisterHashesThePasswordAndLoginWorks` | Entegrasyon |
| FR-03 | Roller ve yetki | `AuthAndTeamServiceTest::testCannotClaimAClubThatHasAManagerOrAsAdmin`; `TransferServiceTest::testCannotBuyOwnPlayer`, `testListingRequiresOwnPlayerAndPositivePrice`; controller kontrolleri elle (aşağıda) | Entegrasyon + elle |
| FR-04 | ≥ 8 kulüp × ≥ 14 oyuncu | `LeagueServiceTest::testPlayNextWeekPlaysOneWeekAtATime` (örnek veri: 10 kulüp → haftada 5 maç) | Entegrasyon |
| FR-05 | Tek bir boş kulübü üstlenme | `AuthAndTeamServiceTest::testManagerCanClaimOnlyOneFreeClub`, `testCannotClaimAClubThatHasAManagerOrAsAdmin` | Entegrasyon |
| FR-06 | Kadro görüntüleme | Elle | Elle |
| FR-07 | Diziliş ve en iyi ilk 11 | `LineupSelectorTest` (5 test), `AuthAndTeamServiceTest::testFormationMustBeKnown` | Birim |
| **FR-08** | **Çift devreli lig** | `FixtureGeneratorTest::testEveryPairPlaysExactlyTwiceOnceAtEachGround` (tek sayılar dâhil 6 veri seti), `testNoTeamPlaysTwiceInTheSameWeek` (6 veri seti), `testEvenLeagueHasTwoTimesNMinusOneWeeksWithEveryTeamPlayingEachWeek`, `testOddLeagueGivesEachTeamOneByePerHalf`, `testSecondHalfMirrorsFirstHalfWithHomeAndAwaySwapped`, `testHomeGamesAreBalanced`, `testRejectsFewerThanTwoTeams`, `testRejectsDuplicateTeamIds` | Birim |
| FR-09 | Haftalara göre fikstür | Elle | Elle |
| FR-10 | Hafta oynatma, maç iki kez oynanmaz | `LeagueServiceTest::testPlayNextWeekPlaysOneWeekAtATime`, `testAPlayedFixtureIsNeverPlayedAgain`, `testCannotRegenerateAfterMatchesWerePlayed`, `testPlayingWithoutASeasonGivesAClearError`; **`ConcurrencyTest::testTwoPlayWeekClicksAtOncePlayTwoDifferentWeeks`** | Entegrasyon + paralel |
| **FR-11** | **Oyuncu gücüne göre simülasyon** | `MatchSimulatorTest::testStrongerTeamWinsMostMatchesOverManySeeds`, `testEventsMatchTheScoreAndAreOrderedByMinute`, `testGoalkeepersNeverScore`, `testExpectedGoalsGrowWithAttackAndAreClamped`, `testPoissonSampleMeanIsCloseToLambda` | Birim |
| **FR-12** | **Tohum: aynı tohum ⇒ aynı sonuç** | `MatchSimulatorTest::testSameSeedGivesExactlyTheSameMatch`, `testDifferentSeedsProduceDifferentResults`; `FixtureGeneratorTest::testSameSeedGivesSameFixturesAndDifferentSeedGivesDifferentOrder`; `LeagueServiceTest::testSameSeedReproducesTheWholeSeason`, `testMatchSeedDependsOnSeasonAndFixture`; `SeededRandomTest` | Birim + entegrasyon |
| FR-13 | Maç özeti sayfası | Elle | Elle |
| FR-14 | Sezonu sıfırlama | `LeagueServiceTest::testResetRemovesFixturesAndResults` | Entegrasyon |
| **FR-15** | **Tablo sütunları, 3/1/0 puan** | `StandingsCalculatorTest::testPointsAreThreeForAWinOneForADraw`, `testTotalsAreConsistent`, `testUnplayedFixturesAndMissingResultsAreIgnored` | Birim |
| **FR-16** | **Eşitlik bozma: puan, averaj, atılan gol, ad** | `StandingsCalculatorTest::testGoalDifferenceBreaksAPointsTie`, `testGoalsScoredBreakAPointsAndGoalDifferenceTie`, `testClubNameBreaksAFullTie` | Birim |
| FR-17 | Pazar arama, süzme, sayfalama | `JsonStoreTest::testMarketSearchFiltersByNamePositionAndPrice` (MySQL'de `PdoPlayerRepository` ile de çalışır) | Entegrasyon |
| FR-18 | Bütçe ve kadro kurallarıyla satın alma | `TransferServiceTest::testBuyingMovesPlayerAndMoneyAndRecordsTheTransfer`, `testBuyingWithoutEnoughBudgetIsRejectedAndNothingChanges`, `testCannotBuyAnUnlistedPlayer`, `testCannotBuyOwnPlayer`, `testSquadCannotGrowAboveTheMaximum`, `testSellerMustKeepTheMinimumSquad`, `testFreeAgentsCostTheirMarketValueAndNobodyIsPaid`; **`ConcurrencyTest::testTwoClubsBuyingTheSamePlayerAtOnceOnlyOneGetsHim`**, **`testOneClubBuyingTwoPlayersAtOnceCannotOverspend`** | Entegrasyon + paralel |
| FR-19 | Listeye koyma / çıkarma | `TransferServiceTest::testListingRequiresOwnPlayerAndPositivePrice` | Entegrasyon |
| FR-20 | %75'e hızlı satış | `TransferServiceTest::testQuickSaleGivesSeventyFivePercentAndCreatesAFreeAgent`, `testQuickSaleIsRefusedAtTheMinimumSquad` | Entegrasyon |
| FR-21 | Transfer geçmişi | `TransferServiceTest::testBuyingMovesPlayerAndMoneyAndRecordsTheTransfer`, `testBuyingWithoutEnoughBudgetIsRejectedAndNothingChanges`; `PlayerAdminServiceTest::testPlayerWithTransferHistoryIsKept` (oyuncuya göre geçmiş) | Entegrasyon |
| FR-22 | İstatistikler (gol krallığı, özet, en farklı galibiyet) | `ReportServiceTest::testReportsMatchARecountOfThePlayedMatches` (SQL JOIN/GROUP BY sonucu, sonuçların PHP'de yeniden sayımıyla karşılaştırılır), `testEmptyLeagueGivesZerosAndNoBiggestWin` | Entegrasyon |
| FR-23 | Tablo JSON uç noktası, otomatik yenileme | Elle | Elle |
| FR-24 | Pazar JSON uç noktası, yazarken arama | Elle | Elle |
| FR-25 | Form hataları, girilen değerler korunur | `AuthAndTeamServiceTest::testRegistrationValidatesEveryField`, `PlayerAdminServiceTest::testInvalidInputGivesAnErrorPerField`; değerlerin korunması elle | Entegrasyon + elle |
| FR-26 | Admin oyuncu yönetimi | `PlayerAdminServiceTest` (9 test): `testCreateAFreeAgentWithCalculatedValue`, `testInvalidInputGivesAnErrorPerField`, `testAgeAndRatingMustBeWholeNumbers`, `testCannotAddToAFullSquad`, `testUpdateChangesFieldsAndMovesTheClub`, `testCannotMoveAPlayerOutOfAMinimumSquad`, `testDeleteRemovesAPlayerWithoutHistory`, `testDeleteIsRefusedBelowTheMinimumSquad`, `testPlayerWithTransferHistoryIsKept`; yalnızca admin erişimi elle | Entegrasyon + elle |
| FR-27 | Son 5 maç formu | `StandingsCalculatorTest::testFormShowsTheLastFiveResultsInWeekOrder` | Birim |
| FR-28 | Kulüp istatistikleri | `ClubStatsServiceTest::testClubStatsFromThreeMatches`, `testClubWithoutMatchesHasEmptyStats` | Entegrasyon |
| FR-29 | Oyuncu sayfası (goller, transferler, 404) | `ClubStatsServiceTest::testClubStatsFromThreeMatches` (oyuncu golü), `PlayerAdminServiceTest::testPlayerWithTransferHistoryIsKept` (`findByPlayer`); sayfa ve 404 elle | Entegrasyon + elle |
| FR-30 | Pazar sıralaması (beyaz liste) | `MarketSortTest::testEverySortOrder` (4 sıralama, JSON ve MySQL aynı sırayı verir), `testSortFromTheRequestIsWhitelisted` | Entegrasyon |
| NFR-03 | Veri erişimi (Repository, PDO) | Tüm entegrasyon testleri `TEST_STORAGE=mysql` ile `Pdo*` repository'leri, `TEST_STORAGE=json` ile `Json*` repository'leri sınar; `JsonStoreTest::testWritesAreSavedAndReadBack`, `testCorruptedFileGivesAClearError` | Entegrasyon |
| NFR-04 | Transaction, geri alma, eşzamanlılık | `ConcurrencyTest` (3 test, gerçek paralel süreçler); `JsonStoreTest::testFailedTransactionIsRolledBack`, `testInsideATransactionReadsSeeTheBufferedWrites`; `TransferServiceTest::testBuyingWithoutEnoughBudgetIsRejectedAndNothingChanges` | Paralel + entegrasyon |
| NFR-05 | Güvenlik | `CsrfTest` (5 test), `AuthAndTeamServiceTest::testRegisterHashesThePasswordAndLoginWorks` (şifre özeti), `MarketSortTest::testSortFromTheRequestIsWhitelisted`; diğerleri elle ve [guvenlik.md](guvenlik.md) | Birim + elle |
| NFR-01 | Yönlendirme (front controller) | `RouterTest` (5 test: sabit yol, `{id}` parametresi, sayı olmayan id, 404, 405) | Birim |
| NFR-01 | Her klasörde çalışma (sabit yol yok) | `BaseUrlTest` (10 test); Apache alt klasöründe tüm bağlantılar elle ([test-raporu.md §6](test-raporu.md#6-çapraz-test)) | Birim + elle |
| NFR-01 | Anlaşılır veritabanı hataları | `DatabaseProblemTest` (5 test) | Birim |
| NFR-06 | Belirlenebilir rastgelelik | `SeededRandomTest::testSameSeedGivesSameSequence`, `testValuesStayInRange` | Birim |
| NFR-08 | Statik analiz | `composer analyse` → seviye 8'de 0 hata | Araç |
| NFR-09 | 375 px genişlik | Elle | Elle |
| NFR-10 | Performans | `LeagueServiceTest::testSameSeedReproducesTheWholeSeason` 3 tam sezon (270 maç) oynatır. Ölçüm: 10 kulüplük sezonu oluşturup 18 haftayı oynatmak JSON'da 0,05 sn, MySQL'de 0,09 sn (sınır 2 sn). Tüm paket her depolamada ~13–15 sn; bunun ~5,7 sn'si eşzamanlılık testlerindeki bilinçli beklemelerdir | Entegrasyon |

**Çekirdek problem testleri (fikstür, simülasyon, tablo): 33** (en az 10 isteniyor).
Toplam: **111 test**, her depolamada ~10 220 doğrulama (assertion).

## Tarayıcıda elle yapılan kontroller

Sonuçlar [test-raporu.md](test-raporu.md) §3'tedir.

| Gereksinim | Kontrol | Beklenen |
|---|---|---|
| NFR-05 | `_csrf` alanı olmadan POST | 419 "Formun süresi doldu" sayfası |
| FR-03 | Menajer `/admin` veya `/admin/players` açar | 403 sayfası |
| FR-03 | Ziyaretçi `/transfers/5/buy` adresine POST gönderir | `/login` sayfasına yönlendirme |
| NFR-05 | Adında `<script>` olan oyuncu (admin formundan) | Metin olarak görünür, çalışmaz |
| FR-25 | Kısa şifreyle kayıt / yaşı 55 olan oyuncu | Alanın altında hata, diğer değerler korunur |
| FR-24, FR-30 | Pazarda ada yazmak, sıralamayı değiştirmek | Tablo sayfa yenilenmeden güncellenir (`/api/market`) |
| FR-23, FR-27 | Admin hafta oynatırken tablo sayfası açık | Tablo ve Form sütunu 10 sn içinde güncellenir (`/api/standings`) |
| FR-29 | `/players/99999` | 404 "Oyuncu bulunamadı" |
| NFR-09 | 375 px genişlik | Sayfada yatay kaydırma yok; önemsiz sütunlar gizli |
