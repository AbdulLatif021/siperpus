@extends('layouts.app')
@section('title', $book->title)
@section('content')
    <div data-api-resource-url="{{ route('v1.books.show', $book) }}">
    <p data-api-resource-status class="mb-3 text-xs text-slate-500" hidden></p>
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div><a href="{{ route('books.index') }}" class="text-sm font-semibold text-indigo-700">← Katalog buku</a><h1 class="mt-3 text-3xl font-bold" data-api-bind="title">{{ $book->title }}</h1><p class="mt-1 text-slate-600"><span data-api-bind="author">{{ $book->author }}</span> · <span data-api-bind="category.name">{{ $book->category->name }}</span></p></div>
        <div class="flex gap-2"><a href="{{ route('books.edit', $book) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold hover:bg-slate-50">Ubah buku</a><a href="{{ route('copies.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah eksemplar</a></div>
    </div>
    <div class="grid gap-5 lg:grid-cols-3">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-1">
            <h2 class="font-semibold">Informasi buku</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div><dt class="text-slate-500">ISBN</dt><dd class="font-medium" data-api-bind="isbn">{{ $book->isbn ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">Penerbit</dt><dd class="font-medium" data-api-bind="publisher">{{ $book->publisher ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">Tahun terbit</dt><dd class="font-medium" data-api-bind="publication_year">{{ $book->publication_year ?: '—' }}</dd></div>
                <div><dt class="text-slate-500">Status</dt><dd class="font-medium" data-api-bind="is_active" data-api-format="active-status">{{ $book->is_active ? 'Aktif' : 'Nonaktif' }}</dd></div>
                <div><dt class="text-slate-500">Eksemplar tersedia</dt><dd class="font-medium" data-api-bind="available_copies_count">{{ $book->available_copies_count }}</dd></div>
                <div><dt class="text-slate-500">Deskripsi</dt><dd class="mt-1 whitespace-pre-line" data-api-bind="description">{{ $book->description ?: '—' }}</dd></div>
            </dl>
            @if ($book->copies->isEmpty())
                <form method="POST" action="{{ route('books.destroy', $book) }}" data-api-url="{{ route('v1.books.destroy', $book) }}" data-api-method="DELETE" data-api-success-url="{{ route('books.index') }}" class="mt-5 border-t border-slate-100 pt-4" onsubmit="return confirm('Hapus buku ini?')">@csrf @method('DELETE')<button class="text-sm font-semibold text-rose-700">Hapus buku</button></form>
            @endif
        </section>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
            <h2 class="font-semibold">Eksemplar ({{ $book->copies->count() }})</h2>
            <div class="mt-4 divide-y divide-slate-100">
                @forelse ($book->copies as $copy)
                    <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div><p class="font-medium">{{ $copy->inventory_code }}</p><p class="text-sm text-slate-500">Diperoleh: {{ $copy->acquired_at?->format('d M Y') ?: '—' }}</p></div>
                        <div class="flex items-center gap-3"><span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold">{{ str_replace('_', ' ', ucfirst($copy->status)) }}</span><a href="{{ route('copies.edit', $copy) }}" class="text-sm font-semibold text-indigo-700">Ubah</a></div>
                    </div>
                @empty
                    <p class="py-5 text-sm text-slate-500">Belum ada eksemplar fisik untuk judul ini.</p>
                @endforelse
            </div>
        </section>
    </div>
    </div>
@endsection
