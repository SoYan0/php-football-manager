<?php
/**
 * @var list<array{player_id: int, name: string, team: string, goals: int}> $scorers
 * @var array{matches: int, goals: int, average: float, home_wins: int, draws: int, away_wins: int, home_pct: float, draw_pct: float, away_pct: float} $summary
 * @var array{fixture_id: int, week: int, home: string, away: string, home_goals: int, away_goals: int}|null $biggestWin
 */
?>
<h1>Statistics</h1>
<?php if ($summary['matches'] === 0): ?>
    <p class="alert alert-info">Statistics appear after the first week is played.</p>
<?php else: ?>
    <div class="stats">
        <div class="stat"><span><?= e($summary['matches']) ?></span>matches</div>
        <div class="stat"><span><?= e($summary['goals']) ?></span>goals</div>
        <div class="stat"><span><?= e($summary['average']) ?></span>goals / match</div>
    </div>
    <div class="grid-2">
        <section class="card">
            <h2>Top scorers</h2>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>#</th><th class="left">Player</th><th class="left hide-sm">Club</th><th>Goals</th></tr></thead>
                    <tbody>
                    <?php foreach ($scorers as $i => $s): ?>
                        <tr><td><?= e($i + 1) ?></td><td class="left"><?= e($s['name']) ?></td><td class="left hide-sm"><?= e($s['team']) ?></td><td><strong><?= e($s['goals']) ?></strong></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <section class="card">
            <h2>Results</h2>
            <?php foreach (['Home wins' => [$summary['home_wins'], $summary['home_pct']], 'Draws' => [$summary['draws'], $summary['draw_pct']], 'Away wins' => [$summary['away_wins'], $summary['away_pct']]] as $label => [$count, $pct]): ?>
                <div class="bar-row">
                    <span><?= e($label) ?></span>
                    <span class="bar"><span style="width: <?= e($pct) ?>%"></span></span>
                    <strong><?= e($count) ?> (<?= e($pct) ?>%)</strong>
                </div>
            <?php endforeach; ?>
            <?php if ($biggestWin !== null): ?>
                <h3>Biggest win</h3>
                <p><a href="/matches/<?= e($biggestWin['fixture_id']) ?>">
                    <?= e($biggestWin['home']) ?> <?= e($biggestWin['home_goals']) ?> – <?= e($biggestWin['away_goals']) ?> <?= e($biggestWin['away']) ?>
                </a> <span class="muted">(week <?= e($biggestWin['week']) ?>)</span></p>
            <?php endif; ?>
        </section>
    </div>
<?php endif; ?>
