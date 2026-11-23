@extends('layouts.app')
@section('title', 'Peminjaman saya')
@section('content')
    <div class="mb-6"><h1 class="text-3xl font-bold tracking-tight">Peminjaman saya</h1><p class="mt-1 text-slate-600">Riwayat ini hanya memuat transaksi akun Anda.</p></div>
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Transaksi</th><th class="px-5 py-3">Tanggal pinjam</th><th class="px-5 py-3">Jatuh tempo</th><th class="px-5 py-3">Eksemplar</th><th class="px-5 py-3">Status</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($loans as $loan)
                    <tr><td class="px-5 py-4"><a href="{{ route('member.loans.show', $loan) }}" class="font-semibold text-indigo-700">#{{ $loan->id }}</a></td><td class="px-5 py-4">{{ $loan->loan_date->format('d M Y') }}</td><td class="px-5 py-4">{{ $loan->due_date->format('d M Y') }}</td><td class="px-5 py-4">{{ $loan->items_count }}</td><td class="px-5 py-4">{{ $loan->status === 'completed' ? 'Selesai' : ($loan->due_date->isBefore(today()) ? 'Terlambat' : 'Aktif') }}</td></tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">Belum ada riwayat peminjaman.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $loans->links() }}</div>
@endsection
