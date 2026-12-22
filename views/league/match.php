<?php
/**
 * @var \App\Model\Fixture $fixture
 * @var \App\Model\MatchResult|null $result
 * @var \App\Model\Team $home
 * @var \App\Model\Team $away
 * @var array<int, string> $positions
 */
?>
<p><a href="<?= e(url('/fixtures')) ?>?week=<?= e($fixture->week) ?>">← <?= e($fixture->week) ?>. hafta</a></p>
<section class="card scoreboard">
    <div class="sb-team"><a href="<?= e(url('/teams/' . $home->id)) ?>"><?= e($home->name) ?></a></div>
    <div class="sb-score"><?= $result === null ? '–' : e($result->homeGoals . ' – ' . $result->awayGoals) ?></div>
    <div class="sb-team"><a href="<?= e(url('/teams/' . $away->id)) ?>"><?= e($away->name) ?></a></div>
</section>

<?php if ($result === null): ?>
    <p class="alert alert-info">Bu maç henüz oynanmadı.</p>
<?php else: ?>
    <div class="grid-2">
        <section class="card">
            <h2>Goller</h2>
            <?php if ($result->events === []): ?>
                <p class="muted">Gol yok: 0–0 berabere.</p>
            <?php else: ?>
                <ul class="events">
                    <?php foreach ($result->events as $event): ?>
                        <li class="<?= $event->teamId === $home->id ? 'ev-home' : 'ev-away' ?>">
                            <span class="minute"><?= e($event->minute) ?>'</span>
                            ⚽ <a href="<?= e(url('/players/' . $event->playerId)) ?>"><?= e($event->playerName) ?></a>
                            <span class="muted">(<?= e($positions[$event->playerId] ?? '') ?>,
                                <?= e($event->teamId === $home->id ? $home->shortName : $away->shortName) ?>)</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
        <section class="card">
            <h2>Takım gücü</h2>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th class="left"></th><th><?= e($home->shortName) ?></th><th><?= e($away->shortName) ?></th></tr></thead>
                    <tbody>
                    <tr><td class="left">Diziliş</td><td><?= e($result->homeFormation) ?></td><td><?= e($result->awayFormation) ?></td></tr>
                    <?php foreach (['goalkeeping' => 'Kaleci', 'defence' => 'Defans', 'midfield' => 'Orta saha', 'attack' => 'Hücum'] as $key => $label): ?>
                        <tr>
                            <td class="left"><?= e($label) ?></td>
                            <td><?= e(number_format($result->homeStrength->toArray()[$key], 1)) ?></td>
                            <td><?= e(number_format($result->awayStrength->toArray()[$key], 1)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="muted small">Maç tohumu: <?= e($result->seed) ?> · aynı tohum ve aynı kadrolarla yeniden simüle edildiğinde aynı sonuç çıkar.</p>
        </section>
    </div>
<?php endif; ?>
