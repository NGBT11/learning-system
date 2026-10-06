# Бэкенд: API системы учёта обучения

REST API на Laravel 11. Полное описание проекта — в [корневом README](../README.md),
подробная инструкция по развёртыванию — в [SETUP.md](SETUP.md).

## Запуск

```bash
composer install
cp .env.example .env          # Windows: copy .env.example .env
#   → в .env указать DB_CONNECTION=pgsql и параметры подключения к PostgreSQL
php artisan key:generate
php artisan storage:link      # ссылка public/storage для файлов договоров
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

Проверка, что API отвечает: `GET /api/user` → `401`, `POST /api/login` с пустым телом → `422`.

## Что внутри

| Путь | Назначение |
|---|---|
| `app/Http/Controllers/Api/` | Контроллеры API, включая выгрузку в Excel |
| `app/Models/` | Organization, Employee, Education, Program, Group, TrainingRecord, Contract |
| `app/Services/XlsxWriterService.php` | Генерация `.xlsx` без внешних библиотек (OOXML через ZipArchive) |
| `app/Services/ContractGenerationService.php` | Договоры `.docx` по шаблону `storage/templates/contract_template.docx` |
| `app/Observers/TrainingRecordObserver.php` | Расчёт даты следующего обучения |
| `app/Support/ExportFormatter.php` | Оформление выгрузок: прочерк вместо пустого, даты `ДД.ММ.ГГГГ` |
| `routes/api.php` | Все маршруты API |

## Полезные команды

```bash
php artisan route:list --except-vendor   # список маршрутов
php artisan migrate:status               # состояние миграций
php artisan test                         # тесты (в tests/ лежат заготовки)
```

## Требования

PHP 8.2+ с расширениями `pdo_pgsql` и `zip`, Composer 2, PostgreSQL.
Работает только на PostgreSQL — драйверов sqlite и mysql в PHP нет.
