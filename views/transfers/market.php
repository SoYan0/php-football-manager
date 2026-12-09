<?php
/**
 * @var \App\Model\MarketPage $page
 * @var \App\Model\MarketSearch $search
 * @var list<string> $searchErrors
 * @var array<int, string> $teamNames
 * @var \App\Model\Team|null $myTeam
 * @var int $mySquadSize
 * @var int $maxSquad
 * @var string $csrfToken
 */
$query = static fn (int $p): string => '?' . http_build_query(array_filter([
    'name' => $search->name,
    'position' => $search->position?->value,
    'max_price' => $search->maxPrice,
    'page' => $p,
], static fn ($v): bool => $v !== null && $v !== ''));
?>
<h1>Transfer market</h1>
<?php if ($myTeam !== null): ?>
    <p>Your budget: <strong id="my-budget"><?= e(money($myTeam->budget)) ?></strong> · squad <?= e($mySquadSize) ?>/<?= e($maxSquad) ?></p>
<?php else: ?>
    <p class="muted">Log in and manage a club to buy players.</p>
<?php endif; ?>

<form id="market-form" class="card filters" method="get" action="/transfers" role="search">
    <div>
        <label for="f-name">Name</label>
        <input id="f-name" name="name" type="search" value="<?= e($search->name) ?>" placeholder="e.g. Yılmaz" autocomplete="off">
    </div>
    <div>
        <label for="f-position">Position</label>
        <select id="f-position" name="position">
            <option value="">All</option>
            <?php foreach (\App\Model\Position::cases() as $position): ?>
                <option value="<?= e($position->value) ?>" <?= $search->position === $position ? 'selected' : '' ?>><?= e($position->label()) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="f-max">Max price (€)</label>
        <input id="f-max" name="max_price" type="number" min="0" step="10000" value="<?= e($search->maxPrice) ?>">
    </div>
    <div class="filters-actions">
        <button class="btn btn-small" type="submit">Search</button>
    </div>
</form>

<?php foreach ($searchErrors as $error): ?>
    <p class="alert alert-error"><?= e($error) ?></p>
<?php endforeach; ?>

<p class="muted"><span id="market-total"><?= e($page->total) ?></span> player(s) available.</p>
<div class="table-wrap">
    <table class="table" id="market-table" data-api="/api/market" data-csrf="<?= e($csrfToken) ?>">
        <thead>
        <tr><th>Pos</th><th class="left">Name</th><th class="hide-sm">Age</th><th>Rating</th><th class="hide-sm left">Club</th><th>Price</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($page->players as $player): ?>
            <tr>
                <td><span class="pos pos-<?= e($player->position->value) ?>"><?= e($player->position->value) ?></span></td>
                <td class="left"><?= e($player->name) ?></td>
                <td class="hide-sm"><?= e($player->age) ?></td>
                <td><?= e($player->rating) ?></td>
                <td class="hide-sm left"><?= e($player->teamId === null ? 'Free agent' : ($teamNames[$player->teamId] ?? '?')) ?></td>
                <td><?= e(money($player->price())) ?></td>
                <td>
                    <?php if ($myTeam !== null): ?>
                        <form method="post" action="/transfers/<?= e($player->id) ?>/buy" class="inline"
                              data-confirm="Buy <?= e($player->name) ?> for <?= e(money($player->price())) ?>?">
                            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="r_name" value="<?= e($search->name) ?>">
                            <input type="hidden" name="r_position" value="<?= e($search->position?->value) ?>">
                            <input type="hidden" name="r_max_price" value="<?= e($search->maxPrice) ?>">
                            <button class="btn btn-small" type="submit" <?= $myTeam->budget < $player->price() ? 'disabled title="Not enough budget"' : '' ?>>Buy</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<nav class="pager" id="market-pager" aria-label="Pages">
    <?php if ($page->page > 1): ?><a href="<?= e($query($page->page - 1)) ?>">← Previous</a><?php endif; ?>
    <span>Page <?= e($page->page) ?> of <?= e($page->pageCount()) ?></span>
    <?php if ($page->page < $page->pageCount()): ?><a href="<?= e($query($page->page + 1)) ?>">Next →</a><?php endif; ?>
</nav>
<p><a href="/transfers/history">Transfer history →</a></p>
