<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Регистрация пациента — Поликлиника</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
    <main>
        <h1>Регистрация пациента</h1>
        <?php if ($error !== ''): ?>
            <p class="form-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <form method="post" action="/register">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <label for="name">Имя</label>
            <input id="name" name="name" autocomplete="name" maxlength="150" required
                   value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>">
            <label for="login">Логин</label>
            <input id="login" name="login" autocomplete="username" maxlength="100" required
                   value="<?= htmlspecialchars($login, ENT_QUOTES, 'UTF-8') ?>">
            <label for="password">Пароль</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required>
            <label for="password_confirmation">Повторите пароль</label>
            <input id="password_confirmation" name="password_confirmation" type="password"
                   autocomplete="new-password" required>
            <button type="submit">Зарегистрироваться</button>
        </form>
        <p><a href="/login">К форме входа</a></p>
    </main>
</body>
</html>
