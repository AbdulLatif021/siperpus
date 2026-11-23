@extends('layouts.app')
@section('title', 'Peminjaman #'.$loan->id)
@section('content')
    <div data-api-resource-url="{{ route('v1.member.loans.show', $loan) }}">
    <p data-api-resource-status class="mb-3 text-xs text-slate-500" hidden></p>
    <div class="mb-6"><a href="{{ route('member.loans.index') }}" class="text-sm font-semibold text-indigo-700">← Peminjaman saya</a><h1 class="mt-3 text-3xl font-bold">Peminjaman #{{ $loan->id }}</h1></div>
    <section class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-3">
        <div><p class="text-sm text-slate-500">Tanggal pinjam</p><p class="mt-1 font-semibold" data-api-bind="loan_date" data-api-format="date">{{ $loan->loan_date->format('d M Y') }}</p></div>
        <div><p class="text-sm text-slate-500">Jatuh tempo</p><p class="mt-1 font-semibold" data-api-bind="due_date" data-api-format="date">{{ $loan->due_date->format('d M Y') }}</p></div>
        <div><p class="text-sm text-slate-500">Status</p><p class="mt-1 font-semibold" data-api-bind="status" data-api-format="loan-status">{{ $loan->status === 'completed' ? 'Selesai' : ($loan->due_date->isBefore(today()) ? 'Terlambat' : 'Aktif') }}</p></div>
    </section>
    <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm"><thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Judul</th><th class="px-5 py-3">Kode eksemplar</th><th class="px-5 py-3">Status</th></tr></thead><tbody class="divide-y divide-slate-100" data-api-list="items" data-api-empty-message="Belum ada eksemplar dalam transaksi ini.">
            @foreach ($loan->items as $item)
                <tr><td class="px-5 py-4 font-medium">{{ $item->bookCopy->book->title }}</td><td class="px-5 py-4">{{ $item->bookCopy->inventory_code }}</td><td class="px-5 py-4">{{ $item->returnItem ? 'Dikembalikan' : 'Belum dikembalikan' }}</td></tr>
            @endforeach
            <template data-api-item-template><tr><td class="px-5 py-4 font-medium" data-api-bind="book_copy.book.title"></td><td class="px-5 py-4" data-api-bind="book_copy.inventory_code"></td><td class="px-5 py-4" data-api-bind="return_item.id" data-api-format="return-status"></td></tr></template>
        </tbody></table>
    </section>
    </div>
@endsection
