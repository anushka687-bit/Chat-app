<!DOCTYPE html>
<html lang="en" data-theme="{{ auth()->check() ? auth()->user()->theme_preference : 'light' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'ChitChat' }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Fraunces:ital,wght@1,600;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">

    @auth
    <script>
        window.ChitChat = {
            userId: {{ auth()->id() }},
            csrfToken: '{{ csrf_token() }}',
            reverb: {
                key: '{{ config('broadcasting.connections.reverb.key') }}',
                host: '{{ config('broadcasting.connections.reverb.options.host') }}',
                port: {{ config('broadcasting.connections.reverb.options.port', 8080) }},
                scheme: '{{ config('broadcasting.connections.reverb.options.scheme', 'http') }}',
            },
        };
    </script>
    @endauth

    @stack('head')
</head>
<body>
    {{ $slot }}

    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <script src="{{ asset('js/echo-setup.js') }}"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
