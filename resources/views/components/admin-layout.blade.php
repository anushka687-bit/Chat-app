<x-layout :title="($title ?? 'Admin').' — ChitChat'">
    <div class="admin-shell">
        <nav class="admin-nav">
            <span class="wordmark">ChitChat</span>

            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Overview</a>
            <a href="{{ route('admin.users') }}" class="{{ request()->routeIs('admin.users') ? 'active' : '' }}">Users</a>
            <a href="{{ route('admin.groups') }}" class="{{ request()->routeIs('admin.groups') ? 'active' : '' }}">Groups</a>
            <a href="{{ route('admin.reports') }}" class="{{ request()->routeIs('admin.reports') ? 'active' : '' }}">Reports</a>

            <hr style="border:none; border-top:1px solid var(--color-border); margin:18px 0;">
            <a href="{{ route('chat.index') }}">← Back to ChitChat</a>
        </nav>

        <main class="admin-main">
            {{ $slot }}
        </main>
    </div>
</x-layout>
