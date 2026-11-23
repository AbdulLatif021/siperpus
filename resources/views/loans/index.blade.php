@extends('layouts.app')
@section('title', 'Peminjaman')
@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div><h1 class="text-3xl font-bold tracking-tight">Peminjaman</h1><p class="mt-1 text-slate-600">Riwayat transaksi pinjam dan status setiap transaksi.</p></div>
        <a href="{{ route('loans.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Catat peminjaman</a>
    </div>
    <form method="GET" class="mb-4 flex gap-2"><input name="search" value="{{ $search }}" placeholder="Cari nama atau nomor anggota" class="w-full max-w-md rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"><button class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold">Cari</button></form>
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Transaksi</th><th class="px-5 py-3">Anggota</th><th class="px-5 py-3">Tanggal pinjam</th><th class="px-5 py-3">Jatuh tempo</th><th class="px-5 py-3">Eksemplar</th><th class="px-5 py-3">Status</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($loans as $loan)
                    <tr><td class="px-5 py-4"><a href="{{ route('loans.show', $loan) }}" class="font-semibold text-indigo-700">#{{ $loan->id }}</a></td><td class="px-5 py-4">{{ $loan->member->user->name }}<span class="mt-1 block text-slate-500">{{ $loan->member->member_no }}</span></td><td class="px-5 py-4">{{ $loan->loan_date->format('d M Y') }}</td><td class="px-5 py-4">{{ $loan->due_date->format('d M Y') }}</td><td class="px-5 py-4">{{ $loan->items_count }}</td><td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $loan->status === 'active' ? ($loan->due_date->isBefore(today()) ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') : 'bg-emerald-50 text-emerald-700' }}">{{ $loan->status === 'completed' ? 'Selesai' : ($loan->due_date->isBefore(today()) ? 'Terlambat' : 'Aktif') }}</span></td></tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada transaksi peminjaman.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $loans->links() }}</div>
@endsection
