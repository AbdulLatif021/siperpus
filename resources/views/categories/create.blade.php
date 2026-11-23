@extends('layouts.app')
@section('title', 'Tambah kategori')
@section('content')
    <div class="mx-auto max-w-2xl">
        <a href="{{ route('categories.index') }}" class="text-sm font-semibold text-indigo-700">← Kembali ke kategori</a>
        <h1 class="mt-4 text-3xl font-bold">Tambah kategori</h1>
        <form method="POST" action="{{ route('categories.store') }}" data-api-url="{{ route('v1.categories.store') }}" data-api-method="POST" data-api-success-url="{{ route('categories.index') }}" class="mt-6 space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf
            <label class="block"><span class="text-sm font-medium">Nama kategori <span class="text-rose-600">*</span></span><input name="name" value="{{ old('name') }}" required maxlength="100" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">@error('name')<span class="mt-1 block text-sm text-rose-700">{{ $message }}</span>@enderror</label>
            <label class="block"><span class="text-sm font-medium">Deskripsi</span><textarea name="description" rows="4" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">{{ old('description') }}</textarea></label>
            <div class="flex justify-end"><button class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan kategori</button></div>
        </form>
    </div>
@endsection
