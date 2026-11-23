@extends('layouts.app')
@section('title', 'Eksemplar')
@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div><h1 class="text-3xl font-bold tracking-tight">Eksemplar buku</h1><p class="mt-1 text-slate-600">Kelola kode inventaris dan kondisi setiap buku fisik.</p></div>
        <a href="{{ route('copies.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Tambah eksemplar</a>
    </div>
    <form method="GET" class="mb-4 flex gap-2"><input name="search" value="{{ $search }}" placeholder="Cari kode inventaris atau judul buku" class="w-full max-w-md rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"><button class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold hover:bg-slate-50">Cari</button></form>
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Kode inventaris</th><th class="px-5 py-3">Judul</th><th class="px-5 py-3">Diperoleh</th><th class="px-5 py-3">Status</th><th class="px-5 py-3"></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($copies as $copy)
                    <tr><td class="px-5 py-4 font-medium">{{ $copy->inventory_code }}</td><td class="px-5 py-4"><a class="text-indigo-700 hover:underline" href="{{ route('books.show', $copy->book) }}">{{ $copy->book->title }}</a></td><td class="px-5 py-4">{{ $copy->acquired_at?->format('d M Y') ?: '—' }}</td><td class="px-5 py-4">{{ str_replace('_', ' ', ucfirst($copy->status)) }}</td><td class="px-5 py-4 text-right"><a href="{{ route('copies.edit', $copy) }}" class="font-semibold text-indigo-700">Ubah</a></td></tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">Eksemplar tidak ditemukan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $copies->links() }}</div>
@endsection
