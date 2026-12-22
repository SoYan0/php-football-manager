<?php
/**
 * @var list<\App\Model\Player> $players
 * @var list<\App\Model\Team> $teams
 * @var string $filter  team id, 'free' or ''
 * @var array<int, string> $teamNames
 * @var string $csrfToken
 */
?>
<p><a href="<?= e(url('/admin')) ?>">← Sezon yönetimi</a></p>
<h1>Oyuncu yönetimi</h1>
<p><a class="btn btn-small" href="<?= e(url('/admin/players/new')) ?>">+ Yeni oyuncu</a></p>

<form class="card filters" method="get" action="<?= e(url('/admin/players')) ?>">
    <div>
        <label for="team">Kulüp</label>
        <select id="team" name="team">
            <option value="">Tüm oyuncular</option>
            <option value="free" <?= $filter === 'free' ? 'selected' : '' ?>>Serbest oyuncular</option>
            <?php foreach ($teams as $team): ?>
                <option value="<?= e($team->id) ?>" <?= $filter === (string) $team->id ? 'selected' : '' ?>><?= e($team->name) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filters-actions"><button class="btn btn-small" type="submit">Göster</button></div>
</form>

<p class="muted"><?= e(count($players)) ?> oyuncu.</p>
<div class="table-wrap">
    <table class="table">
        <thead><tr><th>Mvk</th><th class="left">Ad</th><th class="hide-sm">Yaş</th><th>Güç</th><th class="hide-sm left">Kulüp</th><th class="hide-sm">Değer</th><th class="left">İşlem</th></tr></thead>
        <tbody>
        <?php foreach ($players as $player): ?>
            <tr>
                <td><span class="pos pos-<?= e($player->position->value) ?>"><?= e($player->position->value) ?></span></td>
                <td class="left"><a href="<?= e(url('/players/' . $player->id)) ?>"><?= e($player->name) ?></a></td>
                <td class="hide-sm"><?= e($player->age) ?></td>
                <td><?= e($player->rating) ?></td>
                <td class="hide-sm left"><?= e($player->teamId === null ? 'Serbest' : ($teamNames[$player->teamId] ?? '?')) ?></td>
                <td class="hide-sm"><?= e(money($player->value)) ?></td>
                <td class="left actions">
                    <a class="btn btn-small btn-ghost" href="<?= e(url('/admin/players/' . $player->id)) ?>/edit">Düzenle</a>
                    <form method="post" action="<?= e(url('/admin/players/' . $player->id)) ?>/delete" class="inline"
                          data-confirm="<?= e($player->name) ?> silinsin mi?">
                        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                        <button class="btn btn-small btn-danger" type="submit">Sil</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
