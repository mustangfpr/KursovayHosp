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
        <p><a href="/patient">В кабинет пациента</a></p>
        <h1>Расписание врачей</h1>
        <?php if ($notice !== null): ?>
            <?php if ($notice['success']): ?>
                <p role="status"><?= $escape($notice['message']) ?></p>
            <?php else: ?>
                <p class="form-error" role="alert"><?= $escape($notice['message']) ?></p>
            <?php endif; ?>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <p class="form-error" role="alert"><?= $escape($error) ?></p>
        <?php endif; ?>

        <form method="get" action="/patient/schedule">
            <label for="specialty_id">Специальность</label>
            <select id="specialty_id" name="specialty_id" required>
                <option value="">Выберите специальность</option>
                <?php foreach ($specialties as $item): ?>
                    <option value="<?= (int) $item['id'] ?>"<?= (int) $item['id'] === $specialtyId ? ' selected' : '' ?>>
                        <?= $escape($item['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Выбрать специальность</button>
        </form>

        <?php if ($specialty !== null): ?>
            <?php if ($doctors === []): ?>
                <p>По этой специальности пока нет врачей.</p>
            <?php else: ?>
                <form method="get" action="/patient/schedule">
                    <input type="hidden" name="specialty_id" value="<?= (int) $specialtyId ?>">
                    <label for="doctor_id">Врач</label>
                    <select id="doctor_id" name="doctor_id" required>
                        <option value="">Выберите врача</option>
                        <?php foreach ($doctors as $item): ?>
                            <option value="<?= (int) $item['id'] ?>"<?= (int) $item['id'] === $doctorId ? ' selected' : '' ?>>
                                <?= $escape($item['full_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">Показать расписание</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($doctor !== null): ?>
            <h2><?= $escape($doctor) ?></h2>
            <p><?= $escape($specialty) ?></p>
            <?php if ($slots === []): ?>
                <p>У этого врача пока нет свободного времени</p>
            <?php else: ?>
                <h3>Время приёма по Москве</h3>
                <ul class="appointment-times">
                    <?php foreach ($slots as $slot): ?>
                        <?php $start = new DateTimeImmutable($slot['starts_at'], $zone); ?>
                        <li>
                            <form method="post" action="/patient/schedule">
                                <input type="hidden" name="appointment_slot_id" value="<?= (int) $slot['id'] ?>">
                                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                <time id="slot-<?= (int) $slot['id'] ?>" datetime="<?= $start->format(DATE_ATOM) ?>"><?= $start->format('d.m.Y H:i') ?></time>
                                <button type="submit" aria-describedby="slot-<?= (int) $slot['id'] ?>">Записаться</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>
</html>
