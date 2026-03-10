<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class BackupController extends Controller
{
    public function export()
    {
        $timestamp = now()->format('Ymd_His');
        $workingDir = storage_path("app/backups/tmp_{$timestamp}");
        if (! is_dir($workingDir)) {
            mkdir($workingDir, 0775, true);
        }

        $sqlPath = "{$workingDir}/database.sql";
        file_put_contents($sqlPath, $this->buildSqlDump());

        $uploadsPath = storage_path('app/prescriptions');
        $zipPath = storage_path("app/backups/pharmacy_backup_{$timestamp}.zip");
        if (! is_dir(dirname($zipPath))) {
            mkdir(dirname($zipPath), 0775, true);
        }

        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFile($sqlPath, 'database.sql');

        if (is_dir($uploadsPath)) {
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($uploadsPath, \RecursiveDirectoryIterator::SKIP_DOTS)
            );
            foreach ($files as $file) {
                if ($file->isFile()) {
                    $localPath = 'prescriptions/'.str_replace($uploadsPath.DIRECTORY_SEPARATOR, '', $file->getPathname());
                    $zip->addFile($file->getPathname(), $localPath);
                }
            }
        }

        $zip->close();
        unlink($sqlPath);
        @rmdir($workingDir);

        return response()->download($zipPath)->deleteFileAfterSend();
    }

    private function buildSqlDump(): string
    {
        $tables = DB::select('SHOW TABLES');
        $database = DB::getDatabaseName();
        $tableKey = "Tables_in_{$database}";
        $output = "-- Pharmacy backup generated at ".now()->toDateTimeString().PHP_EOL.PHP_EOL;

        foreach ($tables as $tableObj) {
            $table = $tableObj->{$tableKey};
            $create = DB::selectOne("SHOW CREATE TABLE `{$table}`");
            $createKey = 'Create Table';

            $output .= "DROP TABLE IF EXISTS `{$table}`;".PHP_EOL;
            $output .= $create->{$createKey}.';'.PHP_EOL.PHP_EOL;

            $rows = DB::table($table)->get();
            foreach ($rows as $row) {
                $values = array_map(static function ($value): string {
                    if ($value === null) {
                        return 'NULL';
                    }
                    return "'".str_replace("'", "''", (string) $value)."'";
                }, (array) $row);

                $columns = array_map(static fn ($column): string => "`{$column}`", array_keys((array) $row));
                $output .= "INSERT INTO `{$table}` (".implode(',', $columns).') VALUES ('.implode(',', $values).');'.PHP_EOL;
            }
            $output .= PHP_EOL;
        }

        return $output;
    }
}
