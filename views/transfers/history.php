<?php
/**
 * @var list<\App\Model\Transfer> $transfers
 * @var array<int, string> $teamNames
 */
$club = static fn (?int $id): string => $id === null ? 'Serbest oyuncular' : ($teamNames[$id] ?? '?');
?>
<h1>Transfer geçmişi</h1>
<?php if ($transfers === []): ?>
    <p class="muted">Henüz transfer yok.</p>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th class="left">Tarih</th><th class="left">Oyuncu</th><th class="left">Nereden</th><th class="left">Nereye</th><th>Ücret</th><th class="hide-sm">Tür</th></tr></thead>
            <tbody>
            <?php foreach ($transfers as $t): ?>
                <tr>
                    <td class="left"><?= e(substr($t->createdAt, 0, 10)) ?></td>
                    <td class="left"><a href="<?= e(url('/players/' . $t->playerId)) ?>"><?= e($t->playerName) ?></a></td>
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
