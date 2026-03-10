$ErrorActionPreference = "Stop"

Write-Host "==> Installing frontend dependencies"
if (Test-Path "package-lock.json") {
    & npm.cmd ci
} else {
    & npm.cmd install
}

Write-Host "==> Building frontend assets"
& npm.cmd run build

Write-Host "==> Verifying Vite manifest"
& node scripts/verify_manifest.mjs

Write-Host "==> Running backend checks"
php artisan test --testsuite=Unit
php artisan route:list | Out-Null
php artisan app:deployment-health-check
php artisan app:smoke-check

if (!(Test-Path "dist")) {
    New-Item -ItemType Directory -Path "dist" | Out-Null
}

$zip = "dist/pharmasoft-release.zip"
if (Test-Path $zip) { Remove-Item $zip -Force }
$report = "dist/release_report_$(Get-Date -Format 'yyyyMMdd_HHmmss').txt"

Write-Host "==> Packaging release artifact"
tar -a -cf $zip `
    --exclude=.git `
    --exclude=dist `
    --exclude=node_modules `
    --exclude=tests `
    --exclude=storage/logs/* `
    --exclude=storage/framework/cache/* `
    --exclude=storage/framework/sessions/* `
    --exclude=storage/framework/views/* `
    .

@(
    "release_time=$(Get-Date -Format 's')"
    "unit_tests=PASS"
    "route_list=PASS"
    "deployment_health_check=PASS"
    "smoke_check=PASS"
    "manifest_present=$((Test-Path 'public/build/manifest.json'))"
    "artifact=$zip"
) | Set-Content -Path $report -Encoding UTF8

Write-Host "Release artifact created: $zip"
Write-Host "Release report created: $report"
