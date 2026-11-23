<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-cookie-url" content="{{ route('sanctum.csrf-cookie') }}">
    <meta name="login-url" content="{{ route('login') }}">
    <title>@yield('title', 'Masuk') · SIPERPUS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-100 px-4 py-10">
    <main class="w-full max-w-md">
        <a href="{{ route('login') }}" class="mb-6 block text-center text-2xl font-bold tracking-tight text-indigo-700">SIPERPUS</a>
        <div data-api-feedback aria-live="polite" aria-atomic="true"></div>
        @if (session('success'))
            <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif
        @yield('content')
    </main>
</body>
</html>
