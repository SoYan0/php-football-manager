<?php
/**
 * @var \App\Model\Player $player
 * @var \App\Model\Team|null $club
 * @var int $goals
 * @var list<\App\Model\Transfer> $transfers
 * @var array<int, string> $teamNames
 */
$clubName = static fn (?int $id): string => $id === null ? 'Serbest oyuncular' : ($teamNames[$id] ?? '?');
?>
<h1><?= e($player->name) ?></h1>
<p class="muted">
    <span class="pos pos-<?= e($player->position->value) ?>"><?= e($player->position->value) ?></span>
    <?= e($player->position->label()) ?> ·
    <?php if ($club === null): ?>Serbest oyuncu<?php else: ?><a href="<?= e(url('/teams/' . $club->id)) ?>"><?= e($club->name) ?></a><?php endif; ?>
</p>

<div class="stats">
    <div class="stat"><span><?= e($player->rating) ?></span>güç</div>
    <div class="stat"><span><?= e($player->age) ?></span>yaş</div>
    <div class="stat"><span><?= e($goals) ?></span>gol (bu sezon)</div>
    <div class="stat"><span><?= e(money($player->value)) ?></span>piyasa değeri</div>
</div>
<?php if ($player->isAvailable()): ?>
    <p class="alert alert-info">Bu oyuncu satın alınabilir: <?= e(money($player->price())) ?>. <a href="<?= e(url('/transfers')) ?>?name=<?= e(rawurlencode($player->name)) ?>">Transfer pazarında gör →</a></p>
<?php endif; ?>

<section class="card">
    <h2>Transfer geçmişi</h2>
    <?php if ($transfers === []): ?>
        <p class="muted">Bu oyuncunun transferi yok.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th class="left">Tarih</th><th class="left">Nereden</th><th class="left">Nereye</th><th>Ücret</th><th class="hide-sm">Tür</th></tr></thead>
                <tbody>
                <?php foreach ($transfers as $t): ?>
                    <tr>
                        <td class="left"><?= e(substr($t->createdAt, 0, 10)) ?></td>
                        <td class="left"><?= e($clubName($t->fromTeamId)) ?></td>
                        <td class="left"><?= e($clubName($t->toTeamId)) ?></td>
                        <td><?= e(money($t->fee)) ?></td>
                        <td class="hide-sm"><?= e($t->type->label()) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
