<?php
/**
 * @var list<\App\Model\StandingRow> $table
 * @var bool $live  refresh from /api/standings
 * @var int|null $highlightTeamId
 */
$live ??= false;
$highlightTeamId ??= null;
$formLabels = ['W' => 'G', 'D' => 'B', 'L' => 'M'];
?>
<div class="table-wrap">
    <table class="table standings" <?php if ($live): ?>id="standings-table" data-api="<?= e(url('/api/standings')) ?>"<?php endif; ?>>
        <thead>
        <tr>
            <th>#</th><th class="left">Kulüp</th><th title="Oynanan">O</th>
            <th class="hide-sm" title="Galibiyet">G</th><th class="hide-sm" title="Beraberlik">B</th><th class="hide-sm" title="Mağlubiyet">M</th>
            <th class="hide-sm" title="Atılan gol">A</th><th class="hide-sm" title="Yenilen gol">Y</th><th title="Averaj">Av</th><th title="Puan">P</th>
            <th class="hide-sm" title="Son 5 maç">Form</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($table as $i => $row): ?>
            <tr class="<?= $row->teamId === $highlightTeamId ? 'highlight' : '' ?>">
                <td><?= e($i + 1) ?></td>
                <td class="left"><a href="<?= e(url('/teams/' . $row->teamId)) ?>"><?= e($row->teamName) ?></a></td>
                <td><?= e($row->played) ?></td>
                <td class="hide-sm"><?= e($row->won) ?></td>
                <td class="hide-sm"><?= e($row->drawn) ?></td>
                <td class="hide-sm"><?= e($row->lost) ?></td>
                <td class="hide-sm"><?= e($row->goalsFor) ?></td>
                <td class="hide-sm"><?= e($row->goalsAgainst) ?></td>
                <td><?= e(sprintf('%+d', $row->goalDifference())) ?></td>
                <td><strong><?= e($row->points()) ?></strong></td>
                <td class="hide-sm form-cell"><?php foreach ($row->form as $r): ?><span class="form form-<?= e($r) ?>"><?= e($formLabels[$r] ?? $r) ?></span><?php endforeach; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
