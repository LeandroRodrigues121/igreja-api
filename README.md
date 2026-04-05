# igreja-api

Backend separado do sistema web de gestao da igreja.

## Stack

- Laravel 13
- PHP 8.3+
- Laravel Sanctum
- SQLite no ambiente local
- MySQL via variaveis de ambiente para producao
- API REST JSON

## Sprint 0

Este repositorio entrega a fundacao tecnica inicial:

- banco local em SQLite
- base pronta para MySQL por env
- Sanctum configurado para SPA separada
- CORS e sessao preparados para `http://127.0.0.1:5173`
- migrations iniciais de `roles`, `users` e `people`
- seeds de roles e admin inicial
- endpoint `GET /health`
- padrao de resposta e erro em JSON

## Como rodar localmente

```bash
composer install
copy .env.example .env
php artisan key:generate
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

Ou use o script:

```bash
composer run dev
```

## Variaveis importantes

- `APP_URL=http://127.0.0.1:8000`
- `FRONTEND_URL=http://127.0.0.1:5173`
- `DB_CONNECTION=sqlite`
- `DB_DATABASE=database/database.sqlite`
- `SANCTUM_STATEFUL_DOMAINS=127.0.0.1:5173,127.0.0.1:8000`
- `SESSION_DRIVER=file`
- `SESSION_DOMAIN=`
- `SESSION_SECURE_COOKIE=false`
- `ADMIN_NAME`
- `ADMIN_EMAIL`
- `ADMIN_PASSWORD`

## Endpoints iniciais

- `GET /health`
- `POST /api/auth/login`
- `POST /api/auth/logout`
- `GET /api/auth/me`

## Testes

```bash
php artisan test
```
