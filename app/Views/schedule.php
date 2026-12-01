<?php $escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Расписание врачей — Поликлиника</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
    <main>
        <p><a href="/reception">В кабинет регистратуры</a></p>
        <h1>Расписание врачей</h1>
        <p>Время указано по Москве.</p>
        <?php if ($added): ?>
            <p role="status">Время приёма добавлено</p>
        <?php endif; ?>

        <h2>Добавить время приёма</h2>
        <?php if ($error !== ''): ?>
            <p class="form-error" role="alert"><?= $escape($error) ?></p>
        <?php endif; ?>
        <form method="post" action="/reception/schedule">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <label for="doctor_id">Врач</label>
            <select id="doctor_id" name="doctor_id" required>
                <option value="">Выберите врача</option>
                <?php foreach ($doctors as $doctor): ?>
                    <option value="<?= (int) $doctor['id'] ?>"<?= (string) $doctor['id'] === $doctorId ? ' selected' : '' ?>>
                        <?= $escape($doctor['full_name'] . ' — ' . $doctor['specialty']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <label for="date">Дата</label>
            <input id="date" name="date" type="date" value="<?= $escape($date) ?>" required>
            <label for="time">Время</label>
            <input id="time" name="time" type="time" value="<?= $escape($time) ?>" required>
            <button type="submit">Добавить</button>
        </form>

        <h2>Ближайшие приёмы</h2>
        <?php if ($slots === []): ?>
            <p>Предстоящих приёмов пока нет.</p>
        <?php else: ?>
            <div class="schedule-table">
                <table>
                    <thead>
                        <tr><th scope="col">Врач</th><th scope="col">Специальность</th><th scope="col">Дата и время</th><th scope="col">Статус</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($slots as $slot): ?>
                            <tr>
                                <td><?= $escape($slot['full_name']) ?></td>
                                <td><?= $escape($slot['specialty']) ?></td>
                                <td><time datetime="<?= $escape(str_replace(' ', 'T', $slot['starts_at'])) ?>"><?= (new DateTimeImmutable($slot['starts_at']))->format('d.m.Y H:i') ?></time></td>
                                <td><?= $slot['booked'] ? 'Занято' : 'Свободно' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
