<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Simulasi CAT SKD CPNS') · Aku Bisa</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased">
    <header class="bg-blue-900 text-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <span class="grid size-9 place-items-center rounded-full bg-amber-400 font-bold text-blue-950">CAT</span>
                <span class="leading-tight">
                    <span class="block font-semibold">Simulasi SKD CPNS</span>
                    <span class="block text-xs text-blue-200">Computer Assisted Test · Latihan Mandiri</span>
                </span>
            </a>
            @hasSection('header-right')
                @yield('header-right')
            @else
                <nav class="flex gap-1 text-sm font-medium">
                    <a href="{{ route('home') }}"
                       class="rounded-lg px-3 py-2 {{ request()->routeIs('home') ? 'bg-white/15' : 'hover:bg-white/10' }}">Tryout</a>
                    <a href="{{ route('bank.index') }}"
                       class="rounded-lg px-3 py-2 {{ request()->routeIs('bank.*') ? 'bg-white/15' : 'hover:bg-white/10' }}">Pembahasan Soal</a>
                </nav>
            @endif
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-6">
        @yield('content')
    </main>

    <footer class="py-6 text-center text-xs text-slate-500">
        Aplikasi latihan mandiri, bukan sistem resmi BKN. Aturan &amp; nilai ambang batas dapat berubah setiap tahun — selalu cek pengumuman resmi di sscasn.bkn.go.id.
    </footer>
</body>
</html>
