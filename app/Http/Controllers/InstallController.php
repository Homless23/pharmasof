<?php

namespace App\Http\Controllers;

use App\Services\LicenseService;
use App\Services\SettingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

class InstallController extends Controller
{
    public function show(Request $request, SettingService $settings): View
    {
        $this->assertInstallUnlocked();

        return view('install.index', [
            'checks' => [
                'php_82_or_higher' => version_compare(PHP_VERSION, '8.2.0', '>='),
                'pdo_mysql_loaded' => extension_loaded('pdo_mysql'),
                'storage_writable' => is_writable(storage_path()),
                'bootstrap_cache_writable' => is_writable(base_path('bootstrap/cache')),
                'public_path_present' => is_dir(public_path()),
                'env_writable' => (File::exists(base_path('.env')) && is_writable(base_path('.env'))) || is_writable(base_path()),
            ],
            'settings' => [
                'app_name' => $settings->get('app.name', config('app.name')),
                'app_url' => $settings->get('app.url', config('app.url')),
                'queue_connection' => $settings->get('app.queue_connection', config('queue.default', 'sync')),
                'mail_host' => $settings->get('app.mail_host', config('mail.mailers.smtp.host', '127.0.0.1')),
                'mail_port' => $settings->get('app.mail_port', (string) config('mail.mailers.smtp.port', '2525')),
            ],
            'step' => $request->query('step', 'requirements'),
        ]);
    }

    public function saveEnvironment(Request $request, SettingService $settings)
    {
        $this->assertInstallUnlocked();

        $validated = $request->validate([
            'app_name' => ['required', 'string', 'max:100'],
            'app_url' => ['required', 'url', 'max:190'],
            'db_host' => ['required', 'string', 'max:120'],
            'db_port' => ['required', 'numeric'],
            'db_database' => ['required', 'string', 'max:120'],
            'db_username' => ['required', 'string', 'max:120'],
            'db_password' => ['nullable', 'string', 'max:120'],
            'queue_connection' => ['required', 'string', 'in:sync,database'],
            'mail_host' => ['required', 'string', 'max:120'],
            'mail_port' => ['required', 'numeric', 'min:1', 'max:65535'],
        ]);

        $settings->set('app.name', $validated['app_name']);
        $settings->set('app.url', $validated['app_url']);
        $settings->set('app.queue_connection', $validated['queue_connection']);
        $settings->set('app.mail_host', $validated['mail_host']);
        $settings->set('app.mail_port', $validated['mail_port']);
        $settings->set('install.db', $validated);

        config([
            'app.name' => $validated['app_name'],
            'app.url' => $validated['app_url'],
            'database.connections.mysql.host' => $validated['db_host'],
            'database.connections.mysql.port' => $validated['db_port'],
            'database.connections.mysql.database' => $validated['db_database'],
            'database.connections.mysql.username' => $validated['db_username'],
            'database.connections.mysql.password' => $validated['db_password'],
            'queue.default' => $validated['queue_connection'],
            'mail.mailers.smtp.host' => $validated['mail_host'],
            'mail.mailers.smtp.port' => (int) $validated['mail_port'],
        ]);

        $this->assertMysqlConnection($validated);
        $this->persistEnvironment($validated);

        DB::purge('mysql');
        DB::connection('mysql')->getPdo();
        Artisan::call('migrate', ['--force' => true]);
        Artisan::call('db:seed', ['--force' => true]);

        return redirect('/install?step=license')->with('status', 'Database connected, migrated, and default roles/users seeded.');
    }

    public function activateLicense(Request $request, LicenseService $licenses)
    {
        $this->assertInstallUnlocked();

        $validated = $request->validate([
            'license_key' => ['required', 'string', 'max:120'],
            'licensed_to' => ['required', 'string', 'max:120'],
        ]);

        $licenses->activate(
            $validated['license_key'],
            $validated['licensed_to'],
            now()->addYear()->toImmutable(),
        );

        $this->writeInstallLock();

        return redirect('/')->with('status', 'License activated.');
    }

    private function assertMysqlConnection(array $validated): void
    {
        try {
            DB::purge('mysql');
            DB::connection('mysql')->getPdo();
        } catch (\Throwable $e) {
            throw ValidationException::withMessages([
                'db_host' => 'Could not connect to MySQL with the provided credentials.',
                'db_database' => $e->getMessage(),
            ]);
        }
    }

    private function persistEnvironment(array $validated): void
    {
        $envPath = base_path('.env');
        if (! File::exists($envPath)) {
            File::copy(base_path('.env.example'), $envPath);
        }

        $replacements = [
            'APP_NAME' => $validated['app_name'],
            'APP_URL' => $validated['app_url'],
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $validated['db_host'],
            'DB_PORT' => (string) $validated['db_port'],
            'DB_DATABASE' => $validated['db_database'],
            'DB_USERNAME' => $validated['db_username'],
            'DB_PASSWORD' => (string) ($validated['db_password'] ?? ''),
            'QUEUE_CONNECTION' => $validated['queue_connection'],
            'MAIL_HOST' => $validated['mail_host'],
            'MAIL_PORT' => (string) $validated['mail_port'],
        ];

        $env = File::get($envPath);
        foreach ($replacements as $key => $value) {
            $escaped = str_contains($value, ' ') ? '"'.$value.'"' : $value;
            if (preg_match('/^'.$key.'=.*/m', $env) === 1) {
                $env = preg_replace('/^'.$key.'=.*/m', $key.'='.$escaped, $env);
                continue;
            }
            $env .= PHP_EOL.$key.'='.$escaped;
        }

        File::put($envPath, $env);
    }

    private function writeInstallLock(): void
    {
        $lockPath = storage_path('app/installed.lock');
        File::ensureDirectoryExists(dirname($lockPath));
        File::put($lockPath, now()->toDateTimeString().PHP_EOL);
    }

    private function assertInstallUnlocked(): void
    {
        if (app()->environment('testing')) {
            return;
        }
        if (file_exists(storage_path('app/installed.lock'))) {
            abort(403, 'Installation is locked after initial setup.');
        }
    }
}
