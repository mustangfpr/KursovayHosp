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

Страницы расписания, запись к врачу и роли будут добавлены следующими этапами.
