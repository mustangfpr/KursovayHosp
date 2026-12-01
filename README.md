# Поликлиника

Курсовой проект на PHP 8.4 / Apache и MySQL 8.4 с архитектурой MVC.
PHP подключается к базе через mysqli.
Нужен запущенный Docker Desktop с Docker Compose.

## Запуск

В каталоге `KursovayHosp`:

```sh
cp .env.example .env
docker compose up -d --build --wait
```

Откройте http://localhost:8080. Пароли в `.env.example` предназначены для
локальной разработки; `.env` не попадает в Git. Копирование нужно только при
первом запуске. MySQL доступен внутри сети Compose под именем `db`.

## База врачей и расписание

При запуске с пустым томом MySQL выполняет скрипты из `database/init/`.
Они создают таблицы `specialties`, `doctors` и `appointment_slots`.
В учебном расписании пять вымышленных врачей трёх специальностей.
Приёмы распределены по двум неделям после заполнения, время московское.

Если том уже существует, примените те же скрипты из каталога проекта:

```sh
cat database/init/01-schema.sql database/init/02-demo-data.sql |
  docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql --default-character-set=utf8mb4 --user="$MYSQL_USER" "$MYSQL_DATABASE"'
```

Команда сохраняет том, а повторный запуск сохраняет исходное расписание.

## Вход

MySQL автоматически создаёт таблицу `users` и две учебные учётные записи
при первом запуске с пустым томом. Для существующей базы выполните:

```sh
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql --default-character-set=utf8mb4 --user="$MYSQL_USER" "$MYSQL_DATABASE"' < database/init/03-users.sql
```

Скрипт можно выполнять повторно. Он сохраняет существующих пользователей
и не меняет расписание.

Форма входа доступна по адресу http://localhost:8080/login.

| Роль | Логин | Пароль |
| --- | --- | --- |
| Пациент | `patient_demo` | `PatientDemo2026!` |
| Сотрудник регистратуры | `reception_demo` | `ReceptionDemo2026!` |

Эти учётные записи предназначены для локальной проверки.

## Запись на приём

На пустом томе таблица `appointments` создаётся автоматически после
`users` и `appointment_slots`. Для уже запущенной базы выполните:

```sh
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql --default-character-set=utf8mb4 --user="$MYSQL_USER" "$MYSQL_DATABASE"' < database/init/04-appointments.sql
```

Команда сохраняет существующий том, пользователей и расписание, и её
можно выполнять повторно. В кабинете пациента откройте «Расписание врачей»,
выберите специальность и врача, затем нажмите «Записаться» рядом со временем.
В расписании регистратуры отображается статус каждого ближайшего времени.

## Проверка

```sh
curl --fail http://localhost:8080/
docker compose exec -T app php scripts/check-db.php
```

Вторая команда использует подключение приложения и должна вывести
`MySQL: SELECT 1 = 1 (mysqli)`.

## Остановка

```sh
docker compose down
```

Данные БД сохраняются в именованном томе `mysql_data` (Compose добавляет
префикс проекта). Не добавляйте `-v`, если хотите сохранить данные.

## Структура

- `public/` — точка входа и CSS; корневой каталог Apache.
- `app/Controllers/`, `app/Models/`, `app/Views/` — слои MVC.
- `app/Core/Database.php` — подключение mysqli с кодировкой utf8mb4.
- `config/` — настройки из переменных окружения.
- `docker/` — конфигурация Apache; `scripts/` — проверка БД.
