<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\BookCopyResource;
use App\Models\BookCopy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookCopyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'book_id' => ['sometimes', 'integer', 'exists:books,id'],
            'status' => ['sometimes', Rule::in(['available', 'on_loan', 'maintenance', 'lost', 'retired'])],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);
        $search = trim($validated['search'] ?? '');

        $copies = BookCopy::query()
            ->with('book.category')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('inventory_code', 'like', "%{$search}%")
                ->orWhereHas('book', fn ($bookQuery) => $bookQuery->where('title', 'like', "%{$search}%"))))
            ->when(isset($validated['book_id']), fn ($query) => $query->where('book_id', $validated['book_id']))
            ->when(isset($validated['status']), fn ($query) => $query->where('status', $validated['status']))
            ->orderBy('inventory_code')
            ->orderBy('id')
            ->paginate($validated['per_page'] ?? 15)
            ->withQueryString();

        return BookCopyResource::collection($copies)->response();
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'inventory_code' => ['required', 'string', 'max:50', 'unique:book_copies,inventory_code'],
            'acquired_at' => ['nullable', 'date'],
        ]);
        $validated['status'] = 'available';

        $copy = BookCopy::create($validated)->load('book.category');

        return (new BookCopyResource($copy))->response()->setStatusCode(201);
    }

    public function show(BookCopy $copy): JsonResponse
    {
        $copy->load('book.category');

        return (new BookCopyResource($copy))->response();
    }

    public function update(Request $request, BookCopy $copy): JsonResponse
    {
        if ($copy->status === 'on_loan') {
            abort(409, 'Status eksemplar yang sedang dipinjam hanya dapat diubah melalui proses pengembalian.');
        }

        $validated = $request->validate([
            'book_id' => ['sometimes', 'required', 'integer', 'exists:books,id'],
            'inventory_code' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('book_copies', 'inventory_code')->ignore($copy)],
            'acquired_at' => ['sometimes', 'nullable', 'date'],
            'status' => ['sometimes', Rule::in(['available', 'maintenance', 'lost', 'retired'])],
        ]);

        if ($copy->loanItems()->exists()
            && ((int) ($validated['book_id'] ?? $copy->book_id) !== $copy->book_id
                || ($validated['inventory_code'] ?? $copy->inventory_code) !== $copy->inventory_code)) {
            abort(409, 'Judul dan kode inventaris tidak dapat diubah setelah tercatat dalam riwayat peminjaman.');
        }

        $copy->update($validated);
        $copy->load('book.category');

        return (new BookCopyResource($copy))->response();
    }

    public function destroy(BookCopy $copy): JsonResponse
    {
        if ($copy->loanItems()->exists()) {
            abort(409, 'Eksemplar tidak dapat dihapus karena sudah tercatat dalam riwayat peminjaman.');
        }

        $copy->delete();

        return response()->json(status: 204);
    }
}
