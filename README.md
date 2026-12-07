# Habits

A small private tracker for clean days, one row per habit (e.g. nail biting, sugar). Built from the Sugar app. Meant to live at **habits.vjbe.net**, behind magic-link login.

- **Day view (default):** one circle per habit for the chosen day.
  - **Tap** → clean (green)
  - **Double tap** → slipped (red)
  - Not logged → grey. "Clear" sets a day back to grey.
  - ← / → arrows (or the keyboard arrow keys) move between days; future days can't be logged.
- **Clean days in the last 30** is the headline number for each habit, so one slip costs one day rather than wiping out your progress. Current and best streaks are shown smaller underneath.
- **Overview:** a GitHub-style year grid per habit. Tap any square to open that day.
- **Habits page:** add, rename, reorder (↑/↓) and delete habits. Deleting a habit deletes its logged days.
- **Login:** magic link by email, no passwords. Each account only ever sees its own habits. Pages are sent with `noindex`.

## Data model

- `habits`: `user_id`, `name` (≤ 50 chars), `position`.
- `days`: `habit_id`, `date` (`Y-m-d`), `slipped` (bool), unique on `(habit_id, date)`. A missing row means "not logged".

## Local setup

```sh
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm run build
php artisan serve
```

With `MAIL_MAILER=log`, the login link is written to `storage/logs/laravel.log`.

Run the tests with `php artisan test`.

## Deploying (Hetzner / Caddy)

Same as the other Laravel apps, with its own SQLite database:

1. Clone into e.g. `/var/www/habits.vjbe.net`, then `composer install --no-dev --optimize-autoloader` and `npm ci && npm run build`.
2. `.env`: set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://habits.vjbe.net`, `APP_TIMEZONE=Europe/Amsterdam`, and the Fastmail SMTP settings.
3. `touch database/database.sqlite && php artisan migrate --force`.
4. Make `storage/`, `bootstrap/cache/` and `database/` writable by the web server user.
5. Caddy:

   ```
   habits.vjbe.net {
   	header X-Robots-Tag "noindex, nofollow"
   	import laravel_app "habits"
   }
   ```

`APP_TIMEZONE` decides when "today" rolls over, so keep it set to your local time zone.
