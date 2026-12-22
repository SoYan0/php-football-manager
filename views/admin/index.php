<?php
/**
 * @var \App\Model\Season|null $season
 * @var int $currentWeek
 * @var int|null $nextWeek
 * @var bool $finished
 * @var int $teamCount
 * @var string $csrfToken
 * @var array<string, string> $old
 * @var array<string, string> $errors
 */
?>
<h1>Sezon yönetimi</h1>
<p><a class="btn btn-small btn-ghost" href="<?= e(url('/admin/players')) ?>">Oyuncu yönetimi →</a></p>
<section class="card">
    <h2>Durum</h2>
    <?php if ($season === null): ?>
        <p>Sezon yok. <?= e($teamCount) ?> kulüp hazır.</p>
    <?php else: ?>
        <p>Tohum <strong><?= e($season->seed) ?></strong> · <?= e($season->totalWeeks) ?> hafta ·
            <?= $finished ? '<strong>sezon bitti</strong>' : e($currentWeek) . '. hafta oynandı, sıradaki: ' . e($nextWeek) . '. hafta' ?></p>
    <?php endif; ?>
</section>

<div class="grid-2">
    <section class="card">
        <h2>Fikstür oluştur</h2>
        <p class="muted">Çift devreli lig: her kulüp diğer her kulüple bir kez iç sahada, bir kez deplasmanda oynar. Aynı tohum her zaman aynı fikstürü ve aynı sonuçları verir.</p>
        <form method="post" action="<?= e(url('/admin/season/generate')) ?>">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <label for="seed">Tohum (seed)</label>
            <input id="seed" name="seed" type="number" min="0" max="2147483647" required
                   value="<?= e($old['seed'] ?? (string) ($season->seed ?? 42)) ?>">
            <?php $field = 'seed'; require __DIR__ . '/../partials/field_error.php'; ?>
            <button class="btn" type="submit" <?= $currentWeek > 0 ? 'disabled title="Önce sezonu sıfırlayın"' : '' ?>>Sezonu oluştur</button>
        </form>
    </section>

    <section class="card">
        <h2>Oynat</h2>
        <form method="post" action="<?= e(url('/admin/season/play-week')) ?>" class="inline">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <button class="btn" type="submit" <?= $nextWeek === null ? 'disabled' : '' ?>><?= e($nextWeek ?? '') ?><?= $nextWeek === null ? '' : '. ' ?>haftayı oynat</button>
        </form>
        <form method="post" action="<?= e(url('/admin/season/play-all')) ?>" class="inline">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <button class="btn btn-ghost" type="submit" <?= $nextWeek === null ? 'disabled' : '' ?>>Kalan tüm haftaları oynat</button>
        </form>
        <hr>
        <form method="post" action="<?= e(url('/admin/season/reset')) ?>" data-confirm="Tüm fikstür ve sonuçlar silinsin mi?">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <button class="btn btn-danger" type="submit" <?= $season === null ? 'disabled' : '' ?>>Sezonu sıfırla</button>
        </form>
    </section>
</div>
