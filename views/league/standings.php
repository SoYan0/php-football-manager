<?php
/**
 * @var list<\App\Model\StandingRow> $table
 * @var int $currentWeek
 * @var \App\Model\Season|null $season
 * @var \App\Model\Team|null $currentTeam
 */
?>
<h1>Puan tablosu</h1>
<p class="muted">
    <?php if ($season === null): ?>
        Sezon henüz başlamadı.
    <?php else: ?>
        <?= e($season->totalWeeks) ?> haftanın <span id="standings-week"><?= e($currentWeek) ?></span>. haftasından sonra.
        Tablo kendiliğinden güncellenir.
    <?php endif; ?>
</p>
<?php $live = true; $highlightTeamId = $currentTeam?->id; require __DIR__ . '/../partials/standings_table.php'; ?>
<p class="muted small">Sıralama: puan, sonra averaj (Av), sonra atılan gol (A), sonra kulüp adı. Form: son 5 maç (G galibiyet, B beraberlik, M mağlubiyet).</p>
