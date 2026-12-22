<?php
/**
 * @var \App\Model\Season|null $season
 * @var int $currentWeek
 * @var int|null $nextWeek
 * @var list<\App\Model\StandingRow> $table
 * @var list<array{fixture: \App\Model\Fixture, result: \App\Model\MatchResult|null}> $latest
 * @var \App\Model\Team|null $myTeam
 * @var \App\Model\Fixture|null $myNext
 * @var array<int, string> $teamNames
 * @var \App\Model\User|null $currentUser
 */
?>
<section class="hero">
    <h1>Futbol Menajerlik</h1>
    <p>Bir kulüp yönetin, dizilişinizi seçin, oyuncu alıp satın ve çift devreli ligi takip edin.</p>
    <?php if ($season === null): ?>
        <p class="muted">Sezon henüz başlamadı. Fikstürü yönetici oluşturur.</p>
    <?php elseif ($nextWeek === null): ?>
        <p><strong>Sezon bitti</strong> (<?= e($season->totalWeeks) ?> hafta).</p>
    <?php else: ?>
        <p><?= e($season->totalWeeks) ?> haftanın <strong><?= e($currentWeek) ?></strong>. haftası oynandı · sıradaki: <?= e($nextWeek) ?>. hafta.</p>
    <?php endif; ?>
    <?php if ($currentUser === null): ?>
        <p><a class="btn" href="<?= e(url('/register')) ?>">Menajer ol</a> <a class="btn btn-ghost" href="<?= e(url('/login')) ?>">Giriş yap</a></p>
    <?php elseif ($myTeam === null && !$currentUser->isAdmin()): ?>
        <p><a class="btn" href="<?= e(url('/teams')) ?>">Yönetecek bir kulüp seçin</a></p>
    <?php endif; ?>
</section>

<div class="grid-2">
    <section class="card">
        <h2>Puan tablosu</h2>
        <?php $live = false; $highlightTeamId = $myTeam?->id; require __DIR__ . '/partials/standings_table.php'; ?>
        <p><a href="<?= e(url('/standings')) ?>">Tablonun tamamı →</a></p>
    </section>

    <section class="card">
        <?php if ($myTeam !== null): ?>
            <h2><?= e($myTeam->name) ?></h2>
            <p>Bütçe: <strong><?= e(money($myTeam->budget)) ?></strong> · Diziliş: <strong><?= e($myTeam->formation) ?></strong></p>
            <?php if ($myNext !== null): ?>
                <p>Sıradaki maç (<?= e($myNext->week) ?>. hafta):
                    <strong><?= e($teamNames[$myNext->homeTeamId] ?? '?') ?></strong> –
                    <strong><?= e($teamNames[$myNext->awayTeamId] ?? '?') ?></strong></p>
            <?php endif; ?>
            <p><a class="btn btn-small" href="<?= e(url('/teams/' . $myTeam->id)) ?>">Kadroyu yönet</a>
               <a class="btn btn-small btn-ghost" href="<?= e(url('/transfers')) ?>">Transfer pazarı</a></p>
            <hr>
        <?php endif; ?>

        <h2>Son sonuçlar<?= $currentWeek > 0 ? ' · ' . e($currentWeek) . '. hafta' : '' ?></h2>
        <?php if ($latest === []): ?>
            <p class="muted">Henüz maç oynanmadı.</p>
        <?php else: ?>
            <ul class="match-list">
                <?php foreach ($latest as ['fixture' => $fixture, 'result' => $result]): ?>
                    <?php require __DIR__ . '/partials/match_row.php'; ?>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
