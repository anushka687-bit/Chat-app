<x-admin-layout :title="'Groups'">
    <h1>Groups</h1>

    <table class="data-table mt-20">
        <thead>
            <tr>
                <th>Group</th>
                <th>Members</th>
                <th>Messages</th>
                <th>Created</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($groups as $group)
                <tr>
                    <td><strong>{{ $group->name }}</strong></td>
                    <td>{{ $group->members_count }}</td>
                    <td>{{ $group->messages_count }}</td>
                    <td>{{ $group->created_at->format('M j, Y') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="mt-20">{{ $groups->links() }}</div>
</x-admin-layout>
