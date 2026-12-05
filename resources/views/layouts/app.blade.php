<!DOCTYPE html>
<html lang="id" class="h-full bg-canvas">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ $businessName }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-canvas font-sans text-ink antialiased">
    <div class="mx-auto flex min-h-screen w-full max-w-3xl flex-col">
        <header class="sticky top-0 z-20 border-b border-stone-200/80 bg-canvas/95 backdrop-blur">
            <div class="flex items-center justify-between gap-3 px-4 py-3">
                <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-ink text-sm font-bold text-white">
                        {{ mb_strtoupper(mb_substr($businessName, 0, 1)) }}
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-semibold">{{ $businessName }}</span>
                        <span class="block truncate text-xs text-muted">
                            {{ auth()->user()->role->label() }} · {{ auth()->user()->name }}
                        </span>
                    </span>
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-xl px-3 py-2 text-xs font-semibold text-muted transition hover:bg-white hover:text-ink">
                        Keluar
                    </button>
                </form>
            </div>
        </header>

        <main class="flex-1 px-4 pb-28 pt-5">
            @if (session('success'))
                <x-alert variant="success" class="mb-4">{{ session('success') }}</x-alert>
            @endif

            @if (session('error'))
                <x-alert variant="error" class="mb-4">{{ session('error') }}</x-alert>
            @endif

            @if ($errors->any() && ! $errors->has('email') && ! $errors->has('password') && ! $errors->has('current_password'))
                <x-alert variant="error" class="mb-4">
                    Periksa kembali data yang Anda masukkan.
                </x-alert>
            @endif

            @yield('content')
        </main>

        <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-stone-200 bg-white/95 backdrop-blur" aria-label="Navigasi utama">
            <div class="mx-auto grid max-w-3xl {{ auth()->user()->isAdmin() ? 'grid-cols-5' : 'grid-cols-4' }} gap-1 px-2 py-2">
                <a href="{{ route('dashboard') }}" class="flex min-h-12 flex-col items-center justify-center rounded-2xl px-2 text-xs font-semibold transition {{ request()->routeIs('dashboard') ? 'bg-sage text-ink' : 'text-muted hover:bg-canvas hover:text-ink' }}">
                    Dashboard
                </a>

                <a href="{{ route('cashier.index') }}" class="flex min-h-12 flex-col items-center justify-center rounded-2xl px-2 text-xs font-semibold transition {{ request()->routeIs('cashier.*') ? 'bg-sage text-ink' : 'text-muted hover:bg-canvas hover:text-ink' }}">
                    Kasir
                </a>

                @if (auth()->user()->isAdmin())
                    <a href="{{ route('products.index') }}" class="flex min-h-12 flex-col items-center justify-center rounded-2xl px-2 text-xs font-semibold transition {{ request()->routeIs('products.*') ? 'bg-sage text-ink' : 'text-muted hover:bg-canvas hover:text-ink' }}">
                        Produk
                    </a>
                    <a href="{{ route('users.index') }}" class="flex min-h-12 flex-col items-center justify-center rounded-2xl px-2 text-xs font-semibold transition {{ request()->routeIs('users.*') ? 'bg-sage text-ink' : 'text-muted hover:bg-canvas hover:text-ink' }}">
                        Pengguna
                    </a>
                @else
                    <a href="{{ route('profile.edit') }}" class="flex min-h-12 flex-col items-center justify-center rounded-2xl px-2 text-xs font-semibold transition {{ request()->routeIs('profile.*') ? 'bg-sage text-ink' : 'text-muted hover:bg-canvas hover:text-ink' }}">
                        Profil
                    </a>
                @endif

                <a href="{{ route('more') }}" class="flex min-h-12 flex-col items-center justify-center rounded-2xl px-2 text-xs font-semibold transition {{ request()->routeIs('more') ? 'bg-sage text-ink' : 'text-muted hover:bg-canvas hover:text-ink' }}">
                    Lainnya
                </a>
            </div>
        </nav>
    </div>
</body>
</html>
