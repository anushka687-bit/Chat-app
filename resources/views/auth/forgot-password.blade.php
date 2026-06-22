<x-layout :title="'Reset password — ChitChat'">
    <div class="auth-shell">
        <div class="auth-card">
            <div class="wordmark">ChitChat</div>
            <h1>Reset your password</h1>
            <p class="subtitle">Enter your email and we'll send a reset link.</p>

            @session('status')
                <div class="status-banner">{{ $value }}</div>
            @endsession

            @error('email')
                <div class="status-banner" style="background: var(--color-danger-soft); color: var(--color-danger);">
                    {{ $message }}
                </div>
            @enderror

            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <div class="field-group">
                    <label for="email">Email address</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
                </div>
                <button type="submit" class="btn btn-primary">Send reset link</button>
            </form>

            <p class="auth-footer"><a href="{{ route('login') }}">Back to login</a></p>
        </div>
    </div>
</x-layout>
