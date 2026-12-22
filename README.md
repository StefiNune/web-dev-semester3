# web-dev-semester3

лабораторные работы по серверной веб-разработке
Акобян Нуне Акобовна 251-321

## Laravel — домашнее задание № 1 (lr3)

Проект находится в каталоге `laravel`. Для запуска нужна работающая Docker Desktop.

При первом запуске из корня репозитория в PowerShell:

```powershell
if (-not (Test-Path laravel/.env)) { Copy-Item laravel/.env.example laravel/.env }
docker compose build
docker compose run --rm app composer install --no-interaction
docker compose run --rm app php artisan key:generate
docker compose run --rm app touch database/database.sqlite
docker compose run --rm app php artisan migrate --seed
docker compose up -d
```

При следующих запусках достаточно `docker compose up -d`.

Страница проекта: http://127.0.0.1:8001/.

## Авторизация (лабораторная работа № 6)

- Регистрация — `/signin`.
- Вход — `/login`.
- После входа доступны формы создания, редактирования и удаления статей и комментариев.
- Веб-аутентификация использует сессию Laravel и middleware `auth:sanctum`. При входе создаётся токен Sanctum, при выходе удаляется токен текущей сессии, аннулируется сессия и обновляется CSRF-токен.
- Проверка тестов: `docker compose exec app php artisan test`.

## Роли и политики (лабораторная работа № 7)

- Читатель может просматривать новости и добавлять комментарии. Новые аккаунты автоматически получают эту роль.
- Модератор может создавать, редактировать и удалять статьи и комментарии. Глобальный шлюз `Gate::before` разрешает ему любые действия.
- Для создания учебного модератора при настройке проекта задайте `MODERATOR_EMAIL` и `MODERATOR_PASSWORD` в локальном `laravel/.env`, затем выполните `docker compose exec app php artisan migrate --seed`.
- Вход — `/login`. Пароль модератора хранится в локальном окружении и хешируется при записи в БД.

## Домашнее задание № 4 — авторство комментариев

Для обновления существующей базы выполните `docker compose exec app php artisan migrate`.

- При добавлении комментария сервер сохраняет идентификатор пользователя в `comments.user_id` и его имя на момент публикации в `author`.
- Читатель может просматривать новости, добавлять комментарии, редактировать и удалять свои. Политика `CommentPolicy` проверяет идентификатор автора. Модератор получает доступ через `Gate::before`.
- У старых комментариев без привязки к аккаунту остаётся исходная подпись. Управлять ими может только модератор.
- Для проверки войдите как читатель, откройте статью и оставьте комментарий. Откройте ту же статью под другим аккаунтом читателя. Кнопки управления первым комментарием будут скрыты, а запрос к форме редактирования вернёт 403.

## Лабораторная работа № 8 — уведомления модераторам

После сохранения статьи `ArticleController::store` отправляет каждому модератору отдельное письмо через `Mail::to(...)->send(...)`. Класс `App\Mail\ArticleCreated` передаёт статью в шаблон `resources/views/emails/article-created.blade.php`. При ошибке SMTP статья остаётся в базе, а на странице появляется предупреждение. Изменение статьи не вызывает повторную отправку.

### Показ на локальном компьютере

