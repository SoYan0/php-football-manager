<?php
/**
 * @var list<array{team: \App\Model\Team, size: int, average: float|int}> $teams
 * @var \App\Model\User|null $currentUser
 * @var \App\Model\Team|null $currentTeam
 * @var string $csrfToken
 */
$canClaim = $currentUser !== null && !$currentUser->isAdmin() && $currentTeam === null;
?>
<h1>Clubs</h1>
<?php if ($canClaim): ?>
    <p class="alert alert-info">Choose a club without a manager and click <strong>Manage this club</strong>.</p>
<?php endif; ?>
<div class="cards">
    <?php foreach ($teams as ['team' => $team, 'size' => $size, 'average' => $average]): ?>
        <article class="card club-card">
            <h2><a href="/teams/<?= e($team->id) ?>"><?= e($team->name) ?></a></h2>
            <p class="muted"><?= e($team->city) ?> · <?= e($team->shortName) ?></p>
            <dl class="facts">
                <div><dt>Squad</dt><dd><?= e($size) ?></dd></div>
                <div><dt>Avg rating</dt><dd><?= e($average) ?></dd></div>
                <div><dt>Budget</dt><dd><?= e(money($team->budget)) ?></dd></div>
                <div><dt>Formation</dt><dd><?= e($team->formation) ?></dd></div>
            </dl>
            <?php if ($team->managerId !== null): ?>
                <p class="badge"><?= $currentTeam !== null && $currentTeam->id === $team->id ? 'Your club' : 'Has a manager' ?></p>
            <?php elseif ($canClaim): ?>
                <form method="post" action="/teams/<?= e($team->id) ?>/claim">
                    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                    <button class="btn btn-small" type="submit">Manage this club</button>
                </form>
            <?php else: ?>
                <p class="badge badge-free">No manager (computer-run)</p>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</div>
