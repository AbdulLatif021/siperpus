<div class="mx-auto max-w-2xl">
    <a href="{{ route('copies.index') }}" class="text-sm font-semibold text-indigo-700">← Kembali ke eksemplar</a>
    <h1 class="mt-4 text-3xl font-bold">{{ $copy ? 'Ubah eksemplar' : 'Tambah eksemplar' }}</h1>
    <form method="POST" action="{{ $action }}"
        data-api-url="{{ $copy ? route('v1.copies.update', $copy) : route('v1.copies.store') }}"
        data-api-method="{{ $method }}"
        data-api-success-url="{{ route('copies.index') }}"
        class="mt-6 space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf @if ($method !== 'POST') @method($method) @endif
        <label class="block"><span class="text-sm font-medium">Judul buku <span class="text-rose-600">*</span></span><select name="book_id" required class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"><option value="">Pilih buku</option>@foreach ($books as $book)<option value="{{ $book->id }}" @selected(old('book_id', $copy?->book_id) == $book->id)>{{ $book->title }}</option>@endforeach</select></label>
        <label class="block"><span class="text-sm font-medium">Kode inventaris <span class="text-rose-600">*</span></span><input name="inventory_code" value="{{ old('inventory_code', $copy?->inventory_code) }}" required maxlength="50" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"></label>
        <label class="block"><span class="text-sm font-medium">Tanggal diperoleh</span><input type="date" name="acquired_at" value="{{ old('acquired_at', $copy?->acquired_at?->format('Y-m-d')) }}" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"></label>
        @if ($copy)
            <label class="block"><span class="text-sm font-medium">Status</span><select name="status" class="mt-1 w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">@foreach ($statuses as $status)<option value="{{ $status }}" @selected(old('status', $copy->status) === $status)>{{ str_replace('_', ' ', ucfirst($status)) }}</option>@endforeach</select><span class="mt-1 block text-xs text-slate-500">Status dipinjam dikelola melalui transaksi peminjaman/pengembalian.</span></label>
        @endif
        <div class="flex justify-end border-t border-slate-100 pt-4">
            <button class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
        </div>
    </form>
    @if ($copy && ! $copy->loanItems()->exists())
        <form method="POST" action="{{ route('copies.destroy', $copy) }}" data-api-url="{{ route('v1.copies.destroy', $copy) }}" data-api-method="DELETE" data-api-success-url="{{ route('copies.index') }}" class="mt-4 text-right" onsubmit="return confirm('Hapus eksemplar ini?')">@csrf @method('DELETE')<button class="text-sm font-semibold text-rose-700">Hapus eksemplar</button></form>
    @endif
</div>
