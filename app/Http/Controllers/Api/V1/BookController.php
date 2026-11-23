<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\BookResource;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'category_id' => ['sometimes', 'integer', 'exists:categories,id'],
            'is_active' => ['sometimes', 'boolean'],
            'available_only' => ['sometimes', 'boolean'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);
        $search = trim($validated['search'] ?? '');

        $books = Book::query()
            ->with('category')
            ->withCount(['copies as available_copies_count' => fn ($query) => $query->where('status', 'available')])
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('title', 'like', "%{$search}%")
                ->orWhere('author', 'like', "%{$search}%")
                ->orWhere('isbn', 'like', "%{$search}%")))
            ->when(isset($validated['category_id']), fn ($query) => $query->where('category_id', $validated['category_id']))
            ->when(isset($validated['is_active']), fn ($query) => $query->where('is_active', $validated['is_active']))
            ->when(($validated['available_only'] ?? false), fn ($query) => $query->whereHas(
                'copies',
                fn ($copyQuery) => $copyQuery->where('status', 'available'),
            ))
            ->orderBy('title')
            ->orderBy('id')
            ->paginate($validated['per_page'] ?? 15)
            ->withQueryString();

        return BookResource::collection($books)->response();
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'isbn' => ['nullable', 'string', 'max:20', 'unique:books,isbn'],
            'title' => ['required', 'string', 'max:200'],
            'author' => ['required', 'string', 'max:150'],
            'publisher' => ['nullable', 'string', 'max:150'],
            'publication_year' => ['nullable', 'integer', 'between:1000,'.(now()->year + 1)],
            'description' => ['nullable', 'string', 'max:10000'],
            'cover_path' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ]);

        $book = Book::create($validated)->load('category');

        return (new BookResource($book))->response()->setStatusCode(201);
    }

    public function show(Book $book): JsonResponse
    {
        $book->load('category')
            ->loadCount(['copies as available_copies_count' => fn ($query) => $query->where('status', 'available')]);

        return (new BookResource($book))->response();
    }

    public function update(Request $request, Book $book): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['sometimes', 'required', 'integer', 'exists:categories,id'],
            'isbn' => ['sometimes', 'nullable', 'string', 'max:20', Rule::unique('books', 'isbn')->ignore($book)],
            'title' => ['sometimes', 'required', 'string', 'max:200'],
            'author' => ['sometimes', 'required', 'string', 'max:150'],
            'publisher' => ['sometimes', 'nullable', 'string', 'max:150'],
            'publication_year' => ['sometimes', 'nullable', 'integer', 'between:1000,'.(now()->year + 1)],
            'description' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'cover_path' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $book->update($validated);
        $book->load('category')
            ->loadCount(['copies as available_copies_count' => fn ($query) => $query->where('status', 'available')]);

        return (new BookResource($book))->response();
    }

    public function destroy(Book $book): JsonResponse
    {
        if ($book->copies()->exists()) {
            abort(409, 'Buku tidak dapat dihapus karena masih memiliki eksemplar.');
        }

        $book->delete();

        return response()->json(status: 204);
    }
}
