# Развёртывание проекта на другом компьютере

Проект состоит из двух частей и базы данных:

| Часть | Папка | Технологии |
|---|---|---|
| Бэкенд (API) | `learning-system` | PHP 8.2+, Laravel 11, PostgreSQL, PHPWord |
| Фронтенд (интерфейс) | `learning-system-frontend` | Vue 3, Vite, Pinia, Vue Router, Tailwind CSS |
| База данных | — | PostgreSQL (обязательно, см. ниже) |

---

## 1. Что установить на новом компьютере

| Компонент | Версия | Обязательно |
|---|---|---|
| PHP | 8.2 или новее | да |
| Composer | 2.x | да |
| Node.js + npm | 20 или новее | да |
| PostgreSQL | 15 или новее | да |

### Расширения PHP

Нужны: `pdo_pgsql`, `zip`, `mbstring`, `openssl`, `curl`, `fileinfo`, `ctype`, `dom`, `tokenizer`, `xml`, `bcmath`.

Особенно важны два:

- **`pdo_pgsql`** — без него нет связи с базой. Драйверов `pdo_sqlite` и `pdo_mysql` в проекте нет, работает **только PostgreSQL**.
- **`zip`** — используется для выгрузки сотрудников/организаций/уведомлений в Excel и для генерации договоров в `.docx`.

Проверка: `php -m` — команда выведет список включённых расширений.

На Windows расширения включаются в `php.ini` строками вида `extension=pdo_pgsql`, после чего нужно перезапустить терминал.

---

## 2. Перенести файлы

Скопировать обе папки: `learning-system` и `learning-system-frontend`.

**Не копируйте** (пересоздаётся на месте):

- `learning-system/vendor` и `learning-system-frontend/node_modules` — зависят от ОС, ставятся заново;
- `learning-system/storage/logs/*` — журналы;
- `learning-system/bootstrap/cache/*.php` — кэш фреймворка.

**Обязательно скопируйте** `learning-system/storage/templates/contract_template.docx` — это шаблон договоров, без него генерация договоров падает с ошибкой.

---

## 3. База данных

Создать пустую базу:

```sql
CREATE DATABASE education_system ENCODING 'UTF8';
```

### Вариант А — перенести данные вместе с базой (рекомендуется)

На старом компьютере:

```bash
pg_dump -h 127.0.0.1 -U postgres -d education_system -F c -f education_system.dump
```

На новом:

```bash
pg_restore -h 127.0.0.1 -U postgres -d education_system education_system.dump
```

Вместо `-F c` можно сделать обычный SQL-дамп (`pg_dump ... -f dump.sql`), тогда на новом компьютере он разворачивается так: `psql -U postgres -d education_system -f dump.sql`.

Вместе с данными переносятся пользователи и их пароли (хранятся хешем), поэтому вход останется прежним.

### Вариант Б — пустая база

```bash
php artisan migrate
```

Учтите: `php artisan migrate --seed` на чистой базе **упадёт** — см. раздел «Известные грабли».

---

## 4. Бэкенд

```bash
cd learning-system
composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
```

Затем **обязательно** поправить `.env` — вот эти строки:

```ini
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=education_system
DB_USERNAME=postgres
DB_PASSWORD=ваш_пароль
```

> Внимание: в `.env.example` стоит `DB_CONNECTION=sqlite`, и параметры PostgreSQL закомментированы. Если оставить как есть — проект не заработает: драйвера sqlite в PHP нет.

Дальше:

```bash
php artisan storage:link      # ссылка public/storage → storage/app/public (файлы договоров)
php artisan migrate           # только если база пустая
php artisan serve --host=127.0.0.1 --port=8000
```

Проверка, что API жив: запрос `GET http://127.0.0.1:8000/api/user` должен вернуть `401`, а `POST /api/login` с пустым телом — `422`. Это значит, что сервер работает и защита включена.

---

## 5. Фронтенд

```bash
cd learning-system-frontend
npm install
npm run dev
```

Открыть в браузере: **http://localhost:5173**

> Адрес API зашит в `src/api/client.js` (строка 4): `http://127.0.0.1:8000/api`. Если API окажется на другом хосте или порту — править там.

---

## 6. Если открывать с других компьютеров в сети

1. **Бэкенд** слушать на всех интерфейсах: `php artisan serve --host=0.0.0.0 --port=8000`
2. **Фронтенд**: `npm run dev -- --host` (dev) либо `npm run build` и раздача статики любым веб-сервером
3. **CORS** — в `learning-system/config/cors.php` добавить адрес фронтенда в `allowed_origins`. Сейчас там только `http://localhost:5173` и `http://127.0.0.1:5173`; с другого адреса браузер запросы заблокирует
4. **`client.js`** — заменить `127.0.0.1` на IP или имя сервера
5. **Брандмауэр Windows** — разрешить входящие на порты 5173 и 8000

---

## 7. Боевой режим (не для разработки)

Фронтенд собрать в статику:

```bash
npm run build          # результат в папке dist/
```

Бэкенд — в `.env`:

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://ваш-домен
```

и затем:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force
```

Корень веб-сервера (nginx/apache) должен указывать на папку `public`, а не на корень проекта. `APP_DEBUG=false` в боевом режиме обязателен — иначе наружу уходят подробности ошибок и данные конфигурации.

---

## 8. Вход в систему

Логин администратора — `admin` (роль `admin`). Пароль при переносе дампа сохраняется. Если база создаётся с нуля, пользователя нужно создать вручную — см. пункт 2 ниже.

---

## Известные грабли

Проверено на текущей версии проекта:

1. **`.env.example` указывает на sqlite.** Нужно `pgsql`, иначе приложение не подключится к базе.
2. **`php artisan migrate --seed` падает на чистой базе.** В таблице `users` колонка `login` объявлена как `NOT NULL` (уникальная), а сидер `DatabaseSeeder` вместе с `UserFactory` её не заполняет — получается ошибка нарушения ограничения. Варианты: переносить дамп с данными (пункт 3А) или создать администратора вручную, например через `php artisan tinker`.
3. **Только PostgreSQL.** Расширений `pdo_sqlite` и `pdo_mysql` в PHP нет; файл `database/database.sqlite` в проекте — неиспользуемый остаток.
4. **`public/storage` — это junction (симlink).** После переноса папки он указывает на старый путь и файлы договоров перестают открываться. Лечится пересозданием: удалить и выполнить `php artisan storage:link`. На Windows удалять именно командой `rmdir public\storage` — обычное удаление через проводник junction не убирает.
5. **Проекты не под git.** Переносить можно только копированием целиком; истории изменений и возможности откатиться нет. Стоит завести репозитории.
6. **Даты и телефоны в выгрузках Excel** идут текстом (телефоны — чтобы не потерять ведущую 8). Если нужна сортировка по датам как по датам, потребуется отдельная доработка.

---

## Шпаргалка: всё подряд

```bash
# 1. База (если переносите данные)
pg_restore -h 127.0.0.1 -U postgres -d education_system education_system.dump

# 2. Бэкенд
cd learning-system
composer install
cp .env.example .env
#   → отредактировать .env: DB_CONNECTION=pgsql и параметры подключения
php artisan key:generate
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8000

# 3. Фронтенд (во втором терминале)
cd learning-system-frontend
npm install
npm run dev

# 4. Открыть http://localhost:5173
```
