# Анализ MOEX — бэкенд

Laravel JSON API с локальной базой SQLite. Клиент находится в соседнем каталоге frontend.

## Запуск

Для чистой копии из каталога backend выполните composer setup. Для запуска локального сервера выполните php artisan serve. Проверка доступности API: GET /api/v1/health. Тесты запускаются командой php artisan test.

Модули импорта описаны в [каталоге источников](parsers/docs/moex-data-sources.md) и [схеме таблиц](parsers/docs/database-schema.md).
