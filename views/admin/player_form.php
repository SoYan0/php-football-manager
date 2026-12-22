<?php
/**
 * @var \App\Model\Player|null $player  null = new player
 * @var list<\App\Model\Team> $teams
 * @var string $csrfToken
 * @var array<string, string> $old
 * @var array<string, string> $errors
 */
$value = static function (string $field, string $current) use ($old): string {
    return $old[$field] ?? $current;
};
$teamValue = $value('team_id', $player?->teamId === null ? '' : (string) $player->teamId);
?>
<p><a href="<?= e(url('/admin/players')) ?>">← Oyuncu yönetimi</a></p>
<section class="card narrow">
    <h1><?= $player === null ? 'Yeni oyuncu' : e($player->name) . ' – düzenle' ?></h1>
    <form method="post" action="<?= e(url($player === null ? '/admin/players' : '/admin/players/' . $player->id)) ?>" novalidate>
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

        <label for="name">Ad soyad</label>
        <input id="name" name="name" type="text" maxlength="50" required value="<?= e($value('name', $player->name ?? '')) ?>">
        <?php $field = 'name'; require __DIR__ . '/../partials/field_error.php'; ?>

        <label for="position">Mevki</label>
        <select id="position" name="position" required>
            <option value="">Seçin</option>
            <?php foreach (\App\Model\Position::cases() as $position): ?>
                <option value="<?= e($position->value) ?>" <?= $value('position', $player?->position->value ?? '') === $position->value ? 'selected' : '' ?>><?= e($position->label()) ?></option>
            <?php endforeach; ?>
        </select>
        <?php $field = 'position'; require __DIR__ . '/../partials/field_error.php'; ?>

        <label for="age">Yaş <span class="muted">(<?= e(\App\Service\PlayerAdminService::MIN_AGE) ?>–<?= e(\App\Service\PlayerAdminService::MAX_AGE) ?>)</span></label>
        <input id="age" name="age" type="number" min="16" max="40" required value="<?= e($value('age', (string) ($player->age ?? ''))) ?>">
        <?php $field = 'age'; require __DIR__ . '/../partials/field_error.php'; ?>

        <label for="rating">Güç <span class="muted">(<?= e(\App\Service\PlayerAdminService::MIN_RATING) ?>–<?= e(\App\Service\PlayerAdminService::MAX_RATING) ?>)</span></label>
        <input id="rating" name="rating" type="number" min="40" max="99" required value="<?= e($value('rating', (string) ($player->rating ?? ''))) ?>">
        <?php $field = 'rating'; require __DIR__ . '/../partials/field_error.php'; ?>

        <label for="team_id">Kulüp</label>
        <select id="team_id" name="team_id">
            <option value="">Serbest oyuncu</option>
            <?php foreach ($teams as $team): ?>
                <option value="<?= e($team->id) ?>" <?= $teamValue === (string) $team->id ? 'selected' : '' ?>><?= e($team->name) ?></option>
            <?php endforeach; ?>
        </select>
        <?php $field = 'team_id'; require __DIR__ . '/../partials/field_error.php'; ?>

        <p class="muted small">Piyasa değeri güç ve yaştan otomatik hesaplanır.</p>
        <button type="submit" class="btn"><?= $player === null ? 'Oyuncuyu ekle' : 'Kaydet' ?></button>
    </form>
</section>
