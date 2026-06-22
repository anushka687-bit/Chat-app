<x-admin-layout :title="'Overview'">
    <h1>Overview</h1>

    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-value">{{ number_format($totalUsers) }}</div>
            <div class="stat-label">Total users</div>
        </div>
        <div class="stat-card">
            <div class="stat-value">{{ number_format($activeUsers) }}</div>
            <div class="stat-label">Active right now</div>
        </div>
        <div class="stat-card">
            <div class="stat-value">{{ number_format($totalGroups) }}</div>
            <div class="stat-label">Total groups</div>
        </div>
        <div class="stat-card">
            <div class="stat-value">{{ number_format($totalMessages) }}</div>
            <div class="stat-label">Total messages</div>
        </div>
        <div class="stat-card">
            <div class="stat-value">{{ number_format($pendingReports) }}</div>
            <div class="stat-label">Pending reports</div>
        </div>
        <div class="stat-card">
            <div class="stat-value">{{ number_format($suspendedUsers) }}</div>
            <div class="stat-label">Suspended users</div>
        </div>
    </div>

    @if ($pendingReports > 0)
        <a href="{{ route('admin.reports') }}" class="btn btn-primary">Review pending reports →</a>
    @endif
</x-admin-layout>
