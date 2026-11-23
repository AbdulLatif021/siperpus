@extends('layouts.app')
@section('title', 'Ringkasan anggota')
@section('content')
    <div data-api-resource-url="{{ route('v1.dashboard.show') }}">
    <p data-api-resource-status class="mb-3 text-xs text-slate-500" hidden></p>
    <div class="mb-8">
        <p class="text-sm font-semibold uppercase tracking-wide text-indigo-700">Area anggota</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight">Halo, {{ auth()->user()->name }}</h1>
        <p class="mt-2 text-slate-600">Lihat katalog dan pantau status peminjaman akun Anda.</p>
    </div>
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div><h2 class="text-lg font-semibold">Peminjaman aktif</h2><p class="text-sm text-slate-500">Status keterlambatan dihitung dari tanggal jatuh tempo.</p></div>
            <a href="{{ route('member.loans.index') }}" class="text-sm font-semibold text-indigo-700">Riwayat saya</a>
        </div>
        <div class="divide-y divide-slate-100" data-api-list="active_loans" data-api-empty-message="Anda tidak memiliki peminjaman aktif.">
            @forelse ($activeLoans as $loan)
                <a href="{{ route('member.loans.show', $loan) }}" class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <span><span class="block font-medium">Peminjaman #{{ $loan->id }}</span><span class="text-sm text-slate-500">{{ $loan->items->count() }} eksemplar · jatuh tempo {{ $loan->due_date->format('d M Y') }}</span></span>
                    <span @class(['rounded-full px-3 py-1 text-xs font-semibold', 'bg-rose-50 text-rose-700' => $loan->due_date->isBefore(today()), 'bg-amber-50 text-amber-700' => ! $loan->due_date->isBefore(today())])>{{ $loan->due_date->isBefore(today()) ? 'Terlambat' : 'Aktif' }}</span>
                </a>
            @empty
                <p class="py-5 text-sm text-slate-500">Anda tidak memiliki peminjaman aktif.</p>
            @endforelse
            <template data-api-item-template>
                <a class="flex flex-wrap items-center justify-between gap-3 py-3"
                    data-api-href-template="{{ route('member.loans.show', '__id__') }}">
                    <span><span class="block font-medium">Peminjaman #<span data-api-bind="id"></span></span><span class="text-sm text-slate-500"><span data-api-bind="items_count"></span> eksemplar · jatuh tempo <span data-api-bind="due_date" data-api-format="date"></span></span></span>
                    <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700" data-api-bind="status" data-api-format="loan-status"></span>
                </a>
            </template>
        </div>
    </section>
    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-3 flex items-center justify-between gap-3"><h2 class="text-lg font-semibold">Riwayat terbaru</h2><a href="{{ route('catalog.index') }}" class="text-sm font-semibold text-indigo-700">Jelajahi katalog</a></div>
        <div class="divide-y divide-slate-100" data-api-list="recent_loans" data-api-empty-message="Belum ada riwayat peminjaman.">
            @forelse ($recentLoans as $loan)
                <a href="{{ route('member.loans.show', $loan) }}" class="flex flex-wrap justify-between gap-2 py-3"><span>Peminjaman #{{ $loan->id }} · {{ $loan->loan_date->format('d M Y') }}</span><span class="text-sm text-slate-500">{{ $loan->items_count }} eksemplar · {{ $loan->status === 'active' ? 'Aktif' : 'Selesai' }}</span></a>
            @empty
                <p class="py-4 text-sm text-slate-500">Belum ada riwayat peminjaman.</p>
            @endforelse
            <template data-api-item-template>
                <a class="flex flex-wrap justify-between gap-2 py-3"
                    data-api-href-template="{{ route('member.loans.show', '__id__') }}">
                    <span>Peminjaman #<span data-api-bind="id"></span> · <span data-api-bind="loan_date" data-api-format="date"></span></span>
                    <span class="text-sm text-slate-500"><span data-api-bind="items_count"></span> eksemplar · <span data-api-bind="status" data-api-format="loan-status"></span></span>
                </a>
            </template>
        </div>
    </section>
    </div>
@endsection
