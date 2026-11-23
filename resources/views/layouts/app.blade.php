<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-cookie-url" content="{{ route('sanctum.csrf-cookie') }}">
    <meta name="login-url" content="{{ route('login') }}">
    <title>@yield('title', 'SIPERPUS') · SIPERPUS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    @php($currentUser = auth()->user())
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <a href="{{ route('dashboard') }}" class="text-xl font-bold tracking-tight text-indigo-700">SIPERPUS</a>
                <div class="flex items-center gap-4">
                    <div class="text-right">
                        <p class="text-sm font-semibold">{{ $currentUser->name }}</p>
                        <p class="text-xs text-slate-500">{{ $currentUser->role->name }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}"
                        data-api-url="{{ route('v1.auth.logout') }}"
                        data-api-method="POST"
                        data-api-success-url="{{ route('login') }}"
                        data-api-success-message="Anda berhasil keluar.">
                        @csrf
                        <button class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Keluar</button>
                    </form>
                </div>
            </div>
            <nav class="flex flex-wrap gap-2 text-sm font-medium">
                <a href="{{ route('dashboard') }}" @class([
                    'rounded-lg px-3 py-2 transition',
                    'bg-indigo-50 text-indigo-700' => request()->routeIs('dashboard'),
                    'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs('dashboard'),
                ])>Ringkasan</a>
                @if ($currentUser->role->slug === 'admin')
                    @foreach ([
                        'categories.index' => 'Kategori',
                        'books.index' => 'Buku',
                        'copies.index' => 'Eksemplar',
                        'members.index' => 'Anggota',
                        'users.index' => 'Pengguna',
                        'loans.index' => 'Peminjaman',
                        'returns.index' => 'Pengembalian',
                        'access.index' => 'Hak akses',
                    ] as $routeName => $label)
                        <a href="{{ route($routeName) }}" @class([
                            'rounded-lg px-3 py-2 transition',
                            'bg-indigo-50 text-indigo-700' => request()->routeIs($routeName, str_replace('.index', '.*', $routeName)),
                            'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs($routeName, str_replace('.index', '.*', $routeName)),
                        ])>{{ $label }}</a>
                    @endforeach
                @elseif ($currentUser->role->slug === 'petugas')
                    @foreach ([
                        'books.manage' => ['books.index', 'Buku'],
                        'copies.manage' => ['copies.index', 'Eksemplar'],
                        'members.manage' => ['members.index', 'Anggota'],
                        'loans.manage' => ['loans.index', 'Peminjaman'],
                        'returns.manage' => ['returns.index', 'Pengembalian'],
                    ] as $permission => [$routeName, $label])
                        @if ($currentUser->hasPermission($permission))
                            <a href="{{ route($routeName) }}" @class([
                                'rounded-lg px-3 py-2 transition',
                                'bg-indigo-50 text-indigo-700' => request()->routeIs($routeName, str_replace('.index', '.*', $routeName)),
                                'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs($routeName, str_replace('.index', '.*', $routeName)),
                            ])>{{ $label }}</a>
                        @endif
                    @endforeach
                @else
                    @if ($currentUser->hasPermission('catalog.view'))
                        <a href="{{ route('catalog.index') }}" @class([
                            'rounded-lg px-3 py-2 transition',
                            'bg-indigo-50 text-indigo-700' => request()->routeIs('catalog.*'),
                            'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs('catalog.*'),
                        ])>Katalog</a>
                    @endif
                    @if ($currentUser->hasPermission('loans.view-own'))
                        <a href="{{ route('member.loans.index') }}" @class([
                            'rounded-lg px-3 py-2 transition',
                            'bg-indigo-50 text-indigo-700' => request()->routeIs('member.loans.*'),
                            'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! request()->routeIs('member.loans.*'),
                        ])>Peminjaman saya</a>
                    @endif
                @endif
            </nav>
        </div>
    </header>
    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div data-api-feedback aria-live="polite" aria-atomic="true"></div>
        @if (session('success'))
            <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                <p class="font-semibold">Periksa kembali data yang dimasukkan.</p>
                <ul class="mt-2 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>
</body>
</html>
