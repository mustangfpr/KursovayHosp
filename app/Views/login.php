<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Вход — Поликлиника</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
    <main>
        <h1>Вход</h1>
        <?php if ($registered): ?>
            <p role="status">Аккаунт создан. Теперь можно войти</p>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <p class="form-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <form method="post" action="/login">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <label for="login">Логин</label>
            <input id="login" name="login" autocomplete="username" required
                   value="<?= htmlspecialchars($login, ENT_QUOTES, 'UTF-8') ?>">
            <label for="password">Пароль</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            <button type="submit">Войти</button>
        </form>
        <p><a href="/register">Зарегистрироваться</a></p>
        <p><a href="/">На главную</a></p>
    </main>
</body>
</html>
