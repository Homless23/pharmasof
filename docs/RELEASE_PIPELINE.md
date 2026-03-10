# Deterministic Release Pipeline

This pipeline removes manual drift across staging/production by enforcing:

1. Build frontend assets.
2. Verify `public/build/manifest.json` exists.
3. Run backend safety checks (`app:deployment-health-check`, `app:smoke-check`).
4. Package a deployable artifact zip.
5. Run deploy verification commands on target and record pass/fail report.

## Local/CI build and package

```powershell
npm.cmd install
npm.cmd run build
node scripts/verify_manifest.mjs
powershell -ExecutionPolicy Bypass -File scripts/release_package.ps1
```

Artifact output:

- `dist/pharmasoft-release.zip`
- `dist/release_report_YYYYMMDD_HHMMSS.txt`

## Deploy verification on target

After extracting release artifact:

```powershell
powershell -ExecutionPolicy Bypass -File scripts/deploy_verify.ps1
```

Deploy verification outputs:

- `storage/logs/deploy_verify_YYYYMMDD_HHMMSS.txt`

Optional one-command deterministic rollout:

```powershell
powershell -ExecutionPolicy Bypass -File scripts/deploy_runbook.ps1
```

## Browser E2E gate

Run before release:

```powershell
npm.cmd run e2e:gate
```

Gate flow:

- login
- POS sale
- receipt open/print page
- reports page load
