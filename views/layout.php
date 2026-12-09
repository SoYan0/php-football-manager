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
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Football Manager') ?> · Football Manager</title>
    <link rel="stylesheet" href="/css/app.css">
    <script src="/js/app.js" defer></script>
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <a class="brand" href="/">⚽ Football Manager</a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="main-nav">Menu</button>
        <nav id="main-nav" class="nav">
            <a href="/standings">Table</a>
            <a href="/fixtures">Fixtures</a>
            <a href="/teams">Clubs</a>
            <a href="/transfers">Market</a>
            <a href="/stats">Stats</a>
            <?php if ($currentTeam !== null): ?>
                <a href="/teams/<?= e($currentTeam->id) ?>" class="nav-strong">My club</a>
            <?php endif; ?>
            <?php if ($currentUser !== null && $currentUser->isAdmin()): ?>
                <a href="/admin" class="nav-strong">Admin</a>
            <?php endif; ?>
            <?php if ($currentUser === null): ?>
                <a href="/login">Log in</a>
                <a href="/register" class="btn btn-small">Register</a>
            <?php else: ?>
                <form method="post" action="/logout" class="inline">
                    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                    <button type="submit" class="link-button">Log out (<?= e($currentUser->name) ?>)</button>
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
    PHP Programming term project · Stage 2 (JSON storage)
</footer>
</body>
</html>
