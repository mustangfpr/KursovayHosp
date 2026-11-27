# Поликлиника

Первый этап курсовой: основа MVC на PHP 8.4 / Apache, MySQL 8.4 и mysqli.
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

Запись к врачу, расписание и роли будут добавлены следующими этапами.
