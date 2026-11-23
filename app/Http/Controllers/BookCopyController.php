<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookCopyController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        $copies = BookCopy::query()
            ->with('book')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where('inventory_code', 'like', "%{$search}%")
                    ->orWhereHas('book', fn ($bookQuery) => $bookQuery->where('title', 'like', "%{$search}%"));
            })
            ->orderBy('inventory_code')
            ->paginate(10)
            ->withQueryString();

        return view('copies.index', compact('copies', 'search'));
    }

    public function create(): View
    {
        return view('copies.create', [
            'books' => Book::where('is_active', true)->orderBy('title')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'inventory_code' => ['required', 'string', 'max:50', 'unique:book_copies,inventory_code'],
            'acquired_at' => ['nullable', 'date'],
        ]);

        $validated['status'] = 'available';
        BookCopy::create($validated);

        return to_route('copies.index')->with('success', 'Eksemplar berhasil ditambahkan.');
    }

    public function edit(BookCopy $copy): View
    {
        return view('copies.edit', [
            'copy' => $copy->load('book'),
            'books' => Book::where('is_active', true)->orderBy('title')->get(),
            'statuses' => ['available', 'maintenance', 'lost', 'retired'],
        ]);
    }

    public function update(Request $request, BookCopy $copy): RedirectResponse
    {
        if ($copy->status === 'on_loan') {
            return back()->with('error', 'Status eksemplar yang sedang dipinjam hanya dapat diubah melalui proses pengembalian.');
        }

        $validated = $request->validate([
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'inventory_code' => ['required', 'string', 'max:50', Rule::unique('book_copies', 'inventory_code')->ignore($copy)],
            'acquired_at' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['available', 'maintenance', 'lost', 'retired'])],
        ]);

        if ($copy->loanItems()->exists()
            && ((int) $validated['book_id'] !== $copy->book_id
                || $validated['inventory_code'] !== $copy->inventory_code)) {
            return back()->with('error', 'Judul dan kode inventaris tidak dapat diubah setelah tercatat dalam riwayat peminjaman.');
        }

        $copy->update($validated);

        return to_route('copies.index')->with('success', 'Eksemplar berhasil diperbarui.');
    }

    public function destroy(BookCopy $copy): RedirectResponse
    {
        if ($copy->loanItems()->exists()) {
            return back()->with('error', 'Eksemplar tidak dapat dihapus karena sudah tercatat dalam riwayat peminjaman.');
        }

        $copy->delete();

        return to_route('copies.index')->with('success', 'Eksemplar berhasil dihapus.');
    }
}
