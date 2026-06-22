<x-admin-layout :title="'Reports'">
    <h1>Reports</h1>

    <div class="flex gap-8 mt-12">
        @foreach (['pending', 'reviewed', 'dismissed', 'all'] as $s)
            <a href="{{ route('admin.reports', ['status' => $s]) }}" class="btn btn-sm {{ $status === $s ? 'btn-primary' : 'btn-secondary' }}">
                {{ ucfirst($s) }}
            </a>
        @endforeach
    </div>

    <div class="mt-20" style="display:flex; flex-direction:column; gap:12px;">
        @forelse ($reports as $report)
            <div class="stat-card">
                <div class="flex justify-between items-center">
                    <div>
                        <span class="status-pill {{ $report->status }}">{{ $report->status }}</span>
                        <strong class="mt-12" style="display:block; margin-top:8px;">
                            {{ str($report->reason)->replace('_', ' ')->headline() }}
                        </strong>
                    </div>
                    <span class="text-faint text-sm">{{ $report->created_at->diffForHumans() }}</span>
                </div>

                <p class="text-sm mt-12">
                    Reported by <strong>{{ $report->reporter->profile_name }}</strong>
                    @if ($report->reportedUser)
                        against <strong>{{ $report->reportedUser->profile_name }}</strong>
                    @endif
                </p>

                @if ($report->reportedMessage)
                    <div class="reply-preview mt-12">{{ $report->reportedMessage->message_content }}</div>
                @endif

                @if ($report->details)
                    <p class="text-sm text-muted mt-12">{{ $report->details }}</p>
                @endif

                @if ($report->status === 'pending')
                    <form method="POST" action="{{ route('admin.reports.update', $report) }}" class="flex gap-8 mt-12">
                        @csrf @method('PUT')
                        <input type="hidden" name="status" value="reviewed">
                        <button type="submit" class="btn btn-secondary btn-sm">Mark reviewed</button>
                    </form>
                    <form method="POST" action="{{ route('admin.reports.update', $report) }}" class="flex gap-8 mt-12" style="display:inline;">
                        @csrf @method('PUT')
                        <input type="hidden" name="status" value="dismissed">
                        <button type="submit" class="btn btn-ghost btn-sm">Dismiss</button>
                    </form>
                    @if ($report->reportedMessage)
                        <form method="POST" action="{{ route('admin.reports.remove-message', $report) }}" class="mt-12" style="display:inline;">
                            @csrf
                            <button type="submit" class="btn btn-danger btn-sm">Remove message</button>
                        </form>
                    @endif
                @endif
            </div>
        @empty
            <p class="text-faint text-sm">No reports here.</p>
        @endforelse
    </div>

    <div class="mt-20">{{ $reports->links() }}</div>
</x-admin-layout>
