<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'PharmaSoft' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
@php
    $moduleSlug = request()->route('module');
    $pageClass = match (true) {
        request()->routeIs('dashboard') => 'page--dashboard',
        request()->routeIs('pos.index') => 'page--terminal',
        request()->routeIs('pos.operations') => 'page--operations',
        request()->routeIs('medicines.*') => 'page--medicines',
        request()->routeIs('inventory.*') => 'page--inventory',
        request()->routeIs('suppliers.*') => 'page--suppliers',
        request()->routeIs('purchases.*') => 'page--purchases',
        request()->routeIs('reports.*') => 'page--reports',
        request()->routeIs('admin.pos-queue.*') => 'page--queue',
        request()->routeIs('admin.users.*') => 'page--users',
        request()->routeIs('admin.pharmacies.*') => 'page--pharmacies',
        request()->routeIs('admin.audit-logs.*') => 'page--audit',
        request()->routeIs('modules.show') && $moduleSlug === 'configuration' => 'page--config',
        request()->routeIs('modules.show') && $moduleSlug === 'contacts' => 'page--contacts',
        request()->routeIs('modules.show') && $moduleSlug === 'notifications' => 'page--notifications',
        request()->routeIs('modules.show') && $moduleSlug === 'vendor-chat' => 'page--vendor-chat',
        default => 'page--dashboard',
    };
@endphp
<body class="app-shell {{ $pageClass }}">
    <aside class="sidebar">
        <h2 data-en="PharmaSoft" data-np="फार्मासफ्ट">PharmaSoft</h2>
        <button class="btn btn-ghost lang-switcher" data-lang-toggle type="button">
            <span data-en="EN" data-np="NE">EN</span>
        </button>
        <nav>
            <a class="{{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="/dashboard" data-en="Home" data-np="गृहपृष्ठ">Home</a>
            <a class="{{ request()->routeIs('pos.index') ? 'is-active' : '' }}" href="/pos" data-en="Billing Counter" data-np="बिलिङ काउन्टर">Billing Counter</a>
            <a class="{{ request()->routeIs('pos.operations') ? 'is-active' : '' }}" href="/pos/operations" data-en="Void Sale" data-np="बिक्री रद्द">Void Sale</a>
            <a class="{{ request()->routeIs('reports.*') ? 'is-active' : '' }}" href="/reports" data-en="Reports" data-np="रिपोर्ट">Reports</a>
            @if (auth()->user()?->hasRole('Owner') || auth()->user()?->hasRole('Manager'))
                <a class="{{ request()->routeIs('admin.pos-queue.*') ? 'is-active' : '' }}" href="/admin/pos-queue" data-en="Queue" data-np="लाइन">Queue</a>
            @endif
            @if (auth()->user()?->hasRole('Owner'))
                <a class="{{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}" href="/admin/users" data-en="Staff" data-np="कर्मचारी">Staff</a>
            @endif
            <a class="{{ request()->is('modules/configuration') ? 'is-active' : '' }}" href="/modules/configuration" data-en="Settings" data-np="सेटिङ">Settings</a>
            <a class="{{ request()->is('modules/contacts') ? 'is-active' : '' }}" href="/modules/contacts" data-en="Contacts" data-np="सम्पर्क">Contacts</a>
            <a class="{{ request()->is('modules/notifications') ? 'is-active' : '' }}" href="/modules/notifications" data-en="Alerts" data-np="सूचना">Alerts</a>
            <a class="{{ request()->is('modules/vendor-chat') ? 'is-active' : '' }}" href="/modules/vendor-chat" data-en="Chat" data-np="च्याट">Chat</a>
        </nav>
        <form method="POST" action="/logout">
            @csrf
            <button type="submit" class="sidebar-logout" data-en="Logout" data-np="बाहिर निस्कनुस्">Logout</button>
        </form>
    </aside>
    <main class="main-content">
        @if (session('status'))
            <p class="flash">{{ session('status') }}</p>
        @endif
        @yield('content')
    </main>
    @stack('scripts')
</body>
</html>
