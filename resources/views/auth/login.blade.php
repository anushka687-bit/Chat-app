<x-layout :title="'Log in — ChitChat'">
    <div class="auth-shell">
        <div class="auth-card">
            <div class="wordmark">ChitChat</div>
            <h1>Welcome back</h1>
            <p class="subtitle">Log in to pick up right where you left off.</p>

            @session('status')
                <div class="status-banner">{{ $value }}</div>
            @endsession

            @error('email')
                <div class="status-banner" style="background: var(--color-danger-soft); color: var(--color-danger);">
                    {{ $message }}
                </div>
            @enderror

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <div class="field-group">
                    <label for="email">Email address</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
                </div>

                <div class="field-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <div class="flex items-center justify-between mt-12" style="margin-bottom: 18px;">
                    <label class="flex items-center gap-8" style="text-transform: none; font-weight: 500; font-size: 13px; margin: 0;">
                        <input type="checkbox" name="remember" style="width: auto;"> Remember me
                    </label>
                    <a href="{{ route('password.request') }}" class="text-sm" style="color: var(--color-accent); font-weight: 600;">Forgot password?</a>
                </div>

                <button type="submit" class="btn btn-primary">Log in</button>
            </form>

            <p class="auth-footer">New to ChitChat? <a href="{{ route('register') }}">Create an account</a></p>
        </div>
    </div>
</x-layout>
