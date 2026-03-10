<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Install Pharmacy App</title>
</head>
<body>
    <h1>Pharmacy App Installer</h1>

    @if ($errors->any())
        <div style="background:#fee2e2;color:#991b1b;padding:10px;border-radius:6px;">
            <strong>Installer errors:</strong>
            <ul>
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <h2>Requirements</h2>
    <ul>
        <li>PHP >= 8.2: {{ $checks['php_82_or_higher'] ? 'OK' : 'FAIL' }}</li>
        <li>pdo_mysql extension loaded: {{ $checks['pdo_mysql_loaded'] ? 'OK' : 'FAIL' }}</li>
        <li>storage writable: {{ $checks['storage_writable'] ? 'OK' : 'FAIL' }}</li>
        <li>bootstrap/cache writable: {{ $checks['bootstrap_cache_writable'] ? 'OK' : 'FAIL' }}</li>
        <li>public path detected: {{ $checks['public_path_present'] ? 'OK' : 'FAIL' }}</li>
        <li>.env writable or creatable: {{ $checks['env_writable'] ? 'OK' : 'FAIL' }}</li>
    </ul>

    @if (session('status'))
        <p>{{ session('status') }}</p>
        <p>Default login after install: owner@example.com / password</p>
    @endif

    <h2>Database</h2>
    <form method="POST" action="/install/environment">
        @csrf
        <input name="app_name" placeholder="App Name" value="{{ old('app_name', $settings['app_name']) }}" required>
        <input name="app_url" placeholder="App URL (https://your-domain.com)" value="{{ old('app_url', $settings['app_url']) }}" required>
        <input name="db_host" placeholder="DB Host" value="{{ old('db_host', '127.0.0.1') }}" required>
        <input name="db_port" placeholder="DB Port" value="{{ old('db_port', '3306') }}" required>
        <input name="db_database" placeholder="DB Database" value="{{ old('db_database') }}" required>
        <input name="db_username" placeholder="DB Username" value="{{ old('db_username') }}" required>
        <input name="db_password" placeholder="DB Password" value="{{ old('db_password') }}">
        <select name="queue_connection" required>
            @php $queue = old('queue_connection', $settings['queue_connection']); @endphp
            <option value="sync" @selected($queue === 'sync')>sync</option>
            <option value="database" @selected($queue === 'database')>database</option>
        </select>
        <input name="mail_host" placeholder="Mail Host" value="{{ old('mail_host', $settings['mail_host']) }}" required>
        <input name="mail_port" placeholder="Mail Port" value="{{ old('mail_port', $settings['mail_port']) }}" required>
        <button type="submit">Save and Migrate</button>
    </form>

    <h2>License</h2>
    <form method="POST" action="/install/license">
        @csrf
        <input name="license_key" placeholder="License Key" required>
        <input name="licensed_to" placeholder="Licensed To" required>
        <button type="submit">Activate License</button>
    </form>
</body>
</html>
