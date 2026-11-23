@extends('layouts.app')
@section('title', 'Catat peminjaman')
@section('content')
    <div class="mx-auto max-w-4xl">
        <a href="{{ route('loans.index') }}" class="text-sm font-semibold text-indigo-700">← Kembali ke peminjaman</a>
        <h1 class="mt-4 text-3xl font-bold">Catat peminjaman</h1>
        <p class="mt-1 text-slate-600">Pilih anggota aktif dan satu atau lebih eksemplar yang tersedia.</p>
        <form method="POST" action="{{ route('loans.store') }}" data-api-url="{{ route('v1.loans.store') }}" data-api-method="POST" data-api-success-url="{{ route('loans.index') }}" data-api-success-message="Peminjaman berhasil dicatat." class="mt-6 space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf
            <div class="grid gap-5 sm:grid-cols-2">
                <label class="block"><span class="text-sm font-medium">Anggota <span class="text-rose-600">*</span></span><select name="member_id" required class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"><option value="">Pilih anggota aktif</option>@foreach ($members as $member)<option value="{{ $member->id }}" @selected(old('member_id') == $member->id)>{{ $member->member_no }} — {{ $member->user->name }}</option>@endforeach</select></label>
                <label class="block"><span class="text-sm font-medium">Diproses oleh <span class="text-rose-600">*</span></span><select name="processed_by_user_id" required class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"><option value="">Pilih petugas</option>@foreach ($staff as $user)<option value="{{ $user->id }}" @selected(old('processed_by_user_id') == $user->id)>{{ $user->name }} ({{ $user->role->name }})</option>@endforeach</select></label>
                <label class="block"><span class="text-sm font-medium">Tanggal pinjam <span class="text-rose-600">*</span></span><input type="date" name="loan_date" value="{{ old('loan_date', now()->toDateString()) }}" required class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"></label>
                <label class="block"><span class="text-sm font-medium">Jatuh tempo <span class="text-rose-600">*</span></span><input type="date" name="due_date" value="{{ old('due_date', now()->addDays(7)->toDateString()) }}" required class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"></label>
            </div>
            <fieldset>
                <legend class="text-sm font-semibold">Eksemplar tersedia <span class="text-rose-600">*</span></legend>
                <div class="mt-2 max-h-80 divide-y divide-slate-100 overflow-y-auto rounded-xl border border-slate-200">
                    @forelse ($copies as $copy)
                        <label class="flex cursor-pointer items-center gap-3 px-4 py-3 hover:bg-slate-50"><input type="checkbox" name="book_copy_ids[]" value="{{ $copy->id }}" @checked(in_array($copy->id, old('book_copy_ids', []))) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"><span><span class="block font-medium">{{ $copy->book->title }}</span><span class="text-sm text-slate-500">{{ $copy->inventory_code }}</span></span></label>
                    @empty
                        <p class="px-4 py-5 text-sm text-slate-500">Tidak ada eksemplar tersedia. Tambahkan atau aktifkan eksemplar terlebih dahulu.</p>
                    @endforelse
                </div>
            </fieldset>
            <label class="block"><span class="text-sm font-medium">Catatan</span><textarea name="notes" rows="3" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">{{ old('notes') }}</textarea></label>
            <div class="flex justify-end"><button @disabled($copies->isEmpty() || $members->isEmpty() || $staff->isEmpty()) class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">Simpan peminjaman</button></div>
        </form>
    </div>
@endsection
