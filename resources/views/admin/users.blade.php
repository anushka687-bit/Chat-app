<x-admin-layout :title="'Users'">
    <h1>Users</h1>

    <form method="GET" class="mt-12" style="max-width:360px;">
        <input type="text" name="q" value="{{ $search }}" placeholder="Search by username or email…">
    </form>

    <table class="data-table mt-20">
        <thead>
            <tr>
                <th>User</th>
                <th>Email</th>
                <th>Joined</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($users as $u)
                <tr>
                    <td>
                        <strong>{{ $u->profile_name }}</strong><br>
                        <span class="text-faint">{{ '@'.$u->username }}</span>
                    </td>
                    <td>{{ $u->email }}</td>
                    <td>{{ $u->created_at->format('M j, Y') }}</td>
                    <td>
                        <span class="status-pill {{ $u->is_suspended ? 'suspended' : 'active' }}">
                            {{ $u->is_suspended ? 'Suspended' : 'Active' }}
                        </span>
                    </td>
                    <td>
                        <div class="flex gap-8">
                            @if ($u->is_suspended)
                                <form method="POST" action="{{ route('admin.users.unsuspend', $u) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-secondary btn-sm">Unsuspend</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.users.suspend', $u) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-secondary btn-sm">Suspend</button>
                                </form>
                            @endif
                            @unless ($u->is_admin)
                                <form method="POST" action="{{ route('admin.users.destroy', $u) }}" onsubmit="return confirm('Permanently delete this account? Their messages will remain, shown as Deleted User.');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            @endunless
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="mt-20">{{ $users->links() }}</div>
</x-admin-layout>
