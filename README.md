# Auth API на чистом PHP

JSON API: регистрация, вход, выход, просмотр и изменение профиля, смена пароля.
PHP 8.5-FPM (совместимость с PHP 8.2+), без фреймворков и ORM, аутентификация на cookie-сессиях PHP.

## Запуск

```bash
docker compose up -d --build
```

React-кабинет открывается на `http://localhost:8080`. Значения по умолчанию можно переопределить в `.env` (см. `.env.example`).

При выходе открытые вкладки кабинета в том же браузере сразу показывают форму входа без перезагрузки и запроса `GET /api/me`. Уведомление передаётся через общее хранилище браузера. При загрузке кабинет запрашивает профиль только при наличии локальной отметки о входе. Если сессия истекла, ответ `401` удаляет отметку.

Nginx обслуживает React и передаёт /api/ в PHP-FPM. Миграции применяются при запуске app после готовности MySQL. Для сборки на минимальной версии выполните `PHP_VERSION=8.2 docker compose up -d --build`.

Без Docker: PHP 8.2+ с `pdo_mysql` и `mbstring`, MySQL 8, `composer install --no-autoloader`,
document root — `public/`, переменные окружения `DB_*` из `.env.example`.

## Эндпоинты

| Метод | Путь                      | Описание                         | Защита                 |
|-------|---------------------------|----------------------------------|------------------------|
| GET   | `/api/csrf`               | CSRF-токен                       | —                      |
| GET   | `/api/forms/{form}/token` | Токен формы (`register`, `login`, `profile`, `password`) | — |
| POST  | `/api/register`           | Регистрация (сразу авторизует)   | CSRF, форма            |
| POST  | `/api/login`              | Вход                             | CSRF, форма            |
| POST  | `/api/logout`             | Выход                            | CSRF                   |
| GET   | `/api/me`                 | Профиль                          | сессия                 |
| PATCH | `/api/me`                 | Изменить `name` и/или `email`    | сессия, CSRF, форма    |
| PATCH | `/api/me/password`        | Сменить пароль                   | сессия, CSRF, форма    |

Формат ответов: успех — `{"data": ...}`, ошибка — `{"error": {"message": "...", "fields": {...}}}`.

### Как клиенту отправить форму

1. `GET /api/csrf` → `csrf_token`; передавать в заголовке `X-CSRF-Token` во всех POST/PATCH.
2. Ответ токена формы также содержит `csrf_token`: кабинет получает оба токена одним запросом в начале ввода. Для выхода доступен отдельный `GET /api/csrf`. `GET /api/forms/login/token` при показе формы → `form_token`.
3. Отправить форму не раньше чем через 2 секунды, `form_token` положить в тело.
   До 16 токенов живут независимо в одной сессии, при переполнении вытесняется самый старый. При входе и смене пароля запросите новый CSRF. Токен одноразовый: после любой отправки (в том числе с ошибкой) нужно запросить новый.

```bash
B=http://localhost:8080; J=cookies.txt
CSRF=$(curl -s -c $J -b $J $B/api/csrf | sed -E 's/.*"csrf_token":"([^"]+)".*/\1/')
FT=$(curl -s -c $J -b $J $B/api/forms/register/token | sed -E 's/.*"form_token":"([^"]+)".*/\1/')
sleep 2
curl -s -c $J -b $J -X POST $B/api/register \
  -H 'Content-Type: application/json' -H "X-CSRF-Token: $CSRF" \
  -d "{\"email\":\"ivan@example.com\",\"name\":\"Ivan\",\"password\":\"Secret1!x\",\"form_token\":\"$FT\"}"
curl -s -c $J -b $J $B/api/me
```

Поля запросов:
- register: `email`, `name`, `password`
- login: `email`, `password`
- PATCH `/api/me`: `name`, `email`; при смене email обязателен `current_password`
- PATCH `/api/me/password`: `current_password`, `new_password`

Требования к паролю (регистрация и смена): не меньше 8 символов, заглавная и строчная буквы, цифра, спецсимвол.

После успешного `PATCH /api/me` поле `data` содержит профиль, а `next_token` — следующий `form_token`, `min_delay` и `expires_in` для формы профиля. При следующем сохранении клиент отправляет этот токен с текущим CSRF. После истечения срока или отклонённого сохранения клиент запрашивает новый токен обычным способом.

## Безопасность

**SQL-инъекции.** Все запросы с данными идут через prepared statements, эмуляция плейсхолдеров выключена
(`ATTR_EMULATE_PREPARES = false`). Без параметров выполняется только SQL из файлов миграций.

