<!DOCTYPE html>
<html lang="id" class="h-full bg-canvas">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') — {{ $businessName }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-canvas font-sans text-ink antialiased">
    <div class="flex min-h-screen items-center justify-center px-4 py-10">
        <main class="w-full max-w-md">
            <div class="text-center">
                <div class="mx-auto flex size-14 items-center justify-center rounded-3xl bg-ink text-2xl font-bold text-white">
                    {{ mb_strtoupper(mb_substr($businessName, 0, 1)) }}
                </div>
                <h1 class="mt-4 text-2xl font-bold tracking-tight">{{ $businessName }}</h1>
                <p class="mt-1 text-sm text-muted">Kelola warung dengan sederhana.</p>
            </div>

            @yield('content')

            <p class="mt-8 text-center text-xs text-muted">
                {{ $businessTimezone }} · {{ $currency }}
            </p>
        </main>
    </div>
</body>
</html>
