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
<h1>Season control</h1>
<section class="card">
    <h2>Status</h2>
    <?php if ($season === null): ?>
        <p>No season. <?= e($teamCount) ?> clubs are ready.</p>
    <?php else: ?>
        <p>Seed <strong><?= e($season->seed) ?></strong> · <?= e($season->totalWeeks) ?> weeks ·
            <?= $finished ? '<strong>finished</strong>' : 'week ' . e($currentWeek) . ' played, next: week ' . e($nextWeek) ?></p>
    <?php endif; ?>
</section>

<div class="grid-2">
    <section class="card">
        <h2>Generate fixtures</h2>
        <p class="muted">Double round-robin: every club plays every other club home and away. The same seed always gives the same fixture list and results.</p>
        <form method="post" action="/admin/season/generate">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <label for="seed">Seed</label>
            <input id="seed" name="seed" type="number" min="0" max="2147483647" required
                   value="<?= e($old['seed'] ?? (string) ($season->seed ?? 42)) ?>">
            <?php $field = 'seed'; require __DIR__ . '/../partials/field_error.php'; ?>
            <button class="btn" type="submit" <?= $currentWeek > 0 ? 'disabled title="Reset the season first"' : '' ?>>Generate season</button>
        </form>
    </section>

    <section class="card">
        <h2>Play</h2>
        <form method="post" action="/admin/season/play-week" class="inline">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <button class="btn" type="submit" <?= $nextWeek === null ? 'disabled' : '' ?>>Play week <?= e($nextWeek ?? '') ?></button>
        </form>
        <form method="post" action="/admin/season/play-all" class="inline">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <button class="btn btn-ghost" type="submit" <?= $nextWeek === null ? 'disabled' : '' ?>>Play all remaining</button>
        </form>
        <hr>
        <form method="post" action="/admin/season/reset" data-confirm="Delete all fixtures and results?">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <button class="btn btn-danger" type="submit" <?= $season === null ? 'disabled' : '' ?>>Reset season</button>
        </form>
    </section>
</div>
