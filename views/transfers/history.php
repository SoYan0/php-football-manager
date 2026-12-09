<?php
/**
 * @var list<\App\Model\Transfer> $transfers
 * @var array<int, string> $teamNames
 */
$club = static fn (?int $id): string => $id === null ? 'Free agents' : ($teamNames[$id] ?? '?');
?>
<h1>Transfer history</h1>
<?php if ($transfers === []): ?>
    <p class="muted">No transfers yet.</p>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th class="left">Date</th><th class="left">Player</th><th class="left">From</th><th class="left">To</th><th>Fee</th><th class="hide-sm">Type</th></tr></thead>
            <tbody>
            <?php foreach ($transfers as $t): ?>
                <tr>
                    <td class="left"><?= e(substr($t->createdAt, 0, 10)) ?></td>
                    <td class="left"><?= e($t->playerName) ?></td>
                    <td class="left"><?= e($club($t->fromTeamId)) ?></td>
                    <td class="left"><?= e($club($t->toTeamId)) ?></td>
                    <td><?= e(money($t->fee)) ?></td>
                    <td class="hide-sm"><?= e($t->type->label()) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
