@extends('layouts.app')
@section('title', $book->title)
@section('content')
    <div class="mx-auto max-w-3xl" data-api-resource-url="{{ route('v1.catalog.books.show', $book) }}">
        <p data-api-resource-status class="mb-3 text-xs text-slate-500" hidden></p>
        <a href="{{ route('catalog.index') }}" class="text-sm font-semibold text-indigo-700">← Kembali ke katalog</a>
        <section class="mt-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-sm font-semibold text-indigo-700" data-api-bind="category.name">{{ $book->category->name }}</p>
            <h1 class="mt-2 text-3xl font-bold" data-api-bind="title">{{ $book->title }}</h1>
            <p class="mt-2 text-slate-600">Penulis: <span data-api-bind="author">{{ $book->author }}</span></p>
            <dl class="mt-6 grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2">
                <div><dt class="text-sm text-slate-500">ISBN</dt><dd class="font-medium" data-api-bind="isbn">{{ $book->isbn ?: '—' }}</dd></div>
                <div><dt class="text-sm text-slate-500">Penerbit</dt><dd class="font-medium" data-api-bind="publisher">{{ $book->publisher ?: '—' }}</dd></div>
                <div><dt class="text-sm text-slate-500">Tahun terbit</dt><dd class="font-medium" data-api-bind="publication_year">{{ $book->publication_year ?: '—' }}</dd></div>
                <div><dt class="text-sm text-slate-500">Eksemplar tersedia</dt><dd class="font-medium" data-api-bind="available_copies_count">{{ $book->available_copies_count }}</dd></div>
            </dl>
            @if ($book->description)<p class="mt-5 whitespace-pre-line border-t border-slate-100 pt-5 text-slate-700" data-api-bind="description">{{ $book->description }}</p>@endif
        </section>
    </div>
@endsection
