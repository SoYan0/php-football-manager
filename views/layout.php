<?php
/**
 * @var string $title
 * @var string $content
 * @var \App\Model\User|null $currentUser
 * @var \App\Model\Team|null $currentTeam
 * @var string $csrfToken
 * @var list<array{type: string, message: string}> $flashes
 */
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Futbol Menajerlik') ?> · Futbol Menajerlik</title>
    <link rel="stylesheet" href="<?= e(url('/css/app.css')) ?>">
    <script src="<?= e(url('/js/app.js')) ?>" defer></script>
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <a class="brand" href="<?= e(url('/')) ?>">⚽ Futbol Menajerlik</a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="main-nav">Menü</button>
        <nav id="main-nav" class="nav">
            <a href="<?= e(url('/standings')) ?>">Puan tablosu</a>
            <a href="<?= e(url('/fixtures')) ?>">Fikstür</a>
            <a href="<?= e(url('/teams')) ?>">Kulüpler</a>
            <a href="<?= e(url('/transfers')) ?>">Transfer</a>
            <a href="<?= e(url('/stats')) ?>">İstatistik</a>
            <?php if ($currentTeam !== null): ?>
                <a href="<?= e(url('/teams/' . $currentTeam->id)) ?>" class="nav-strong">Kulübüm</a>
            <?php endif; ?>
            <?php if ($currentUser !== null && $currentUser->isAdmin()): ?>
                <a href="<?= e(url('/admin')) ?>" class="nav-strong">Yönetim</a>
            <?php endif; ?>
            <?php if ($currentUser === null): ?>
                <a href="<?= e(url('/login')) ?>">Giriş yap</a>
                <a href="<?= e(url('/register')) ?>" class="btn btn-small">Kayıt ol</a>
            <?php else: ?>
                <form method="post" action="<?= e(url('/logout')) ?>" class="inline">
                    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                    <button type="submit" class="link-button">Çıkış (<?= e($currentUser->name) ?>)</button>
                </form>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="container">
    <?php foreach ($flashes as $flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
    <?php endforeach; ?>
    <?= $content /* already-escaped HTML rendered by the page template */ ?>
</main>

<footer class="footer container">
    PHP Programlama dönem projesi #3 · Abdulaziz Wakah · Abdirisak Abdulle
</footer>
</body>
</html>
