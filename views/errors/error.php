<?php
/** @var int $status @var string $message */
?>
<section class="card narrow center">
    <h1><?= e($status) ?></h1>
    <p><?= e($message) ?></p>
    <p><a class="btn" href="<?= e(url('/')) ?>">Ana sayfaya dön</a></p>
</section>
