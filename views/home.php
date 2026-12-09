<?php
/**
 * @var \App\Model\Season|null $season
 * @var int $currentWeek
 * @var int|null $nextWeek
 * @var list<\App\Model\StandingRow> $table
 * @var list<array{fixture: \App\Model\Fixture, result: \App\Model\MatchResult|null}> $latest
 * @var \App\Model\Team|null $myTeam
 * @var \App\Model\Fixture|null $myNext
 * @var array<int, string> $teamNames
 * @var \App\Model\User|null $currentUser
 */
?>
<section class="hero">
    <h1>Football Manager</h1>
    <p>Run a club, set your formation, trade players and follow a full home-and-away league.</p>
    <?php if ($season === null): ?>
        <p class="muted">The season has not started yet. The administrator generates the fixtures.</p>
    <?php elseif ($nextWeek === null): ?>
        <p><strong>The season is finished</strong> after <?= e($season->totalWeeks) ?> weeks.</p>
    <?php else: ?>
        <p>Week <strong><?= e($currentWeek) ?></strong> of <?= e($season->totalWeeks) ?> played · next up: week <?= e($nextWeek) ?>.</p>
    <?php endif; ?>
    <?php if ($currentUser === null): ?>
        <p><a class="btn" href="/register">Become a manager</a> <a class="btn btn-ghost" href="/login">Log in</a></p>
    <?php elseif ($myTeam === null && !$currentUser->isAdmin()): ?>
        <p><a class="btn" href="/teams">Pick a club to manage</a></p>
    <?php endif; ?>
</section>

<div class="grid-2">
    <section class="card">
        <h2>Top of the table</h2>
        <?php $live = false; $highlightTeamId = $myTeam?->id; require __DIR__ . '/partials/standings_table.php'; ?>
        <p><a href="/standings">Full table →</a></p>
    </section>

    <section class="card">
        <?php if ($myTeam !== null): ?>
            <h2><?= e($myTeam->name) ?></h2>
            <p>Budget: <strong><?= e(money($myTeam->budget)) ?></strong> · Formation: <strong><?= e($myTeam->formation) ?></strong></p>
            <?php if ($myNext !== null): ?>
                <p>Next match (week <?= e($myNext->week) ?>):
                    <strong><?= e($teamNames[$myNext->homeTeamId] ?? '?') ?></strong> vs
                    <strong><?= e($teamNames[$myNext->awayTeamId] ?? '?') ?></strong></p>
            <?php endif; ?>
            <p><a class="btn btn-small" href="/teams/<?= e($myTeam->id) ?>">Manage squad</a>
               <a class="btn btn-small btn-ghost" href="/transfers">Transfer market</a></p>
            <hr>
        <?php endif; ?>

        <h2>Latest results<?= $currentWeek > 0 ? ' · week ' . e($currentWeek) : '' ?></h2>
        <?php if ($latest === []): ?>
            <p class="muted">No matches played yet.</p>
        <?php else: ?>
            <ul class="match-list">
                <?php foreach ($latest as ['fixture' => $fixture, 'result' => $result]): ?>
                    <?php require __DIR__ . '/partials/match_row.php'; ?>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
