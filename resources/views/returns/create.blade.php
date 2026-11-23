@extends('layouts.app')
@section('title', 'Proses pengembalian')
@section('content')
    <div class="mb-6"><a href="{{ route('returns.index') }}" class="text-sm font-semibold text-indigo-700">← Riwayat pengembalian</a><h1 class="mt-4 text-3xl font-bold">Proses pengembalian</h1><p class="mt-1 text-slate-600">Pilih item yang diserahkan. Pengembalian parsial dapat dicatat bertahap.</p></div>
    <div class="space-y-5">
        @php($hasPendingItems = false)
        @foreach ($loans as $loan)
            @php($pendingItems = $loan->items->whereNull('returnItem'))
            @if ($pendingItems->isNotEmpty())
                @php($hasPendingItems = true)
                <form method="POST" action="{{ route('returns.store') }}" data-api-url="{{ route('v1.returns.store') }}" data-api-method="POST" data-api-success-url="{{ route('returns.index') }}" data-api-success-message="Pengembalian berhasil dicatat." class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    @csrf
                    <input type="hidden" name="loan_id" value="{{ $loan->id }}">
                    <div class="mb-4 flex flex-wrap items-start justify-between gap-3"><div><h2 class="font-semibold">Peminjaman #{{ $loan->id }} · {{ $loan->member->user->name }}</h2><p class="text-sm text-slate-500">Jatuh tempo {{ $loan->due_date->format('d M Y') }} · {{ $pendingItems->count() }} item belum kembali</p></div><a class="text-sm font-semibold text-indigo-700" href="{{ route('loans.show', $loan) }}">Detail pinjaman</a></div>
                    <div class="grid gap-4 border-t border-slate-100 pt-4 sm:grid-cols-2">
                        <label class="block"><span class="text-sm font-medium">Diproses oleh <span class="text-rose-600">*</span></span><select name="processed_by_user_id" required class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"><option value="">Pilih petugas</option>@foreach ($staff as $user)<option value="{{ $user->id }}" @selected(old('processed_by_user_id') == $user->id)>{{ $user->name }} ({{ $user->role->name }})</option>@endforeach</select></label>
                        <label class="block"><span class="text-sm font-medium">Waktu pengembalian <span class="text-rose-600">*</span></span><input type="datetime-local" name="returned_at" value="{{ old('returned_at', now()->format('Y-m-d\TH:i')) }}" required class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"></label>
                    </div>
                    <div class="mt-4 divide-y divide-slate-100 rounded-xl border border-slate-200">
                        @foreach ($pendingItems as $item)
                            <div class="grid gap-3 p-4 sm:grid-cols-12 sm:items-center">
                                <label class="flex items-start gap-3 sm:col-span-5"><input type="checkbox" name="loan_item_ids[]" value="{{ $item->id }}" @checked(in_array($item->id, old('loan_item_ids', []))) class="mt-1 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"><span><span class="block font-medium">{{ $item->bookCopy->book->title }}</span><span class="text-sm text-slate-500">{{ $item->bookCopy->inventory_code }}</span></span></label>
                                <label class="block sm:col-span-3"><span class="text-xs font-medium text-slate-500">Kondisi</span><select name="conditions[{{ $item->id }}]" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"><option value="good" @selected(old('conditions.'.$item->id) === 'good')>Baik</option><option value="damaged" @selected(old('conditions.'.$item->id) === 'damaged')>Rusak</option></select></label>
                                <label class="block sm:col-span-4"><span class="text-xs font-medium text-slate-500">Catatan kondisi</span><input name="item_notes[{{ $item->id }}]" value="{{ old('item_notes.'.$item->id) }}" maxlength="1000" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"></label>
                            </div>
                        @endforeach
                    </div>
                    <label class="mt-4 block"><span class="text-sm font-medium">Catatan transaksi</span><textarea name="notes" rows="2" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">{{ old('notes') }}</textarea></label>
                    <div class="mt-4 flex justify-end"><button @disabled($staff->isEmpty()) class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">Simpan pengembalian</button></div>
                </form>
            @endif
        @endforeach
        @unless ($hasPendingItems)
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-slate-500">Tidak ada item peminjaman aktif yang menunggu pengembalian.</div>
        @endunless
    </div>
@endsection
