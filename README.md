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
