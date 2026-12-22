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
    'sort' => $search->sort === \App\Model\MarketSort::Rating ? null : $search->sort->value,
    'page' => $p,
], static fn ($v): bool => $v !== null && $v !== ''));
?>
<h1>Transfer pazarı</h1>
<?php if ($myTeam !== null): ?>
    <p>Bütçeniz: <strong id="my-budget"><?= e(money($myTeam->budget)) ?></strong> · kadro <?= e($mySquadSize) ?>/<?= e($maxSquad) ?></p>
<?php else: ?>
    <p class="muted">Oyuncu almak için giriş yapıp bir kulüp yönetmelisiniz.</p>
<?php endif; ?>

<form id="market-form" class="card filters" method="get" action="<?= e(url('/transfers')) ?>" role="search">
    <div>
        <label for="f-name">Ad</label>
        <input id="f-name" name="name" type="search" value="<?= e($search->name) ?>" placeholder="ör. Yılmaz" autocomplete="off">
    </div>
    <div>
        <label for="f-position">Mevki</label>
        <select id="f-position" name="position">
            <option value="">Tümü</option>
            <?php foreach (\App\Model\Position::cases() as $position): ?>
                <option value="<?= e($position->value) ?>" <?= $search->position === $position ? 'selected' : '' ?>><?= e($position->label()) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="f-max">En yüksek fiyat (€)</label>
        <input id="f-max" name="max_price" type="number" min="0" step="10000" value="<?= e($search->maxPrice) ?>">
    </div>
    <div>
        <label for="f-sort">Sıralama</label>
        <select id="f-sort" name="sort">
            <?php foreach (\App\Model\MarketSort::cases() as $sort): ?>
                <option value="<?= e($sort->value) ?>" <?= $search->sort === $sort ? 'selected' : '' ?>><?= e($sort->label()) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filters-actions">
        <button class="btn btn-small" type="submit">Ara</button>
    </div>
</form>

<?php foreach ($searchErrors as $error): ?>
    <p class="alert alert-error"><?= e($error) ?></p>
<?php endforeach; ?>

<p class="muted"><span id="market-total"><?= e($page->total) ?></span> oyuncu satın alınabilir.</p>
<div class="table-wrap">
    <table class="table" id="market-table" data-api="<?= e(url('/api/market')) ?>" data-csrf="<?= e($csrfToken) ?>">
        <thead>
        <tr><th>Mvk</th><th class="left">Ad</th><th class="hide-sm">Yaş</th><th>Güç</th><th class="hide-sm left">Kulüp</th><th>Fiyat</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($page->players as $player): ?>
            <tr>
                <td><span class="pos pos-<?= e($player->position->value) ?>"><?= e($player->position->value) ?></span></td>
                <td class="left"><a href="<?= e(url('/players/' . $player->id)) ?>"><?= e($player->name) ?></a></td>
                <td class="hide-sm"><?= e($player->age) ?></td>
                <td><?= e($player->rating) ?></td>
                <td class="hide-sm left"><?= e($player->teamId === null ? 'Serbest' : ($teamNames[$player->teamId] ?? '?')) ?></td>
                <td><?= e(money($player->price())) ?></td>
                <td>
                    <?php if ($myTeam !== null): ?>
                        <form method="post" action="<?= e(url('/transfers/' . $player->id)) ?>/buy" class="inline"
                              data-confirm="<?= e($player->name) ?>, <?= e(money($player->price())) ?> karşılığında alınsın mı?">
                            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="r_name" value="<?= e($search->name) ?>">
                            <input type="hidden" name="r_position" value="<?= e($search->position?->value) ?>">
                            <input type="hidden" name="r_max_price" value="<?= e($search->maxPrice) ?>">
                            <input type="hidden" name="r_sort" value="<?= e($search->sort->value) ?>">
                            <button class="btn btn-small" type="submit" <?= $myTeam->budget < $player->price() ? 'disabled title="Bütçe yetersiz"' : '' ?>>Satın al</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<nav class="pager" id="market-pager" aria-label="Sayfalar">
    <?php if ($page->page > 1): ?><a href="<?= e($query($page->page - 1)) ?>">← Önceki</a><?php endif; ?>
    <span>Sayfa <?= e($page->page) ?> / <?= e($page->pageCount()) ?></span>
    <?php if ($page->page < $page->pageCount()): ?><a href="<?= e($query($page->page + 1)) ?>">Sonraki →</a><?php endif; ?>
</nav>
<p><a href="<?= e(url('/transfers/history')) ?>">Transfer geçmişi →</a></p>
