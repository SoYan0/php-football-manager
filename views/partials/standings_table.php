<?php
/**
 * @var list<\App\Model\StandingRow> $table
 * @var bool $live  refresh from /api/standings
 * @var int|null $highlightTeamId
 */
$live ??= false;
$highlightTeamId ??= null;
?>
<div class="table-wrap">
    <table class="table standings" <?= $live ? 'id="standings-table" data-api="/api/standings"' : '' ?>>
        <thead>
        <tr>
            <th>#</th><th class="left">Club</th><th>P</th>
            <th class="hide-sm">W</th><th class="hide-sm">D</th><th class="hide-sm">L</th>
            <th class="hide-sm">GF</th><th class="hide-sm">GA</th><th>GD</th><th>Pts</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($table as $i => $row): ?>
            <tr class="<?= $row->teamId === $highlightTeamId ? 'highlight' : '' ?>">
                <td><?= e($i + 1) ?></td>
                <td class="left"><a href="/teams/<?= e($row->teamId) ?>"><?= e($row->teamName) ?></a></td>
                <td><?= e($row->played) ?></td>
                <td class="hide-sm"><?= e($row->won) ?></td>
                <td class="hide-sm"><?= e($row->drawn) ?></td>
                <td class="hide-sm"><?= e($row->lost) ?></td>
                <td class="hide-sm"><?= e($row->goalsFor) ?></td>
                <td class="hide-sm"><?= e($row->goalsAgainst) ?></td>
                <td><?= e(sprintf('%+d', $row->goalDifference())) ?></td>
                <td><strong><?= e($row->points()) ?></strong></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