В `laravel/.env` задайте следующие значения для локального SMTP-сервера Mailpit.

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS=test@mospolytech.ru
MAIL_FROM_NAME="${APP_NAME}"
```

1. Запустите `docker compose up -d` и `docker compose exec app php artisan config:clear`.
2. Войдите на [сайт](http://127.0.0.1:8001/login) под модератором, нажмите «Создать новость» и сохраните статью.
3. Откройте [входящие Mailpit](http://127.0.0.1:8025/), выберите письмо с названием статьи и перейдите по ссылке «Открыть статью». Письма остаются на этом компьютере.

### Отправка через Mail.ru

Настройки SMTP приведены в `laravel/.env.example`. В локальном `laravel/.env` укажите `MAIL_HOST=smtp.mail.ru`, `MAIL_PORT=465`, `MAIL_ENCRYPTION=ssl`. В `MAIL_USERNAME` впишите адрес ящика, в `MAIL_PASSWORD` — пароль приложения, созданный в аккаунте Mail.ru. В `MAIL_FROM_ADDRESS` укажите разрешённый адрес отправителя. Не публикуйте файл с паролем.

Получатели берутся из поля `email` пользователей с ролью модератора. Для существующей базы замените учебный адрес модератора на действующий в таблице `users`. Переменная `MODERATOR_EMAIL` используется при заполнении базы. После изменения настроек выполните `docker compose exec app php artisan config:clear`. Для открытия статьи с другого устройства сайт должен быть доступен по адресу из письма.

## Лабораторная работа № 9 — модерация комментариев

Для обновления проекта запустите `docker compose up -d` и `docker compose exec app php artisan migrate`. Миграция сохраняет видимость ранее опубликованных комментариев.

1. Войдите как читатель и оставьте два комментария под статьёй. После отправки появится сообщение «Комментарий ожидает модерации». Счётчик пока не изменится.
2. Войдите как модератор и откройте [Модерацию](http://127.0.0.1:8001/moderation/comments) в верхнем меню. Примите один комментарий и отклоните второй.
3. Откройте статью без авторизации. Будет виден только принятый комментарий. После редактирования он снова отправится на проверку.

Поле `comments.is_approved` хранит решение модератора. Значение `NULL` означает ожидание, `true` — публикацию, `false` — отказ. Отклонённые записи остаются в базе. Маршруты очереди защищены проверками `auth:sanctum` и `can:moderate`. Повторное решение по проверенному комментарию возвращает HTTP 409.

Тесты модерации запускаются командой `docker compose exec app php artisan test --filter CommentModerationTest`.

## Лабораторная работа № 10 — отправка писем через очередь

В этой ветке после сохранения статьи `ArticleController::store` ставит в очередь отдельное задание `VeryLongJob` для каждого модератора. Задание получает идентификаторы статьи и получателя. В методе `handle` оно проверяет, что статья существует и пользователь по-прежнему модератор, затем отправляет письмо через SMTP.

### Запуск

В локальном `laravel/.env` задайте `QUEUE_CONNECTION=database` и настройте SMTP по инструкции ЛР № 8. Для проверки без внешней отправки используйте Mailpit. Миграция таблицы `jobs` уже создана командой `php artisan queue:table`. Выполните в корне настроенного проекта:

```powershell
docker compose up -d app mailpit
docker compose exec app php artisan config:clear
docker compose exec app php artisan migrate
docker compose up -d worker
```

Сервис `worker` запускает `php artisan queue:work database`. При ошибке SMTP обработчик повторяет попытку через 30 секунд, всего до трёх попыток. После изменения кода или настроек почты перезапустите его командой `docker compose restart worker`.

### Демонстрация

1. Остановите обработчик командой `docker compose stop worker`.
2. Войдите под модератором и создайте статью. Сайт откроет её сразу.
3. Проверьте размер очереди командой `docker compose exec app php artisan queue:monitor database:default`.
4. Выполните `docker compose start worker`, затем `docker compose logs --tail 10 worker`. В журнале будут видны запуск задания и отметка DONE.
5. Проверьте письмо и повторите проверку размера очереди. Список неудачных заданий показывает `docker compose exec app php artisan queue:failed`.

Перед переходом на предыдущие ветки остановите обработчик командой `docker compose stop worker`.

## Лабораторная работа № 11 — уведомления без перезагрузки

После сохранения статьи `ArticleController::store` вызывает `NewArticleEvent`. Интерфейс `ShouldBroadcast` передаёт событие в очередь. Метод `broadcastOn()` выбирает публичный канал `articles`, а `broadcastWith()` передаёт только идентификатор и название статьи. Laravel Echo и Pusher JS подписываются на этот канал. Компонент `resources/js/components/App.vue` показывает посетителю ссылку на статью. Оповещение доступно и гостям.

### Показ на настроенном компьютере

Выполните `docker compose up -d`. Оставьте [страницу «О нас»](http://127.0.0.1:8001/about) открытой. Во второй вкладке войдите как модератор и создайте новость. В первой вкладке без перезагрузки появится уведомление. Нажмите на название, чтобы перейти к статье. Команда `docker compose logs --tail 10 worker` покажет обработку события.

### Первичная настройка

Для обеих конфигураций в `laravel/.env` нужны `QUEUE_CONNECTION=database`, `BROADCAST_DRIVER=pusher` и `PUSHER_APP_CLUSTER=eu`. Переменные VITE берутся из `.env.example`. Секрет приложения нельзя передавать в VITE.

**Облачный Pusher Channels.** Скопируйте из приложения Pusher в кластере eu значения `PUSHER_APP_ID`, `PUSHER_APP_KEY` и `PUSHER_APP_SECRET`. Оставьте `PUSHER_HOST` и `VITE_PUSHER_HOST` пустыми. Используйте `PUSHER_SCHEME=https` и `PUSHER_PORT=443`. Контейнер soketi в этом режиме не требуется.

**Локальный показ без облачной учётной записи.** В Docker работает совместимый с Pusher сервер Soketi. Задайте в `laravel/.env` собственные локальные значения `PUSHER_APP_ID`, `PUSHER_APP_KEY` и `PUSHER_APP_SECRET`. Скопируйте эти три значения соответственно в `SOKETI_DEFAULT_APP_ID`, `SOKETI_DEFAULT_APP_KEY` и `SOKETI_DEFAULT_APP_SECRET` в отдельном файле `laravel/.env.soketi`. Храните оба файла только локально. Дополнительно задайте в `laravel/.env` следующие параметры.

```dotenv
PUSHER_HOST=soketi
PUSHER_PORT=6001
PUSHER_SCHEME=http
VITE_PUSHER_HOST=127.0.0.1
VITE_PUSHER_PORT=6001
VITE_PUSHER_SCHEME=http
```

Команды из корня проекта после настройки базы и окружения:

```powershell
docker compose up -d app soketi
docker compose exec app composer install
docker compose exec app php artisan config:clear
docker compose exec app php artisan migrate
docker compose up -d worker
docker compose restart worker
npm.cmd --prefix laravel ci
npm.cmd --prefix laravel run build
```

Для автоматической пересборки при разработке запустите в отдельном терминале `npm.cmd --prefix laravel run watch`. После смены настроек VITE заново соберите фронтенд и обновите открытые страницы. Перед переходом на предыдущую ветку остановите watch через Ctrl+C и выполните `docker compose stop worker soketi`.

## Лабораторная работа № 12 — уведомления читателей

Для обновления настроенного проекта с ЛР № 11 выполните `docker compose exec app php artisan migrate`. Команда создаст таблицу `notifications`.

- В `ArticleController::store` статья и уведомления сохраняются в одной транзакции. Получатели — пользователи с ролью читателя, кроме пользователя текущей сессии. Учитывается именно текущая сессия, поэтому вход читателя на другом устройстве не исключает его из рассылки.
- `Notification::send` вызывает `ArticlePublished`. Метод `via` задаёт канал `database`, а `toDatabase` сохраняет идентификатор и заголовок статьи.
- В меню читателя шаблон `layouts/notifications.blade.php` показывает непрочитанные записи и их количество на момент загрузки страницы.
- Нажатие на заголовок отправляет POST с CSRF-токеном. Метод `ArticleNotificationController::open` ищет уведомление у текущего читателя, вызывает `markAsRead()` и открывает статью. При удалении статьи связанные уведомления удаляются.

### Проверка

Зарегистрируйте читателя до публикации и выйдите из аккаунта. Под модератором создайте две статьи. Войдите как читатель, раскройте «Уведомления» и выберите заголовок. Откроется соответствующая статья, а количество непрочитанных записей уменьшится на одну. Уведомления о более ранних публикациях не добавляются задним числом.

Тесты запускаются командой `docker compose exec app php artisan test --filter ArticleNotificationTest`.

## Лабораторная работа № 13 — кэширование новостей и комментариев

Для обновления настроенного проекта с ЛР № 12 задайте `CACHE_DRIVER=database` в `laravel/.env`. Миграция уже создана командой `php artisan cache:table`. Из корня проекта выполните:

```powershell
docker compose up -d app
docker compose exec app php artisan config:clear
docker compose exec app php artisan migrate
docker compose up -d worker
docker compose restart worker
```

- `ArticleController::index` сохраняет каждую страницу на 10 минут через `Cache::remember`. Ключ содержит номер страницы. Данные общие для главной и раздела новостей, ссылки формируются с учётом текущего адреса.
- После публикации `store` вызывает `ArticleCache::forgetPages()`. Метод удаляет ключи всех страниц через `Cache::forget`, сохраняя кэш отдельных статей.
- `show` получает статью и одобренные комментарии через `Cache::rememberForever`. После одобрения, редактирования или удаления опубликованного комментария приложение сбрасывает кэш статьи и страниц списка со счётчиками. Новые комментарии до одобрения не влияют на публичные данные.
- При изменении и удалении статьи `Cache::flush()` очищает весь кэш приложения. Для учебного проекта используется собственная таблица кэша. Меню, права пользователя и личные уведомления формируются на каждом запросе.

### Проверка

Откройте главную, вторую страницу и статью. Для просмотра ключей выполните в PowerShell:

```powershell
docker compose exec app php artisan tinker --execute='dump(DB::table("cache")->where("key","like","%articles.%")->pluck("key"));'
```

Для проверки срока хранения, пагинации и сброса кэша без изменения данных сайта выполните `docker compose exec app php artisan test --filter ArticleCacheTest`.

## Лабораторная работа № 14 — статистика за день

Для обновления настроенного проекта с ЛР № 13 выполните `docker compose exec app php artisan migrate`. Параметры SMTP и адреса модераторов используются те же, что в ЛР № 8.

1. Откройте несколько статей. Посредник `RecordArticleView` сохраняет URL без параметров запроса в таблице `article_views` после успешного GET-запроса по адресу `/articles/{article}` или `/galery/{article}`. Повторные просмотры учитываются, в том числе при попадании в кэш.
2. Добавьте комментарий. Отчёт учитывает все сохранённые комментарии, созданные сегодня, независимо от статуса модерации. Границы дня определяются часовым поясом приложения.
3. Проверьте расписание командой `docker compose exec app php artisan schedule:list`.
4. Выполните `docker compose exec app php artisan schedule:run` один раз. Команда `statistics:send` отправит каждому модератору отдельное письмо «Статистика сайта за ДД.ММ.ГГГГ». При использовании локального SMTP проверьте [Mailpit](http://127.0.0.1:8025/).
5. Для демонстрации непрерывного запуска используйте `docker compose exec app php artisan schedule:work`. Пока процесс работает, отчёт отправляется каждую минуту. Остановите его сочетанием Ctrl+C. Сервис очереди worker из ЛР № 10 работает отдельно.

Тесты с имитацией почты запускаются командой `docker compose exec app php artisan test --filter DailyStatisticsTest`.

## Лабораторная работа № 15 — REST API

Маршруты аутентификации и статей описаны в `laravel/routes/api.php`. Контроллеры в `app/Http/Controllers/API` возвращают JSON. Веб-страницы остались доступны через `web.php`. Оба интерфейса используют общую валидацию и правила работы со статьями.

На настроенном проекте откройте [список новостей](http://127.0.0.1:8001/api/articles). Запросы с телом отправляйте с заголовками `Content-Type: application/json` и `Accept: application/json`.

| Метод | Путь | Результат |
| --- | --- | --- |
| GET | /api/signin, /api/login | Поля регистрации и входа |
| POST | /api/signin | Регистрация читателя по name, email, password |
| POST | /api/login | Вход по email и password, выдача токена Sanctum на сутки |
| GET | /api/user | Профиль владельца токена |
| POST | /api/logout | Отзыв текущего токена |
| GET | /api, /api/articles?page=2 | Новости с пагинацией |
| GET | /api/articles/{id}, /api/galery/{id} | Статья с одобренными комментариями |
| GET | /api/articles/create, /api/articles/{id}/edit | Данные для создания или редактирования |
| POST | /api/articles | Создание статьи, код 201 и заголовок Location |
| PUT, PATCH | /api/articles/{id} | Полная или частичная замена полей |
| DELETE | /api/articles/{id} | Удаление статьи |

Для профиля, выхода и управления статьями нужен заголовок `Authorization: Bearer <token>`. Управлять статьями может только модератор. Запрос без авторизации получает 401, при недостаточных правах — 403, для отсутствующей статьи — 404, при ошибках валидации — 422.

### Проверка в Postman

1. Через Import откройте [коллекцию ЛР № 15](postman/LR15.postman_collection.json).
2. В локальных переменных окружения задайте `baseUrl` (по умолчанию `http://127.0.0.1:8001/api`), `moderatorEmail` и `moderatorPassword` для входа на сайт. Не публикуйте значения учётных данных.
3. Откройте Run collection и запустите запросы по порядку. Коллекция сохраняет токены и идентификатор созданной статьи между запросами. В ней 24 запроса и 31 проверка.
4. Для полного прогона используйте тестовую базу и тестовую почту. Коллекция регистрирует читателя, создаёт, изменяет и удаляет свою статью. Регистрация остаётся в базе. Публикация запускает обычные уведомления сайта.

Для проверки без изменений в локальной базе выполните `docker compose exec app php artisan test --filter BackendApiTest`. Список маршрутов доступен по команде `docker compose exec app php artisan route:list --path=api`.
