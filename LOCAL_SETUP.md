# Local Setup

This guide covers a full local development setup for Learning Management System: Laravel app, queue worker, PostgreSQL, Redis, MinIO, and the Python RAG worker contract.

## Prerequisites

- PHP 8.4 or PHP 8.3+
- Composer
- Node.js 22+
- pnpm
- PostgreSQL
- Redis
- MinIO
- Python 3.11 or 3.12 for the RAG worker when that project is available

On macOS, install the common tools with Homebrew:

```bash
brew install php composer node pnpm postgresql@16 redis minio
```

## 1. Application

From the repository root:

```bash
composer install
pnpm install
cp .env.example .env
php artisan key:generate
```

Keep local runtime data under `.local/`. The directory is already ignored by Git.

## 2. PostgreSQL

Start PostgreSQL:

```bash
brew services start postgresql@16
```

Create the local database:

```bash
createuser -s postgres || true
createdb -O postgres dev_knowledge_gate_db
```

Set `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=dev_knowledge_gate_db
DB_USERNAME=postgres
DB_PASSWORD=
```

Run migrations:

```bash
php artisan migrate
```

Use `php artisan migrate:fresh --seed` only when resetting local data is acceptable.

## 3. Redis

Start Redis:

```bash
brew services start redis
redis-cli ping
```

Expected output:

```text
PONG
```

Set `.env`:

```env
CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=database
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

If the `phpredis` PHP extension is missing, install or enable it before using the Redis connection.

```bash
pecl install redis
```

## 4. MinIO

Start MinIO with the project script:

```bash
./scripts/minio-start.sh
```

Open the console:

```text
http://127.0.0.1:9001
```

Default local credentials:

```text
Username: admin
Password: Pass@123
```

Create this private bucket:

```text
lms-storage
```

Confirm the Laravel S3 adapter is installed before using the MinIO disk:

```bash
composer show league/flysystem-aws-s3-v3
```

If it is missing and the storage dependency change is approved for your branch:

```bash
composer require league/flysystem-aws-s3-v3
```

Set `.env`:

```env
FILESYSTEM_DISK=s3
AWS_ACCESS_KEY_ID=admin
AWS_SECRET_ACCESS_KEY=Pass@123
AWS_DEFAULT_REGION=ap-northeast-1
AWS_BUCKET=lms-storage
AWS_USE_PATH_STYLE_ENDPOINT=true
AWS_ENDPOINT=http://127.0.0.1:9000
AWS_URL=
```

After changing storage config:

```bash
php artisan config:clear
```

## 5. Laravel Runtime

Clear cached config after editing `.env`:

```bash
php artisan config:clear
```

Run all local dev processes together:

```bash
composer dev
```

That starts Laravel, the queue listener, Pail logs, and Vite.

To run processes separately:

```bash
php artisan serve
php artisan queue:listen --tries=1 --timeout=0
php artisan pail --timeout=0
pnpm dev
```

Dispatch a queue smoke job:

```bash
php artisan queue:smoke-test
php artisan queue:failed
```

## 6. Quality Checks

Run the focused local checks:

```bash
php artisan test --compact
pnpm test:frontend
composer analyse:php
```

Run the combined quality gate:

```bash
composer ci:check
```

## 7. Service Checklist

Before working on RAG or storage features, confirm:

```text
[ ] PostgreSQL is running on 127.0.0.1:5432.
[ ] Redis returns PONG.
[ ] MinIO API is running on 127.0.0.1:9000.
[ ] MinIO Console opens on 127.0.0.1:9001.
[ ] Bucket lms-storage exists and is private.
[ ] Laravel migrations have run.
[ ] Queue listener is running.
[ ] RAG worker /health returns 200 when the worker project is available.
```

## 8. Troubleshooting

If Laravel keeps using old values:

```bash
php artisan config:clear
php artisan optimize:clear
```

If ports are busy:

```bash
lsof -nP -iTCP:8000 -sTCP:LISTEN
lsof -nP -iTCP:9000 -sTCP:LISTEN
lsof -nP -iTCP:9001 -sTCP:LISTEN
lsof -nP -iTCP:6333 -sTCP:LISTEN
```

If frontend assets are missing:

```bash
pnpm build
```

If MinIO credentials or bucket were reset, recreate the private bucket and re-check `.env`.
