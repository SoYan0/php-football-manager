<?php
/** @var string $csrfToken @var array<string, string> $old @var array<string, string> $errors */
?>
<section class="card narrow">
    <h1>Menajer olarak kayıt ol</h1>
    <form method="post" action="<?= e(url('/register')) ?>" novalidate>
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

        <label for="name">Ad soyad</label>
        <input id="name" name="name" type="text" maxlength="50" autocomplete="name" required value="<?= e($old['name'] ?? '') ?>">
        <?php $field = 'name'; require __DIR__ . '/../partials/field_error.php'; ?>

        <label for="email">E-posta</label>
        <input id="email" name="email" type="email" autocomplete="email" required value="<?= e($old['email'] ?? '') ?>">
        <?php $field = 'email'; require __DIR__ . '/../partials/field_error.php'; ?>

        <label for="password">Şifre <span class="muted">(en az 8 karakter)</span></label>
        <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
        <?php $field = 'password'; require __DIR__ . '/../partials/field_error.php'; ?>

        <label for="password_confirmation">Şifre (tekrar)</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        <?php $field = 'password_confirmation'; require __DIR__ . '/../partials/field_error.php'; ?>

        <button type="submit" class="btn">Hesap oluştur</button>
    </form>
    <p class="muted">Zaten kayıtlı mısınız? <a href="<?= e(url('/login')) ?>">Giriş yapın</a></p>
</section>
