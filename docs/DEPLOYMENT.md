# StudyFlow Deployment & Go-Live Checklist

## Server requirements

- PHP 8.2+ (8.3 recommended) with extensions: pdo_mysql, mbstring, xml,
  curl, zip, gd or imagick, bcmath, intl.
- MySQL 8 or MariaDB 10.6+; HTTPS (required for camera QR flows on some
  phones and for Razorpay).
- Composer 2, Node 20+ for building assets (build locally and upload
  `public/build` if the host has no Node).

## Shared hosting

1. Upload the project outside `public_html`; point the domain document root
   to the project's `public/` folder (or move `public/` contents and adjust
   `index.php` paths only if the host forces it).
2. `cp .env.example .env` — set `APP_ENV=production`, `APP_DEBUG=false`,
   `APP_URL=https://your-domain`, `APP_TIMEZONE=Asia/Kolkata`,
   `DB_CONNECTION=mysql` + database credentials.
3. `composer install --no-dev --optimize-autoloader`
4. `php artisan key:generate && php artisan migrate --seed`
5. `php artisan storage:link` (branch photos). If symlinks are blocked,
   copy `storage/app/public` to `public/storage` after each upload batch.
6. `npm install && npm run build` locally; upload `public/build`.
7. Cron (cPanel → Cron Jobs, every minute):
   `* * * * * cd /path/to/studyflow && php artisan schedule:run`
   Some shared hosts restrict per-minute cron — automations then run at the
   host's minimum interval; reminders still dedupe safely.
8. `QUEUE_CONNECTION=sync` is fine at this scale; mail via SMTP below.

## VPS

Same steps plus: nginx/Apache vhost root = `public/`, PHP-FPM, the same
one-line cron for the deploy user, and nightly backup already scheduled by
the app (`storage/app/backups`) — copy backups off-server regularly.

## Go-live checklist

- [ ] Real superadmin created; demo data removed:
      `php artisan studyflow:remove-demo` (dry run) then `--force`.
- [ ] `php artisan studyflow:health` all OK.
- [ ] SMTP set (`MAIL_MAILER=smtp`, host/port/username/password/from) and a
      test notice received by email.
- [ ] Razorpay live keys (`RAZORPAY_KEY`, `RAZORPAY_SECRET`,
      `RAZORPAY_WEBHOOK_SECRET`) + webhook URL
      `https://your-domain/webhooks/razorpay` (check route in README phase 3)
      — until then students see test/pay-at-branch mode.
- [ ] Branch entry QR printed from Panel → Attendance and pasted at the door;
      manager theme chosen under Panel → Appearance.
- [ ] Recurring expense templates (rent/salary) amounts + day confirmed.
- [ ] Automation switches reviewed per branch; scheduler cron verified with
      `php artisan schedule:list` and one Run-now from the panel.
- [ ] HTTPS forced; `APP_DEBUG=false`; `.env` not web-accessible.
- [ ] First real admission + check-in + receipt tested end to end.
