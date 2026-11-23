@extends('layouts.guest')
@section('title', 'Masuk')
@section('content')
    <section class="rounded-2xl border border-slate-200 bg-white p-7 shadow-sm">
        <h1 class="text-2xl font-bold">Masuk ke akun</h1>
        <p class="mt-1 text-sm text-slate-600">Gunakan email dan kata sandi akun perpustakaan.</p>
        <form method="POST" action="{{ route('login.store') }}"
            data-api-url="{{ route('v1.auth.login') }}"
            data-api-method="POST"
            data-api-success-url="{{ route('dashboard') }}"
            data-api-success-message="Login berhasil."
            data-api-login
            class="mt-6 space-y-5">
            @csrf
            <label class="block"><span class="text-sm font-medium">Email</span><input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"></label>
            <label class="block"><span class="text-sm font-medium">Kata sandi</span><input type="password" name="password" required autocomplete="current-password" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"></label>
            <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">Ingat saya di perangkat ini</label>
            <button class="w-full rounded-lg bg-indigo-600 px-4 py-3 text-sm font-semibold text-white hover:bg-indigo-700">Masuk</button>
        </form>
    </section>
@endsection
