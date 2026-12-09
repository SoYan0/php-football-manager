<?php
/**
 * @var list<\App\Model\StandingRow> $table
 * @var int $currentWeek
 * @var \App\Model\Season|null $season
 * @var \App\Model\Team|null $currentTeam
 */
?>
<h1>League table</h1>
<p class="muted">
    <?php if ($season === null): ?>
        The season has not started.
    <?php else: ?>
        After week <span id="standings-week"><?= e($currentWeek) ?></span> of <?= e($season->totalWeeks) ?>.
        Updates automatically.
    <?php endif; ?>
</p>
<?php $live = true; $highlightTeamId = $currentTeam?->id; require __DIR__ . '/../partials/standings_table.php'; ?>
<p class="muted small">Order: points, then goal difference (GD), then goals for (GF), then club name.</p>
