<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\BookResource;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'category_id' => ['sometimes', 'integer', 'exists:categories,id'],
            'available_only' => ['sometimes', 'boolean'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);
        $search = trim($validated['search'] ?? '');

        $books = Book::query()
            ->where('is_active', true)
            ->with('category')
            ->withCount(['copies as available_copies_count' => fn ($query) => $query->where('status', 'available')])
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('title', 'like', "%{$search}%")
                ->orWhere('author', 'like', "%{$search}%")
                ->orWhere('isbn', 'like', "%{$search}%")))
            ->when(isset($validated['category_id']), fn ($query) => $query->where('category_id', $validated['category_id']))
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

    public function show(Book $book): JsonResponse
    {
        abort_unless($book->is_active, 404);
        $book->load('category')
            ->loadCount(['copies as available_copies_count' => fn ($query) => $query->where('status', 'available')]);

        return (new BookResource($book))->response();
    }
}
