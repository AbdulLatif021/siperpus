@extends('layouts.app')
@section('title', 'Pengembalian')
@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div><h1 class="text-3xl font-bold tracking-tight">Pengembalian</h1><p class="mt-1 text-slate-600">Riwayat pengembalian dan kondisi eksemplar.</p></div>
        <a href="{{ route('returns.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Proses pengembalian</a>
    </div>
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm"><thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Transaksi</th><th class="px-5 py-3">Anggota</th><th class="px-5 py-3">Waktu</th><th class="px-5 py-3">Item</th><th class="px-5 py-3">Petugas</th></tr></thead><tbody class="divide-y divide-slate-100">
            @forelse ($returns as $return)
                <tr><td class="px-5 py-4"><a href="{{ route('returns.show', $return) }}" class="font-semibold text-indigo-700">#{{ $return->id }}</a></td><td class="px-5 py-4">{{ $return->items->first()?->loanItem?->loan?->member?->user?->name ?: '—' }}</td><td class="px-5 py-4">{{ $return->returned_at->format('d M Y H:i') }}</td><td class="px-5 py-4">{{ $return->items_count }}</td><td class="px-5 py-4">{{ $return->processedByUser->name }}</td></tr>
            @empty
                <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">Belum ada pengembalian.</td></tr>
            @endforelse
        </tbody></table>
    </div>
    <div class="mt-4">{{ $returns->links() }}</div>
@endsection
