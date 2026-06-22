<x-layout :title="'Create group — ChitChat'">
    <div class="auth-shell">
        <div class="auth-card" style="max-width: 480px;">
            <a href="{{ route('chat.index') }}" class="text-sm text-muted">← Back to chats</a>
            <h1 class="mt-12">Create a group</h1>
            <p class="subtitle">Add members now or invite them later with a link.</p>

            <form method="POST" action="{{ route('groups.store') }}" enctype="multipart/form-data">
                @csrf

                <div class="field-group">
                    <label for="name">Group name</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus>
                    @error('name')<div class="field-error">{{ $message }}</div>@enderror
                </div>

                <div class="field-group">
                    <label for="description">Description <span style="text-transform:none; font-weight:400;">(optional)</span></label>
                    <textarea id="description" name="description" rows="2" maxlength="1000">{{ old('description') }}</textarea>
                </div>

                <div class="field-group">
                    <label for="image">Group picture <span style="text-transform:none; font-weight:400;">(optional)</span></label>
                    <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
                </div>

                <div class="field-group">
                    <label for="js-member-search">Add members</label>
                    <input type="text" id="js-member-search" placeholder="Search by username…" autocomplete="off">
                    <div id="js-member-results" class="mt-12"></div>
                    <div id="js-selected-members" class="flex gap-8 mt-12" style="flex-wrap:wrap;"></div>
                </div>

                <button type="submit" class="btn btn-primary mt-12">Create group</button>
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
        (function () {
            const searchInput = document.getElementById('js-member-search');
            const resultsBox = document.getElementById('js-member-results');
            const selectedBox = document.getElementById('js-selected-members');
            const selected = new Map();

            function renderSelected() {
                selectedBox.innerHTML = '';
                selected.forEach((user, id) => {
                    const chip = document.createElement('span');
                    chip.className = 'reaction-chip';
                    chip.innerHTML = `${user.display_name} <input type="hidden" name="member_ids[]" value="${id}"> <button type="button" data-id="${id}" style="border:none;background:none;cursor:pointer;">✕</button>`;
                    chip.querySelector('button').onclick = () => { selected.delete(id); renderSelected(); };
                    selectedBox.appendChild(chip);
                });
            }

            let debounce;
            searchInput.addEventListener('input', () => {
                clearTimeout(debounce);
                const q = searchInput.value.trim();
                if (!q) { resultsBox.innerHTML = ''; return; }
                debounce = setTimeout(async () => {
                    const res = await fetch(`/search?q=${encodeURIComponent(q)}`);
                    const data = await res.json();
                    resultsBox.innerHTML = '';
                    data.users.forEach(u => {
                        if (selected.has(u.id)) return;
                        const row = document.createElement('div');
                        row.className = 'user-row';
                        row.style.cursor = 'pointer';
                        row.innerHTML = `<div class="avatar-fallback">${u.display_name.charAt(0).toUpperCase()}</div><div><div class="name">${u.display_name}</div><div class="username">@${u.username}</div></div>`;
                        row.onclick = () => { selected.set(u.id, u); renderSelected(); resultsBox.innerHTML = ''; searchInput.value = ''; };
                        resultsBox.appendChild(row);
                    });
                }, 250);
            });
        })();
    </script>
    @endpush
</x-layout>
