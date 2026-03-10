# cPanel Install Guide

1. Upload project files so Laravel root is outside `public_html` and map `public_html` to the app `public/` contents.
2. Create MySQL database and user in cPanel.
3. Copy `.env.example` to `.env` if needed.
4. Set writable permissions for `storage/` and `bootstrap/cache/`.
5. Run `composer install --no-dev --optimize-autoloader`.
6. Upload prebuilt frontend artifacts (`public/build/manifest.json` and `public/build/assets/*`) from your release zip. Do not run npm on cPanel.
7. Open `/install` and complete DB + license activation via web installer (App URL, DB, queue, mail).
8. Run post-install checks:
   - `php artisan config:clear`
   - `php artisan app:deployment-health-check`
   - `php artisan app:smoke-check`
   - If needed: `php artisan app:pharmacy-assignment-audit --fix`
9. Configure cron:
   - `* * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1`
10. Optional queue worker in cPanel cron:
   - `* * * * * php /path/to/artisan queue:work --stop-when-empty`
