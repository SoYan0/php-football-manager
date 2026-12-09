<?php
/** @var string $csrfToken @var array<string, string> $old @var array<string, string> $errors */
?>
<section class="card narrow">
    <h1>Log in</h1>
    <form method="post" action="/login" novalidate>
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" autocomplete="username" required
               value="<?= e($old['email'] ?? '') ?>" <?= isset($errors['email']) ? 'aria-invalid="true"' : '' ?>>
        <?php $field = 'email'; require __DIR__ . '/../partials/field_error.php'; ?>

        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>

        <button type="submit" class="btn">Log in</button>
    </form>
    <p class="muted">No account? <a href="/register">Register</a></p>
</section>
