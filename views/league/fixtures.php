<?php
/**
 * @var \App\Model\Season|null $season
 * @var int $weeks
 * @var int $week
 * @var int|null $nextWeek
 * @var list<array{fixture: \App\Model\Fixture, result: \App\Model\MatchResult|null}> $rows
 * @var array<int, string> $teamNames
 */
?>
<h1>Fikstür</h1>
<?php if ($season === null): ?>
    <p class="alert alert-info">Henüz fikstür yok. Sezonu yönetici oluşturmalıdır.</p>
<?php else: ?>
    <nav class="week-nav" aria-label="Haftalar">
        <?php for ($w = 1; $w <= $weeks; $w++): ?>
            <a href="<?= e(url('/fixtures')) ?>?week=<?= e($w) ?>" class="<?= $w === $week ? 'active' : '' ?> <?= $w === $nextWeek ? 'next' : '' ?>"><?= e($w) ?></a>
        <?php endfor; ?>
    </nav>
    <section class="card">
        <h2><?= e($week) ?>. hafta <?= $week > $weeks / 2 ? '<span class="muted">(ikinci yarı)</span>' : '' ?></h2>
        <ul class="match-list">
            <?php foreach ($rows as ['fixture' => $fixture, 'result' => $result]): ?>
                <?php require __DIR__ . '/../partials/match_row.php'; ?>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>
