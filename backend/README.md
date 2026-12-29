# Laravel API

Laravel обслуживает HTTP API, импорт, расчёты и консольные задачи проекта. Клиент React разрабатывается в соседнем каталоге `frontend/`.

## Локальный запуск

Нужны PHP с расширением [PDO_PGSQL](https://www.php.net/manual/en/ref.pdo-pgsql.php), Composer и доступный сервер PostgreSQL. Создайте рабочую базу `moex` и роль с правом выполнять миграции в этой базе или используйте уже выделенные базу и роль.

Из каталога `backend/` выполните `composer install`. При первом запуске скопируйте `.env.example` в `.env` и укажите фактические параметры PostgreSQL в `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` и `DB_PASSWORD`. Для новой конфигурации с пустым `APP_KEY` выполните `php artisan key:generate`.

```powershell
php artisan migrate
php artisan serve
```

[http://127.0.0.1:8000/up](http://127.0.0.1:8000/up) возвращает `{"status":"up"}`, когда Laravel загрузился. Для проверки подключения и миграций выполните `php artisan migrate:status`.

## Тесты

```powershell
composer test
```

Для тестов, которые обращаются к базе, выделите отдельную базу PostgreSQL `moex_test` и настройте данные подключения в локальном `.env.testing`. PHPUnit задаёт имя тестовой базы и отключает `DB_URL`. Текущие HTTP-тесты проверяют ответы без подключения к базе. [Окружение тестов Laravel](https://laravel.com/docs/13.x/testing#environment).
