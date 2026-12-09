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
<h1>Fixtures</h1>
<?php if ($season === null): ?>
    <p class="alert alert-info">No fixtures yet. The administrator has to generate the season.</p>
<?php else: ?>
    <nav class="week-nav" aria-label="Weeks">
        <?php for ($w = 1; $w <= $weeks; $w++): ?>
            <a href="/fixtures?week=<?= e($w) ?>" class="<?= $w === $week ? 'active' : '' ?> <?= $w === $nextWeek ? 'next' : '' ?>"><?= e($w) ?></a>
        <?php endfor; ?>
    </nav>
    <section class="card">
        <h2>Week <?= e($week) ?> <?= $week > $weeks / 2 ? '<span class="muted">(second half)</span>' : '' ?></h2>
        <ul class="match-list">
            <?php foreach ($rows as ['fixture' => $fixture, 'result' => $result]): ?>
                <?php require __DIR__ . '/../partials/match_row.php'; ?>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>
