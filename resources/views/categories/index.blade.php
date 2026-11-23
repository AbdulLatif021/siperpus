@extends('layouts.app')

@section('title', 'Kategori')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight">Kategori buku</h1>
            <p class="mt-1 text-slate-600">Kelompokkan koleksi agar mudah ditemukan.</p>
        </div>
        <a href="{{ route('categories.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Tambah kategori</a>
    </div>
    <form method="GET" class="mb-4 flex gap-2">
        <input name="search" value="{{ $search }}" placeholder="Cari nama kategori" class="w-full max-w-sm rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
        <button class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold hover:bg-slate-50">Cari</button>
    </form>
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Nama</th><th class="px-5 py-3">Deskripsi</th><th class="px-5 py-3">Judul buku</th><th class="px-5 py-3 text-right">Aksi</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($categories as $category)
                    <tr>
                        <td class="px-5 py-4 font-medium">{{ $category->name }}</td>
                        <td class="px-5 py-4 text-slate-600">{{ $category->description ?: '—' }}</td>
                        <td class="px-5 py-4">{{ $category->books_count }}</td>
                        <td class="px-5 py-4"><div class="flex justify-end gap-3">
                            <a class="font-semibold text-indigo-700 hover:text-indigo-900" href="{{ route('categories.edit', $category) }}">Ubah</a>
                            <form method="POST" action="{{ route('categories.destroy', $category) }}" data-api-url="{{ route('v1.categories.destroy', $category) }}" data-api-method="DELETE" data-api-success-url="{{ route('categories.index') }}" onsubmit="return confirm('Hapus kategori ini?')">@csrf @method('DELETE')<button class="font-semibold text-rose-700 hover:text-rose-900">Hapus</button></form>
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-10 text-center text-slate-500">Belum ada kategori.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $categories->links() }}</div>
@endsection
