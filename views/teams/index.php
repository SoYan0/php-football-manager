<?php
/**
 * @var list<array{team: \App\Model\Team, size: int, average: float|int}> $teams
 * @var \App\Model\User|null $currentUser
 * @var \App\Model\Team|null $currentTeam
 * @var string $csrfToken
 */
$canClaim = $currentUser !== null && !$currentUser->isAdmin() && $currentTeam === null;
?>
<h1>Kulüpler</h1>
<?php if ($canClaim): ?>
    <p class="alert alert-info">Menajeri olmayan bir kulüp seçip <strong>Bu kulübü yönet</strong> düğmesine tıklayın.</p>
<?php endif; ?>
<div class="cards">
    <?php foreach ($teams as ['team' => $team, 'size' => $size, 'average' => $average]): ?>
        <article class="card club-card">
            <h2><a href="<?= e(url('/teams/' . $team->id)) ?>"><?= e($team->name) ?></a></h2>
            <p class="muted"><?= e($team->city) ?> · <?= e($team->shortName) ?></p>
            <dl class="facts">
                <div><dt>Kadro</dt><dd><?= e($size) ?></dd></div>
                <div><dt>Ort. güç</dt><dd><?= e($average) ?></dd></div>
                <div><dt>Bütçe</dt><dd><?= e(money($team->budget)) ?></dd></div>
                <div><dt>Diziliş</dt><dd><?= e($team->formation) ?></dd></div>
            </dl>
            <?php if ($team->managerId !== null): ?>
                <p class="badge"><?= $currentTeam !== null && $currentTeam->id === $team->id ? 'Sizin kulübünüz' : 'Menajeri var' ?></p>
            <?php elseif ($canClaim): ?>
                <form method="post" action="<?= e(url('/teams/' . $team->id)) ?>/claim">
                    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                    <button class="btn btn-small" type="submit">Bu kulübü yönet</button>
                </form>
            <?php else: ?>
                <p class="badge badge-free">Menajeri yok (bilgisayar yönetiyor)</p>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</div>
