@extends('layouts.app')
@section('title', 'Buku')
@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div><h1 class="text-3xl font-bold tracking-tight">Katalog buku</h1><p class="mt-1 text-slate-600">Daftar judul buku dan jumlah eksemplarnya.</p></div>
        <a href="{{ route('books.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Tambah buku</a>
    </div>
    <form method="GET" class="mb-4 flex gap-2">
        <input name="search" value="{{ $search }}" placeholder="Cari judul, penulis, atau ISBN" class="w-full max-w-md rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
        <button class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold hover:bg-slate-50">Cari</button>
    </form>
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Buku</th><th class="px-5 py-3">Kategori</th><th class="px-5 py-3">ISBN</th><th class="px-5 py-3">Eksemplar</th><th class="px-5 py-3">Status</th><th class="px-5 py-3"></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($books as $book)
                    <tr>
                        <td class="px-5 py-4"><a href="{{ route('books.show', $book) }}" class="font-semibold text-indigo-700 hover:text-indigo-900">{{ $book->title }}</a><span class="mt-1 block text-slate-500">{{ $book->author }}</span></td>
                        <td class="px-5 py-4">{{ $book->category->name }}</td><td class="px-5 py-4">{{ $book->isbn ?: '—' }}</td><td class="px-5 py-4">{{ $book->copies_count }}</td>
                        <td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $book->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $book->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="px-5 py-4 text-right"><a href="{{ route('books.edit', $book) }}" class="font-semibold text-indigo-700">Ubah</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">Buku tidak ditemukan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $books->links() }}</div>
@endsection
