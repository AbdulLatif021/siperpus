@extends('layouts.app')
@section('title', 'Pengembalian #'.$loanReturn->id)
@section('content')
    <div data-api-resource-url="{{ route('v1.returns.show', $loanReturn) }}">
    <p data-api-resource-status class="mb-3 text-xs text-slate-500" hidden></p>
    <div class="mb-6"><a href="{{ route('returns.index') }}" class="text-sm font-semibold text-indigo-700">← Riwayat pengembalian</a><h1 class="mt-3 text-3xl font-bold">Pengembalian #{{ $loanReturn->id }}</h1><p class="mt-1 text-slate-600"><span data-api-bind="returned_at" data-api-format="date">{{ $loanReturn->returned_at->format('d M Y H:i') }}</span> · Diproses oleh <span data-api-bind="processed_by.name">{{ $loanReturn->processedByUser->name }}</span></p></div>
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm"><thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Anggota</th><th class="px-5 py-3">Judul</th><th class="px-5 py-3">Kode inventaris</th><th class="px-5 py-3">Kondisi</th><th class="px-5 py-3">Catatan</th></tr></thead><tbody class="divide-y divide-slate-100" data-api-list="items" data-api-empty-message="Belum ada item pengembalian.">
            @foreach ($loanReturn->items as $item)
                <tr><td class="px-5 py-4">{{ $item->loanItem->loan->member->user->name }}</td><td class="px-5 py-4 font-medium">{{ $item->loanItem->bookCopy->book->title }}</td><td class="px-5 py-4">{{ $item->loanItem->bookCopy->inventory_code }}</td><td class="px-5 py-4">{{ $item->condition_on_return === 'good' ? 'Baik' : 'Rusak' }}</td><td class="px-5 py-4">{{ $item->notes ?: '—' }}</td></tr>
            @endforeach
            <template data-api-item-template><tr><td class="px-5 py-4" data-api-bind="loan_item.member_name"></td><td class="px-5 py-4 font-medium" data-api-bind="loan_item.book_title"></td><td class="px-5 py-4" data-api-bind="loan_item.inventory_code"></td><td class="px-5 py-4" data-api-bind="condition_on_return" data-api-format="condition"></td><td class="px-5 py-4" data-api-bind="notes"></td></tr></template>
        </tbody></table>
    </section>
    @if ($loanReturn->notes)<p class="mt-4 text-sm text-slate-600">Catatan transaksi: {{ $loanReturn->notes }}</p>@endif
    </div>
@endsection
