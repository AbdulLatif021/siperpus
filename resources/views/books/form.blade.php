<div class="mx-auto max-w-3xl">
    <a href="{{ $book ? route('books.show', $book) : route('books.index') }}" class="text-sm font-semibold text-indigo-700">← Kembali ke daftar buku</a>
    <h1 class="mt-4 text-3xl font-bold">{{ $book ? 'Ubah buku' : 'Tambah buku' }}</h1>
    <form method="POST" action="{{ $action }}"
        data-api-url="{{ $book ? route('v1.books.update', $book) : route('v1.books.store') }}"
        data-api-method="{{ $method }}"
        data-api-success-url="{{ $book ? route('books.show', $book) : route('books.index') }}"
        class="mt-6 grid gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:grid-cols-2">
        @csrf @if ($method !== 'POST') @method($method) @endif
        <label class="block sm:col-span-2"><span class="text-sm font-medium">Judul <span class="text-rose-600">*</span></span><input name="title" value="{{ old('title', $book?->title) }}" required maxlength="200" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"></label>
        <label class="block"><span class="text-sm font-medium">Kategori <span class="text-rose-600">*</span></span><select name="category_id" required class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"><option value="">Pilih kategori</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id', $book?->category_id) == $category->id)>{{ $category->name }}</option>@endforeach</select></label>
        <label class="block"><span class="text-sm font-medium">ISBN</span><input name="isbn" value="{{ old('isbn', $book?->isbn) }}" maxlength="20" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"></label>
        <label class="block"><span class="text-sm font-medium">Penulis <span class="text-rose-600">*</span></span><input name="author" value="{{ old('author', $book?->author) }}" required maxlength="150" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"></label>
        <label class="block"><span class="text-sm font-medium">Penerbit</span><input name="publisher" value="{{ old('publisher', $book?->publisher) }}" maxlength="150" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"></label>
        <label class="block"><span class="text-sm font-medium">Tahun terbit</span><input type="number" name="publication_year" value="{{ old('publication_year', $book?->publication_year) }}" min="1000" max="{{ now()->year + 1 }}" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"></label>
        <label class="block"><span class="text-sm font-medium">Status</span><select name="is_active" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"><option value="1" @selected((string) old('is_active', $book?->is_active ?? true) === '1')>Aktif</option><option value="0" @selected((string) old('is_active', $book?->is_active ?? true) === '0')>Nonaktif</option></select></label>
        <label class="block sm:col-span-2"><span class="text-sm font-medium">Deskripsi</span><textarea name="description" rows="4" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">{{ old('description', $book?->description) }}</textarea></label>
        <div class="flex justify-end sm:col-span-2"><button class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan buku</button></div>
    </form>
</div>
