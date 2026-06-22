<x-layout :title="'Set a new password — ChitChat'">
    <div class="auth-shell">
        <div class="auth-card">
            <div class="wordmark">ChitChat</div>
            <h1>Set a new password</h1>
            <p class="subtitle">Choose something you haven't used before.</p>

            @if ($errors->any())
                <div class="status-banner" style="background: var(--color-danger-soft); color: var(--color-danger);">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.store') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $request->route('token') }}">

                <div class="field-group">
                    <label for="email">Email address</label>
                    <input type="email" id="email" name="email" value="{{ old('email', $request->email) }}" required autofocus>
                </div>

                <div class="field-group">
                    <label for="password">New password</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <div class="field-group">
                    <label for="password_confirmation">Confirm new password</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required>
                </div>

                <button type="submit" class="btn btn-primary">Reset password</button>
            </form>
        </div>
    </div>
</x-layout>