**CSRF.** Токен хранится в сессии, клиент присылает его в заголовке `X-CSRF-Token`, сравнение через `hash_equals`.
Дополнительно: cookie `SameSite=Strict`, тело принимается только как `application/json`.
Простая HTML-форма с чужого сайта не может отправить ни такой Content-Type, ни такой заголовок.

**XSS.** Ответы только `application/json`, JSON кодируется с `JSON_HEX_TAG|AMP|APOS|QUOT`,
`X-Content-Type-Options: nosniff`, CSP `default-src 'none'`. Имя проходит строгую проверку по набору символов.

**Пароли.** Хешируются Argon2id (если недоступен, то bcrypt) через `password_hash`. Максимум 128 символов, чтобы не нагружать хеширование.

**Сессии.** Cookie `HttpOnly`, `SameSite=Strict`, `Secure` (через `SESSION_SECURE=1` на HTTPS), `use_strict_mode`.
ID сессии меняется при входе, регистрации и смене пароля. Сессия истекает после 30 минут бездействия.
При смене пароля все остальные сессии пользователя отзываются (`users.session_version`).

**Перебор и перечисление аккаунтов.** Для «нет такого email» и «неверный пароль» возвращается одно и то же сообщение.
Время ответа выравнивается холостым хешированием. После 5 неудачных попыток вход в аккаунт закрывается на 15 минут.

**Заголовки.** CSP, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `COOP/CORP`, `Cache-Control: no-store`,
HSTS на HTTPS. `X-Powered-By` и версия Nginx скрыты.

**Прочее.** Тело запроса ограничено 64 КБ, глубина JSON — 16. Ошибки уходят в лог, клиент видит только общее сообщение.

### Защита форм (регистрация, вход, изменение данных)

1. **Лимит отправок** (`RateLimiter`, хранится в БД). Ограничение на каждую форму: для гостя по IP, для авторизованного
   по аккаунту. При превышении — `429` с `Retry-After`.
2. **Одноразовый токен формы с тайм-ловушкой** (`FormGuard`). Без токена из `/api/forms/{form}/token` форма не принимается:
   так отсекаются боты, которые шлют POST напрямую. Отправка быстрее 2 секунд после выдачи токена отклоняется,
   как и устаревший (возрастом от 5 минут) или повторно использованный токен.
3. **Блокировка подбора пароля по email.** Работает отдельно от лимита по IP, поэтому смена IP не помогает.
4. **Подтверждение текущим паролем** при смене email и пароля: украденной сессии недостаточно, чтобы угнать аккаунт.

Лимиты настраиваются в `config/app.php`.

## Архитектура и паттерны

```
public/index.php         единственная точка входа (Front Controller)
bootstrap.php            автозагрузчик + конфиг + контейнер
migrate.php              накат migrations/*.sql
config/                  настройки, маршруты, регистрация сервисов
src/
  Autoloader.php         свой PSR-4 автозагрузчик
  Container.php          DI-контейнер (PSR-11)
  Http/                  Request, JsonResponse, Session, Kernel, исключения
  Http/Middleware/       цепочка middleware и сами middleware
  Routing/               роутер с параметрами пути, 404/405
  Controller/            тонкие контроллеры: валидация → сервис → ответ
  Service/               бизнес-логика (AuthService, ProfileService)
  Repository/            доступ к таблице users
  Entity/                User — неизменяемая сущность
  Database/              обёртка над PDO и мигратор
  Security/              CSRF, токены форм, rate limiter, хеширование
  Validation/            валидаторы форм
```

| Паттерн | Где | Зачем |
|---|---|---|
| Front Controller | `public/index.php` | Все запросы проходят через одну точку |
| Dependency Injection + Container | `Container`, `config/container.php` | Зависимости приходят через конструктор, связи описаны явно в одном месте |
| Middleware (Chain of Responsibility) | `Http/Middleware` | Сквозные задачи (заголовки, ошибки, JSON, CSRF, авторизация, защита форм) отделены от контроллеров и подключаются к маршрутам |
| Repository | `UserRepository` | SQL изолирован от бизнес-логики |
| Service Layer | `AuthService`, `ProfileService` | Логика не зависит от HTTP, контроллеры остаются тонкими |
| Template Method | `Validation\Validator` | Общий цикл валидации, правила задаёт наследник |
| Value Object / Entity | `Entity\User` (`readonly`) | Пользователь с типизированными полями вместо массивов |

Composer используется только для `psr/container`. Его автозагрузчик не подключается: интерфейс загружает свой `Autoloader`.
