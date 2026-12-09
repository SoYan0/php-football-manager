<?php
/**
 * @var \App\Model\Team $team
 * @var list<\App\Model\Player> $squad
 * @var \App\Model\Lineup|null $lineup
 * @var bool $isOwner
 * @var array<string, \App\Service\Formation\FormationStrategyInterface> $formations
 * @var int $minSquad
 * @var int $quickSalePercent
 * @var string $csrfToken
 */
$starters = $lineup === null ? [] : array_flip($lineup->playerIds());
$canSell = count($squad) > $minSquad;
?>
<h1><?= e($team->name) ?></h1>
<p class="muted"><?= e($team->city) ?> · Budget <strong><?= e(money($team->budget)) ?></strong> · <?= e(count($squad)) ?> players</p>

<div class="grid-2">
    <section class="card">
        <h2>Formation: <?= e($team->formation) ?></h2>
        <?php if ($isOwner): ?>
            <form method="post" action="/my-team/formation" class="formation-form">
                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                <?php foreach ($formations as $key => $formation): ?>
                    <label class="radio">
                        <input type="radio" name="formation" value="<?= e($key) ?>" <?= $key === $team->formation ? 'checked' : '' ?>>
                        <strong><?= e($key) ?></strong> <span class="muted"><?= e($formation->description()) ?></span>
                    </label>
                <?php endforeach; ?>
                <button type="submit" class="btn btn-small">Save formation</button>
            </form>
        <?php elseif (isset($formations[$team->formation])): ?>
            <p class="muted"><?= e($formations[$team->formation]->description()) ?></p>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>Starting XI strength</h2>
        <?php if ($lineup === null): ?>
            <p class="alert alert-error">Not enough players to field a team.</p>
        <?php else: ?>
            <?php foreach (['Goalkeeping' => $lineup->strength->goalkeeping, 'Defence' => $lineup->strength->defence, 'Midfield' => $lineup->strength->midfield, 'Attack' => $lineup->strength->attack] as $label => $value): ?>
                <div class="bar-row">
                    <span><?= e($label) ?></span>
                    <span class="bar"><span style="width: <?= e(min(100, (int) round($value))) ?>%"></span></span>
                    <strong><?= e(number_format($value, 1)) ?></strong>
                </div>
            <?php endforeach; ?>
            <?php if ($lineup->outOfPosition !== []): ?>
                <p class="muted">⚠ <?= e(count($lineup->outOfPosition)) ?> player(s) out of position (−15%).</p>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>

<section class="card">
    <h2>Squad</h2>
    <?php if ($isOwner && !$canSell): ?>
        <p class="muted">You have the minimum of <?= e($minSquad) ?> players, so you cannot sell anyone right now.</p>
    <?php endif; ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>Pos</th><th class="left">Name</th><th class="hide-sm">Age</th><th>Rating</th><th class="hide-sm">Value</th><th class="hide-sm">Status</th>
                <?php if ($isOwner): ?><th class="left">Transfer</th><?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($squad as $player): ?>
                <tr>
                    <td><span class="pos pos-<?= e($player->position->value) ?>"><?= e($player->position->value) ?></span></td>
                    <?php ob_start(); ?>
                        <?php if (isset($starters[$player->id])): ?><span class="badge">XI</span><?php endif; ?>
                        <?php if ($player->isListed): ?><span class="badge badge-warn">Listed <?= e(money($player->askingPrice ?? 0)) ?></span><?php endif; ?>
                    <?php $badges = (string) ob_get_clean(); ?>
                    <td class="left"><?= e($player->name) ?><div class="show-sm"><?= $badges /* escaped above */ ?></div></td>
                    <td class="hide-sm"><?= e($player->age) ?></td>
                    <td><?= e($player->rating) ?></td>
                    <td class="hide-sm"><?= e(money($player->value)) ?></td>
                    <td class="hide-sm"><?= $badges ?></td>
                    <?php if ($isOwner): ?>
                        <td class="left actions">
                            <?php if ($player->isListed): ?>
                                <form method="post" action="/transfers/<?= e($player->id) ?>/delist" class="inline">
                                    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                                    <button class="btn btn-small btn-ghost" type="submit">Remove from list</button>
                                </form>
                            <?php else: ?>
                                <form method="post" action="/transfers/<?= e($player->id) ?>/list" class="inline list-form">
                                    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                                    <label class="sr-only" for="price-<?= e($player->id) ?>">Asking price for <?= e($player->name) ?></label>
                                    <input id="price-<?= e($player->id) ?>" name="asking_price" type="number" min="1" step="10000"
                                           value="<?= e($player->value) ?>" required>
                                    <button class="btn btn-small btn-ghost" type="submit">List</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($canSell): ?>
                                <form method="post" action="/transfers/<?= e($player->id) ?>/quick-sell" class="inline"
                                      data-confirm="Sell <?= e($player->name) ?> now for <?= e(money(\App\Service\TransferService::quickSalePrice($player))) ?> (<?= e($quickSalePercent) ?>% of value)?">
                                    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                                    <button class="btn btn-small btn-danger" type="submit">Quick sell</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
