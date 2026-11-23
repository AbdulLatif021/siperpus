@extends('layouts.app')
@section('title', 'Peminjaman #'.$loan->id)
@section('content')
    <div data-api-resource-url="{{ route('v1.loans.show', $loan) }}">
    <p data-api-resource-status class="mb-3 text-xs text-slate-500" hidden></p>
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div><a href="{{ route('loans.index') }}" class="text-sm font-semibold text-indigo-700">← Daftar peminjaman</a><h1 class="mt-3 text-3xl font-bold">Peminjaman #{{ $loan->id }}</h1><p class="mt-1 text-slate-600"><span data-api-bind="member.name">{{ $loan->member->user->name }}</span> · {{ $loan->member->member_no }}</p></div>
        @if ($loan->status === 'active')<a href="{{ route('returns.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white">Proses pengembalian</a>@endif
    </div>
    <section class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-4">
        <div><p class="text-sm text-slate-500">Tanggal pinjam</p><p class="mt-1 font-semibold" data-api-bind="loan_date" data-api-format="date">{{ $loan->loan_date->format('d M Y') }}</p></div>
        <div><p class="text-sm text-slate-500">Jatuh tempo</p><p class="mt-1 font-semibold" data-api-bind="due_date" data-api-format="date">{{ $loan->due_date->format('d M Y') }}</p></div>
        <div><p class="text-sm text-slate-500">Petugas</p><p class="mt-1 font-semibold" data-api-bind="processed_by.name">{{ $loan->processedByUser->name }}</p></div>
        <div><p class="text-sm text-slate-500">Status</p><p class="mt-1 font-semibold" data-api-bind="status" data-api-format="loan-status">{{ $loan->status === 'completed' ? 'Selesai' : ($loan->due_date->isBefore(today()) ? 'Terlambat' : 'Aktif') }}</p></div>
    </section>
    <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4"><h2 class="font-semibold">Daftar eksemplar</h2></div>
        <table class="min-w-full divide-y divide-slate-200 text-sm"><thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Judul</th><th class="px-5 py-3">Kode inventaris</th><th class="px-5 py-3">Status pengembalian</th><th class="px-5 py-3">Kondisi</th></tr></thead><tbody class="divide-y divide-slate-100" data-api-list="items" data-api-empty-message="Belum ada eksemplar dalam transaksi ini.">
            @foreach ($loan->items as $item)
                <tr><td class="px-5 py-4 font-medium">{{ $item->bookCopy->book->title }}</td><td class="px-5 py-4">{{ $item->bookCopy->inventory_code }}</td><td class="px-5 py-4">{{ $item->returnItem ? 'Dikembalikan '.$item->returnItem->loanReturn->returned_at->format('d M Y H:i') : 'Belum dikembalikan' }}</td><td class="px-5 py-4">{{ $item->returnItem ? ucfirst($item->returnItem->condition_on_return) : '—' }}</td></tr>
            @endforeach
            <template data-api-item-template><tr><td class="px-5 py-4 font-medium" data-api-bind="book_copy.book.title"></td><td class="px-5 py-4" data-api-bind="book_copy.inventory_code"></td><td class="px-5 py-4" data-api-bind="return_item.id" data-api-format="return-status"></td><td class="px-5 py-4" data-api-bind="return_item.condition_on_return" data-api-format="condition"></td></tr></template>
        </tbody></table>
    </section>
    @if ($loan->notes)<p class="mt-4 text-sm text-slate-600">Catatan: {{ $loan->notes }}</p>@endif
    </div>
@endsection
