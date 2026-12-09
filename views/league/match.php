<?php
/**
 * @var \App\Model\Fixture $fixture
 * @var \App\Model\MatchResult|null $result
 * @var \App\Model\Team $home
 * @var \App\Model\Team $away
 * @var array<int, string> $positions
 */
?>
<p><a href="/fixtures?week=<?= e($fixture->week) ?>">← Week <?= e($fixture->week) ?></a></p>
<section class="card scoreboard">
    <div class="sb-team"><a href="/teams/<?= e($home->id) ?>"><?= e($home->name) ?></a></div>
    <div class="sb-score"><?= $result === null ? 'vs' : e($result->homeGoals . ' – ' . $result->awayGoals) ?></div>
    <div class="sb-team"><a href="/teams/<?= e($away->id) ?>"><?= e($away->name) ?></a></div>
</section>

<?php if ($result === null): ?>
    <p class="alert alert-info">This match has not been played yet.</p>
<?php else: ?>
    <div class="grid-2">
        <section class="card">
            <h2>Goals</h2>
            <?php if ($result->events === []): ?>
                <p class="muted">No goals – a 0–0 draw.</p>
            <?php else: ?>
                <ul class="events">
                    <?php foreach ($result->events as $event): ?>
                        <li class="<?= $event->teamId === $home->id ? 'ev-home' : 'ev-away' ?>">
                            <span class="minute"><?= e($event->minute) ?>'</span>
                            ⚽ <?= e($event->playerName) ?>
                            <span class="muted">(<?= e($positions[$event->playerId] ?? '') ?>,
                                <?= e($event->teamId === $home->id ? $home->shortName : $away->shortName) ?>)</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
        <section class="card">
            <h2>Team strength</h2>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th class="left"></th><th><?= e($home->shortName) ?></th><th><?= e($away->shortName) ?></th></tr></thead>
                    <tbody>
                    <tr><td class="left">Formation</td><td><?= e($result->homeFormation) ?></td><td><?= e($result->awayFormation) ?></td></tr>
                    <?php foreach (['goalkeeping' => 'Goalkeeping', 'defence' => 'Defence', 'midfield' => 'Midfield', 'attack' => 'Attack'] as $key => $label): ?>
                        <tr>
                            <td class="left"><?= e($label) ?></td>
                            <td><?= e(number_format($result->homeStrength->toArray()[$key], 1)) ?></td>
                            <td><?= e(number_format($result->awayStrength->toArray()[$key], 1)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="muted small">Match seed: <?= e($result->seed) ?> · simulating again with the same seed and line-ups gives the same result.</p>
        </section>
    </div>
<?php endif; ?>
