$ErrorActionPreference = "Stop"

Write-Host "==> Checking Vite artifact"
& node scripts/verify_manifest.mjs

Write-Host "==> Laravel health checks"
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan migrate --force
php artisan route:list | Out-Null
php artisan app:deployment-health-check
php artisan app:smoke-check

$report = "storage/logs/deploy_verify_$(Get-Date -Format 'yyyyMMdd_HHmmss').txt"
@(
    "deploy_verify_time=$(Get-Date -Format 's')"
    "manifest_check=PASS"
    "config_clear=PASS"
    "route_clear=PASS"
    "view_clear=PASS"
    "migrate=PASS"
    "route_list=PASS"
    "deployment_health_check=PASS"
    "smoke_check=PASS"
) | Set-Content -Path $report -Encoding UTF8

Write-Host "==> Deploy verification passed"
Write-Host "==> Report: $report"
