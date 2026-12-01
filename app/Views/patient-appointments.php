<?php $escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Мои записи — Поликлиника</title>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
    <main>
        <p><a href="/patient">В кабинет пациента</a></p>
        <h1>Мои записи</h1>
        <?php if ($cancelled === true): ?>
            <p role="status">Запись отменена</p>
        <?php elseif ($cancelled === false): ?>
            <p class="form-error" role="alert">Отменить можно только свою предстоящую запись.</p>
        <?php endif; ?>

        <?php if ($appointments === []): ?>
            <p>У вас пока нет предстоящих записей</p>
        <?php else: ?>
            <div class="schedule-table">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Специальность</th>
                            <th scope="col">Врач</th>
                            <th scope="col">Дата и время по Москве</th>
                            <th scope="col">Действие</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $appointment): ?>
                            <?php
                            $id = (int) $appointment['id'];
                            $start = new DateTimeImmutable($appointment['starts_at'], $zone);
                            ?>
                            <tr>
                                <td><?= $escape($appointment['specialty']) ?></td>
                                <td id="doctor-<?= $id ?>"><?= $escape($appointment['full_name']) ?></td>
                                <td>
                                    <time id="appointment-<?= $id ?>" datetime="<?= $start->format(DATE_ATOM) ?>">
                                        <?= $start->format('d.m.Y H:i') ?>
                                    </time>
                                </td>
                                <td>
                                    <form method="post" action="/patient/appointments">
                                        <input type="hidden" name="appointment_id" value="<?= $id ?>">
                                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                        <button type="submit" aria-describedby="doctor-<?= $id ?> appointment-<?= $id ?>">
                                            Отменить запись
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <p><a href="/patient/schedule">Перейти к расписанию</a></p>
    </main>
</body>
</html>
