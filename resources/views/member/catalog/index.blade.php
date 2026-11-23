@extends('layouts.app')
@section('title', 'Katalog')
@section('content')
    <div class="mb-6"><h1 class="text-3xl font-bold tracking-tight">Katalog buku</h1><p class="mt-1 text-slate-600">Cari judul yang tersedia di perpustakaan.</p></div>
    <form method="GET" data-api-search-url="{{ route('v1.catalog.books.index') }}" data-api-target="#catalog-api-results" class="mb-5 flex gap-2"><input name="search" value="{{ $search }}" placeholder="Cari judul, penulis, atau ISBN" class="w-full max-w-md rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"><button class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold">Cari</button></form>
    <div id="catalog-api-results" data-api-resource-url="{{ route('v1.catalog.books.index', request()->only('search')) }}" data-api-collection>
        <p data-api-resource-status class="mb-3 text-xs text-slate-500" hidden></p>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" data-api-list=".">
            @forelse ($books as $book)
                <a href="{{ route('catalog.show', $book) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-700">{{ $book->category->name }}</p>
                    <h2 class="mt-2 text-lg font-semibold">{{ $book->title }}</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ $book->author }}</p>
                    <p class="mt-4 text-sm text-slate-500">{{ $book->available_copies_count }} eksemplar tersedia</p>
                </a>
            @empty
                <p class="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500 sm:col-span-2 lg:col-span-3">Buku tidak ditemukan.</p>
            @endforelse
            <template data-api-item-template>
                <a class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
                    data-api-href-template="{{ route('catalog.show', '__id__') }}">
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-700" data-api-bind="category.name"></p>
                    <h2 class="mt-2 text-lg font-semibold" data-api-bind="title"></h2>
                    <p class="mt-1 text-sm text-slate-600" data-api-bind="author"></p>
                    <p class="mt-4 text-sm text-slate-500"><span data-api-bind="available_copies_count"></span> eksemplar tersedia</p>
                </a>
            </template>
        </div>
        <nav data-api-pagination class="mt-5 flex items-center justify-between gap-3" aria-label="Navigasi halaman katalog" hidden>
            <button type="button" data-api-page="previous" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold disabled:cursor-not-allowed disabled:opacity-50">Sebelumnya</button>
            <span data-api-page-label class="text-sm text-slate-600"></span>
            <button type="button" data-api-page="next" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold disabled:cursor-not-allowed disabled:opacity-50">Berikutnya</button>
        </nav>
        <div data-api-server-pagination class="mt-5">{{ $books->links() }}</div>
    </div>
@endsection
