@extends('layouts.app')

@section('title', 'Ringkasan')

@section('content')
    <div data-api-resource-url="{{ route('v1.dashboard.show') }}">
    <p data-api-resource-status class="mb-3 text-xs text-slate-500" hidden></p>
    <div class="mb-8">
        <p class="text-sm font-semibold uppercase tracking-wide text-indigo-700">Sistem Informasi Perpustakaan</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight">Ringkasan SIPERPUS</h1>
        <p class="mt-2 text-slate-600">Kelola koleksi, anggota, serta transaksi perpustakaan.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            ['label' => 'Judul buku', 'value' => $bookCount, 'key' => 'metrics.book_count', 'href' => route('books.index')],
            ['label' => 'Kategori', 'value' => $categoryCount, 'key' => 'metrics.category_count', 'href' => route('categories.index')],
            ['label' => 'Anggota', 'value' => $memberCount, 'key' => 'metrics.member_count', 'href' => route('members.index')],
            ['label' => 'Peminjaman aktif', 'value' => $activeLoanCount, 'key' => 'metrics.active_loan_count', 'href' => route('loans.index')],
        ] as $card)
            <a href="{{ $card['href'] }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <p class="text-sm font-medium text-slate-500">{{ $card['label'] }}</p>
                <p class="mt-3 text-3xl font-bold" data-api-bind="{{ $card['key'] }}">{{ $card['value'] }}</p>
            </a>
        @endforeach
    </div>

    <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold">Transaksi terbaru</h2>
                <p class="text-sm text-slate-500">Lima peminjaman terakhir yang tercatat.</p>
            </div>
            <a href="{{ route('loans.index') }}" class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">Lihat semua</a>
        </div>
        <div data-api-list="recent_loans" data-api-empty-message="Belum ada transaksi peminjaman.">
            @forelse ($recentLoans as $loan)
                <a href="{{ route('loans.show', $loan) }}" class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 py-3 first:border-0">
                    <span>
                        <span class="block font-medium">{{ $loan->member->user->name }}</span>
                        <span class="text-sm text-slate-500">{{ $loan->items->count() }} eksemplar · {{ $loan->loan_date->format('d M Y') }}</span>
                    </span>
                    <span @class([
                        'rounded-full px-3 py-1 text-xs font-semibold',
                        'bg-amber-50 text-amber-700' => $loan->status === 'active',
                        'bg-emerald-50 text-emerald-700' => $loan->status === 'completed',
                    ])>{{ $loan->status === 'active' ? 'Aktif' : 'Selesai' }}</span>
                </a>
            @empty
                <p class="border-t border-slate-100 py-4 text-sm text-slate-500">Belum ada transaksi peminjaman.</p>
            @endforelse
            <template data-api-item-template>
                <a class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 py-3 first:border-0"
                    data-api-href-template="{{ route('loans.show', '__id__') }}">
                    <span>
                        <span class="block font-medium" data-api-bind="member.name"></span>
                        <span class="text-sm text-slate-500"><span data-api-bind="items_count"></span> eksemplar · <span data-api-bind="loan_date" data-api-format="date"></span></span>
                    </span>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold" data-api-bind="status" data-api-format="loan-status"></span>
                </a>
            </template>
        </div>
    </section>
    </div>
@endsection
