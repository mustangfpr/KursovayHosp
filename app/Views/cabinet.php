<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
    <main>
        <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
        <p><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></p>
        <?php if ($role === 'receptionist'): ?>
            <p><a href="/reception/schedule">Расписание врачей</a></p>
        <?php elseif ($role === 'patient'): ?>
            <p><a href="/patient/schedule">Расписание врачей</a></p>
            <p><a href="/patient/appointments">Мои записи</a></p>
        <?php endif; ?>
        <form method="post" action="/logout">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit">Выйти</button>
        </form>
    </main>
</body>
</html>
