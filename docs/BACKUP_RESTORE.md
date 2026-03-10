# Backup and Restore

## Backup
1. Login as owner/admin.
2. Go to dashboard.
3. Click `One-Click Backup ZIP`.
4. Save the downloaded zip in offsite storage.

## Restore
1. Extract backup zip.
2. Import `database.sql` into target MySQL database.
3. Copy `prescriptions/` content into `storage/app/prescriptions`.
4. Re-run `php artisan optimize:clear`.
