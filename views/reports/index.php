<?php
/**
 * @var list<array{player_id: int, name: string, team: string, goals: int}> $scorers
 * @var array{matches: int, goals: int, average: float, home_wins: int, draws: int, away_wins: int, home_pct: float, draw_pct: float, away_pct: float} $summary
 * @var array{fixture_id: int, week: int, home: string, away: string, home_goals: int, away_goals: int}|null $biggestWin
 */
?>
<h1>İstatistikler</h1>
<?php if ($summary['matches'] === 0): ?>
    <p class="alert alert-info">İstatistikler ilk hafta oynandıktan sonra görünür.</p>
<?php else: ?>
    <div class="stats">
        <div class="stat"><span><?= e($summary['matches']) ?></span>maç</div>
        <div class="stat"><span><?= e($summary['goals']) ?></span>gol</div>
        <div class="stat"><span><?= e($summary['average']) ?></span>gol / maç</div>
    </div>
    <div class="grid-2">
        <section class="card">
            <h2>Gol krallığı</h2>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>#</th><th class="left">Oyuncu</th><th class="left hide-sm">Kulüp</th><th>Gol</th></tr></thead>
                    <tbody>
                    <?php foreach ($scorers as $i => $s): ?>
                        <tr><td><?= e($i + 1) ?></td><td class="left"><a href="<?= e(url('/players/' . $s['player_id'])) ?>"><?= e($s['name']) ?></a></td><td class="left hide-sm"><?= e($s['team']) ?></td><td><strong><?= e($s['goals']) ?></strong></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <section class="card">
            <h2>Sonuçlar</h2>
            <?php foreach (['Ev sahibi galibiyeti' => [$summary['home_wins'], $summary['home_pct']], 'Beraberlik' => [$summary['draws'], $summary['draw_pct']], 'Deplasman galibiyeti' => [$summary['away_wins'], $summary['away_pct']]] as $label => [$count, $pct]): ?>
                <div class="bar-row">
                    <span><?= e($label) ?></span>
                    <span class="bar"><span style="width: <?= e($pct) ?>%"></span></span>
                    <strong><?= e($count) ?> (%<?= e($pct) ?>)</strong>
                </div>
            <?php endforeach; ?>
            <?php if ($biggestWin !== null): ?>
                <h3>En farklı galibiyet</h3>
                <p><a href="<?= e(url('/matches/' . $biggestWin['fixture_id'])) ?>">
                    <?= e($biggestWin['home']) ?> <?= e($biggestWin['home_goals']) ?> – <?= e($biggestWin['away_goals']) ?> <?= e($biggestWin['away']) ?>
                </a> <span class="muted">(<?= e($biggestWin['week']) ?>. hafta)</span></p>
            <?php endif; ?>
        </section>
    </div>
<?php endif; ?>
