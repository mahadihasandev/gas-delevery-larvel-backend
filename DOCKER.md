# Running GasDelivery Backend in Docker

## Option 1: Full Production Stack (Nginx + PHP 8.4-FPM + Queue + MySQL 8.4 + Redis 7)

1. Create your Docker environment file:
   ```bash
   cp .env.docker.example .env.docker
   ```
2. Generate and paste an `APP_KEY` into `.env.docker` (and update `DB_PASSWORD` / `DB_ROOT_PASSWORD`):
   ```bash
   php artisan key:generate --show
   ```
3. Build and start all services:
   ```bash
   docker compose --env-file .env.docker up -d --build
   ```
4. Verify health & open Admin Dashboard:
   - Health check: `http://localhost:8000/api/health`
   - Admin Dashboard: `http://localhost:8000/admin`
   - After first boot with demo data, set `AUTO_SEED=false` in `.env.docker`.

## Option 2: Lightweight SQLite Stack (Nginx + PHP 8.4-FPM only)

Ideal for local Docker testing or a small single-VPS deployment:
```bash
docker compose -f docker-compose.sqlite.yml --env-file .env.docker up -d --build
```

## Useful Commands
```bash
# View live logs
docker compose logs -f app web queue

# Run artisan commands inside container
docker compose exec app php artisan migrate --force
docker compose exec app php artisan optimize:clear

# Run test suite inside container (requires dev build or local PHP)
docker compose down
```
