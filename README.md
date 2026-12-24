# rois-os — Personal Automation Hub

Laravel 13 + Tailwind 4 personal automation hub: dashboard web (13 tab), Telegram bot webhook, cron briefing/pengingat (H-30 s/d D-30), absensi kuliah, keuangan, trading, goals, dan AI Coach DeepSeek.

## Menjalankan lokal

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
php artisan serve
```

## Deploy Vercel

Runtime: `api/index.php` (vercel-php). Env minimum yang harus diset di Project Settings → Environment Variables:

| Key | Nilai |
| --- | --- |
| `APP_KEY` | hasil `php artisan key:generate --show` |
| `APP_URL` | `https://rois-os.vercel.app` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` / `DB_PORT` | host TiDB Serverless / `4000` |
| `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | kredensial TiDB |
| `MYSQL_ATTR_SSL_CA` | path CA bundle di runtime Vercel |
| `OWNER_USERNAME` / `OWNER_PASSWORD` | login dashboard |
| `CRON_SECRET` | secret untuk `/api/cron/run` |
| `TELEGRAM_BOT_TOKEN` / `TELEGRAM_OWNER_CHAT_ID` | bot & chat owner |
| `DEEPSEEK_API_KEY` atau `OPENROUTER_API_KEY` | AI Coach |

Setelah env terisi, jalankan sekali dari lokal dengan env TiDB: `php artisan migrate --force`.

Helper (Windows/PowerShell) — override env hanya di sesi itu, password dibaca dari `.env`:

```powershell
.\scripts\migrate-tidb.ps1 -Username '<prefix>.root'
```

`-Database` (default `rois_os`), `-DbHost`, `-Port`, `-SslCa`, `-DryRun` bisa disesuaikan.

### Perilaku saat env DB belum lengkap

- `api/index.php` mendeteksi `VERCEL`, lalu: bila `DB_CONNECTION` kosong tetapi `DB_HOST` + `DB_USERNAME` + `DB_DATABASE` ada → dipaksa `mysql`; bila tidak ada driver server → fallback ke SQLite sementara `/tmp/database/rois-os.sqlite` + auto-migrate (data hilang saat cold start).
- Dashboard menampilkan banner peringatan, dan `GET /api/health` melaporkan `database.ephemeral = true` beserta daftar env yang belum diset.
- `npm run build` (Vercel build step) menjalankan `vercel-env-check.mjs` yang menulis WARNING di log build untuk env yang belum lengkap. Set `ROIS_STRICT_DB_CHECK=1` bila ingin build gagal saat database tidak persisten.

## Monitoring & cron

- `GET /api/health` — status DB (driver, ephemeral, koneksi), jumlah migrasi, dan checklist konfigurasi. Tidak membocorkan secret. Status `503` bila database tidak bisa dihubungi.
- `GET /api/cron/run?token=CRON_SECRET&mode=morning|absen|noon|urgent|tick|weekly|monthly` — dipicu `.github/workflows/rois-os-cron.yml`.
- `POST /api/telegram/webhook` — webhook bot Telegram (set via `setWebhook` ke `APP_URL/api/telegram/webhook`).

---


<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
