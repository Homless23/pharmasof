$ErrorActionPreference = "Stop"

$report = "storage/logs/deploy_runbook_$(Get-Date -Format 'yyyyMMdd_HHmmss').txt"
$results = New-Object System.Collections.Generic.List[string]

function Invoke-Step {
    param(
        [Parameter(Mandatory = $true)][string]$Name,
        [Parameter(Mandatory = $true)][scriptblock]$Action
    )

    try {
        & $Action
        Write-Host "[PASS] $Name"
        $results.Add("$Name=PASS")
    } catch {
        Write-Host "[FAIL] $Name"
        $results.Add("$Name=FAIL")
        $results.Add("error=$($_.Exception.Message)")
        $results | Set-Content -Path $report -Encoding UTF8
        throw
    }
}

Invoke-Step -Name "precheck_manifest" -Action { & node scripts/verify_manifest.mjs }
Invoke-Step -Name "config_clear" -Action { php artisan config:clear | Out-Null }
Invoke-Step -Name "route_clear" -Action { php artisan route:clear | Out-Null }
Invoke-Step -Name "view_clear" -Action { php artisan view:clear | Out-Null }
Invoke-Step -Name "migrate_force" -Action { php artisan migrate --force | Out-Null }
Invoke-Step -Name "deployment_health_check" -Action { php artisan app:deployment-health-check | Out-Null }
Invoke-Step -Name "smoke_check" -Action { php artisan app:smoke-check | Out-Null }
Invoke-Step -Name "route_list" -Action { php artisan route:list | Out-Null }

$results.Add("report_time=$(Get-Date -Format 's')")
$results | Set-Content -Path $report -Encoding UTF8

Write-Host "Deploy runbook complete."
Write-Host "Report: $report"
