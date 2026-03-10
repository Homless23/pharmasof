# Update Playbook

1. Put app in maintenance mode: `php artisan down`.
2. Back up using in-app backup and external DB snapshot.
3. Deploy updated code.
4. Run `composer install --no-dev --optimize-autoloader`.
5. Run `php artisan config:clear && php artisan route:clear && php artisan view:clear`.
6. Run `php artisan migrate --force`.
7. Run `php artisan app:deployment-health-check`.
8. Run `php artisan app:smoke-check`.
9. Verify frontend artifact exists: `public/build/manifest.json`.
10. Run `powershell -ExecutionPolicy Bypass -File scripts/deploy_runbook.ps1` (or `deploy_verify.ps1`) and archive generated report.
11. Bring app up: `php artisan up`.
12. Validate license status and dashboard totals.
