<?php
/**
 * @var \App\Model\Team $team
 * @var list<\App\Model\Player> $squad
 * @var \App\Model\Lineup|null $lineup
 * @var bool $isOwner
 * @var array<string, \App\Service\Formation\FormationStrategyInterface> $formations
 * @var int $minSquad
 * @var int $quickSalePercent
 * @var array{played: int, home: array{won: int, drawn: int, lost: int, for: int, against: int}, away: array{won: int, drawn: int, lost: int, for: int, against: int}, goals_per_match: float, clean_sheets: int, biggest_win: array{fixture_id: int, opponent: string, scored: int, conceded: int, home: bool}|null, top_scorer: array{player_id: int, name: string, goals: int}|null} $stats
 * @var string $csrfToken
 */
$starters = $lineup === null ? [] : array_flip($lineup->playerIds());
$canSell = count($squad) > $minSquad;
?>
<h1><?= e($team->name) ?></h1>
<p class="muted"><?= e($team->city) ?> · Bütçe <strong><?= e(money($team->budget)) ?></strong> · <?= e(count($squad)) ?> oyuncu</p>

<div class="grid-2">
    <section class="card">
        <h2>Diziliş: <?= e($team->formation) ?></h2>
        <?php if ($isOwner): ?>
            <form method="post" action="<?= e(url('/my-team/formation')) ?>" class="formation-form">
                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                <?php foreach ($formations as $key => $formation): ?>
                    <label class="radio">
                        <input type="radio" name="formation" value="<?= e($key) ?>" <?= $key === $team->formation ? 'checked' : '' ?>>
                        <strong><?= e($key) ?></strong> <span class="muted"><?= e($formation->description()) ?></span>
                    </label>
                <?php endforeach; ?>
                <button type="submit" class="btn btn-small">Dizilişi kaydet</button>
            </form>
        <?php elseif (isset($formations[$team->formation])): ?>
            <p class="muted"><?= e($formations[$team->formation]->description()) ?></p>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>İlk 11 gücü</h2>
        <?php if ($lineup === null): ?>
            <p class="alert alert-error">Takım kurmak için yeterli oyuncu yok.</p>
        <?php else: ?>
            <?php foreach (['Kaleci' => $lineup->strength->goalkeeping, 'Defans' => $lineup->strength->defence, 'Orta saha' => $lineup->strength->midfield, 'Hücum' => $lineup->strength->attack] as $label => $value): ?>
                <div class="bar-row">
                    <span><?= e($label) ?></span>
                    <span class="bar"><span style="width: <?= e(min(100, (int) round($value))) ?>%"></span></span>
                    <strong><?= e(number_format($value, 1)) ?></strong>
                </div>
            <?php endforeach; ?>
            <?php if ($lineup->outOfPosition !== []): ?>
                <p class="muted">⚠ <?= e(count($lineup->outOfPosition)) ?> oyuncu mevkisi dışında oynuyor (−%15).</p>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>

<section class="card">
    <h2>Kadro</h2>
    <?php if ($isOwner && !$canSell): ?>
        <p class="muted">Kadronuzda en az olması gereken <?= e($minSquad) ?> oyuncu var; şu anda oyuncu satamazsınız.</p>
    <?php endif; ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>Mvk</th><th class="left">Ad</th><th class="hide-sm">Yaş</th><th>Güç</th><th class="hide-sm">Değer</th><th class="hide-sm">Durum</th>
                <?php if ($isOwner): ?><th class="left">Transfer</th><?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($squad as $player): ?>
                <tr>
                    <td><span class="pos pos-<?= e($player->position->value) ?>"><?= e($player->position->value) ?></span></td>
                    <?php ob_start(); ?>
                        <?php if (isset($starters[$player->id])): ?><span class="badge">XI</span><?php endif; ?>
                        <?php if ($player->isListed): ?><span class="badge badge-warn">Listede <?= e(money($player->askingPrice ?? 0)) ?></span><?php endif; ?>
                    <?php $badges = (string) ob_get_clean(); ?>
                    <td class="left"><a href="<?= e(url('/players/' . $player->id)) ?>"><?= e($player->name) ?></a><div class="show-sm"><?= $badges /* escaped above */ ?></div></td>
                    <td class="hide-sm"><?= e($player->age) ?></td>
                    <td><?= e($player->rating) ?></td>
                    <td class="hide-sm"><?= e(money($player->value)) ?></td>
                    <td class="hide-sm"><?= $badges ?></td>
                    <?php if ($isOwner): ?>
                        <td class="left actions">
                            <?php if ($player->isListed): ?>
                                <form method="post" action="<?= e(url('/transfers/' . $player->id)) ?>/delist" class="inline">
                                    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                                    <button class="btn btn-small btn-ghost" type="submit">Listeden çıkar</button>
                                </form>
                            <?php else: ?>
                                <form method="post" action="<?= e(url('/transfers/' . $player->id)) ?>/list" class="inline list-form">
                                    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                                    <label class="sr-only" for="price-<?= e($player->id) ?>"><?= e($player->name) ?> için istenen fiyat</label>
                                    <input id="price-<?= e($player->id) ?>" name="asking_price" type="number" min="1" step="10000"
                                           value="<?= e($player->value) ?>" required>
                                    <button class="btn btn-small btn-ghost" type="submit">Listeye koy</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($canSell): ?>
                                <form method="post" action="<?= e(url('/transfers/' . $player->id)) ?>/quick-sell" class="inline"
                                      data-confirm="<?= e($player->name) ?> şimdi <?= e(money(\App\Service\TransferService::quickSalePrice($player))) ?> karşılığında satılsın mı? (değerin %<?= e($quickSalePercent) ?>'i)">
                                    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                                    <button class="btn btn-small btn-danger" type="submit">Hızlı sat</button>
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

<section class="card">
    <h2>Sezon istatistikleri</h2>
    <?php if ($stats['played'] === 0): ?>
        <p class="muted">Bu kulüp henüz maç oynamadı.</p>
    <?php else: ?>
        <div class="stats">
            <div class="stat"><span><?= e($stats['played']) ?></span>maç</div>
            <div class="stat"><span><?= e($stats['goals_per_match']) ?></span>gol / maç</div>
            <div class="stat"><span><?= e($stats['clean_sheets']) ?></span>gol yemeden</div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th class="left"></th><th>G</th><th>B</th><th>M</th><th>A</th><th>Y</th></tr></thead>
                <tbody>
                <?php foreach (['İç saha' => $stats['home'], 'Deplasman' => $stats['away']] as $label => $s): ?>
                    <tr><td class="left"><?= e($label) ?></td><td><?= e($s['won']) ?></td><td><?= e($s['drawn']) ?></td><td><?= e($s['lost']) ?></td><td><?= e($s['for']) ?></td><td><?= e($s['against']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($stats['biggest_win'] !== null): $w = $stats['biggest_win']; ?>
            <p>En farklı galibiyet: <a href="<?= e(url('/matches/' . $w['fixture_id'])) ?>"><?= e($w['scored']) ?>–<?= e($w['conceded']) ?>, <?= e($w['opponent']) ?> karşısında (<?= $w['home'] ? 'iç saha' : 'deplasman' ?>)</a></p>
        <?php endif; ?>
        <?php if ($stats['top_scorer'] !== null): ?>
            <p>Kulübün golcüsü: <a href="<?= e(url('/players/' . $stats['top_scorer']['player_id'])) ?>"><?= e($stats['top_scorer']['name']) ?></a> (<?= e($stats['top_scorer']['goals']) ?> gol)</p>
        <?php endif; ?>
    <?php endif; ?>
</section>
