@extends('layouts.dashboard')

@section('content')
<x-page-hero
    page-class="page--users"
    :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;24&quot; height=&quot;24&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot;><path d=&quot;M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2&quot;/><circle cx=&quot;9&quot; cy=&quot;7&quot; r=&quot;4&quot;/><path d=&quot;M22 21v-2a4 4 0 0 0-3-3.87&quot;/><path d=&quot;M16 3.13a4 4 0 0 1 0 7.75&quot;/></svg>'"
    title="User Management"
    :subtitle="'<span class=&quot;pill&quot; style=&quot;margin-top: 4px;&quot;>' . e($users->count() . ' active accounts') . '</span>'"
/>

@if ($errors->any())
    <p class="flash" style="background: var(--clr-red-bg); border-color: var(--clr-red-border); color: #881337;">{{ $errors->first() }}</p>
@endif

<section class="section-card">
    <div class="section-card__header">
        <div class="section-card__icon">{!! '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>' !!}</div>
        <div>
            <h2 class="section-card__title">Create User</h2>
            <div class="section-card__subtitle">Provision team access and role scope.</div>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.users.store') }}" class="form-grid">
        @csrf
        <label class="field">
            <span>Name</span>
            <input type="text" name="name" required>
        </label>
        <label class="field">
            <span>Email</span>
            <input type="email" name="email" required>
        </label>
        <label class="field">
            <span>Password</span>
            <input type="password" name="password" placeholder="Min 8 characters" required>
        </label>
        <fieldset class="field span-3">
            <legend>Roles</legend>
            <div style="display: flex; flex-wrap: wrap; gap: 10px;">
                @foreach ($roles as $role)
                    <label class="chip">
                        <input type="checkbox" name="role_ids[]" value="{{ $role->id }}" style="width: auto;">
                        {{ $role->name }}
                    </label>
                @endforeach
            </div>
        </fieldset>
        <div class="field span-3">
            <button class="btn btn-primary" type="submit">Create User</button>
        </div>
    </form>
</section>

<div class="card table-wrap">
    <table class="table table-animated">
        <thead>
            <tr>
                <th>User</th>
                <th>Roles</th>
                <th style="text-align: right;">Action</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($users as $user)
                <tr>
                    <td>
                        <div style="font-weight: 700;">{{ $user->name }}</div>
                        <div style="font-size: 12px; color: var(--clr-text-soft);">{{ $user->email }}</div>
                    </td>
                    <td>
                        @foreach ($user->roles as $role)
                            <span class="pill" style="margin: 2px 4px 2px 0;">{{ $role->name }}</span>
                        @endforeach
                    </td>
                    <td style="text-align: right;">
                        <details>
                            <summary class="btn btn-soft" style="display: inline-flex; min-height: 34px; padding: 4px 10px;">Edit</summary>
                            <form method="POST" action="{{ route('admin.users.update', $user) }}" style="margin-top: 10px; text-align: left; max-width: 420px; margin-left: auto;">
                                @csrf
                                @method('PUT')
                                <div style="display: grid; gap: 8px;">
                                    <input type="text" name="name" value="{{ $user->name }}" required>
                                    <input type="email" name="email" value="{{ $user->email }}" required>
                                    <input type="password" name="password" placeholder="New password (optional)">
                                    <fieldset>
                                        <legend>Roles</legend>
                                        <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                                            @foreach ($roles as $role)
                                                <label class="chip">
                                                    <input type="checkbox" name="role_ids[]" value="{{ $role->id }}" style="width: auto;" @checked($user->roles->contains('id', $role->id))>
                                                    {{ $role->name }}
                                                </label>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                    <button class="btn btn-primary" type="submit">Update</button>
                                </div>
                            </form>
                        </details>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
