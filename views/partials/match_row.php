<?php
/**
 * @var \App\Model\Fixture $fixture
 * @var \App\Model\MatchResult|null $result
 * @var array<int, string> $teamNames
 */
?>
<li class="match-row">
    <span class="team home"><?= e($teamNames[$fixture->homeTeamId] ?? '?') ?></span>
    <a class="score <?= $result === null ? 'pending' : '' ?>" href="<?= e(url('/matches/' . $fixture->id)) ?>">
        <?= $result === null ? '–' : e($result->homeGoals . ' – ' . $result->awayGoals) ?>
    </a>
    <span class="team away"><?= e($teamNames[$fixture->awayTeamId] ?? '?') ?></span>
</li>
