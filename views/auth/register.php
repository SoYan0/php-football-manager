<?php
/** @var string $csrfToken @var array<string, string> $old @var array<string, string> $errors */
?>
<section class="card narrow">
    <h1>Register as a manager</h1>
    <form method="post" action="/register" novalidate>
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

        <label for="name">Name</label>
        <input id="name" name="name" type="text" maxlength="50" autocomplete="name" required value="<?= e($old['name'] ?? '') ?>">
        <?php $field = 'name'; require __DIR__ . '/../partials/field_error.php'; ?>

        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" autocomplete="email" required value="<?= e($old['email'] ?? '') ?>">
        <?php $field = 'email'; require __DIR__ . '/../partials/field_error.php'; ?>

        <label for="password">Password <span class="muted">(min. 8 characters)</span></label>
        <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
        <?php $field = 'password'; require __DIR__ . '/../partials/field_error.php'; ?>

        <label for="password_confirmation">Repeat password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        <?php $field = 'password_confirmation'; require __DIR__ . '/../partials/field_error.php'; ?>

        <button type="submit" class="btn">Create account</button>
    </form>
    <p class="muted">Already registered? <a href="/login">Log in</a></p>
</section>
