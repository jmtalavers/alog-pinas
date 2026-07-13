# Vercel deployment

This Laravel app runs on Vercel through the community `vercel-php` runtime. Vercel Functions have a read-only filesystem, so production must use an external database. Do not use the local SQLite file in production.

## Required environment variables

Add these in Vercel Project Settings > Environment Variables for Production and Preview:

```env
APP_NAME="Alog Pinas"
APP_ENV=production
APP_KEY=base64:...
APP_DEBUG=false
APP_URL=https://your-project.vercel.app
LOG_CHANNEL=stderr
LOG_LEVEL=error

DB_CONNECTION=pgsql
DATABASE_URL=postgresql://user:password@pooled-host/database?sslmode=require

SESSION_DRIVER=cookie
SESSION_SECURE_COOKIE=true
CACHE_STORE=array
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local

OPENAI_API_KEY=your-new-secret-key
OPENAI_MODEL=gpt-5-mini
```

The connected Neon integration supplies `DATABASE_URL` automatically. Use its pooled URL for serverless workloads. Keep every secret in Vercel; never add production values to `vercel.json` or commit `.env`.

## Database migration

Run migrations against the external production database before using login or registration:

```powershell
$env:DB_CONNECTION="pgsql"
$env:DB_HOST="..."
$env:DB_PORT="5432"
$env:DB_DATABASE="..."
$env:DB_USERNAME="..."
$env:DB_PASSWORD="..."
$env:DB_SSLMODE="require"
php artisan migrate --force
```

## Deploy

Install and authenticate the Vercel CLI, then deploy from the project root:

```powershell
npx vercel login
npx vercel
npx vercel --prod
```

After Vercel assigns the final production domain, update `APP_URL` to that HTTPS URL and redeploy.
