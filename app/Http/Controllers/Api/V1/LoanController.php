<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Loans\CreateLoan;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\LoanResource;
use App\Models\Loan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LoanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'status' => ['sometimes', Rule::in(['active', 'completed'])],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);
        $search = trim($validated['search'] ?? '');

        $loans = Loan::query()
            ->with(['member.user', 'processedByUser', 'items.bookCopy.book', 'items.returnItem'])
            ->withCount('items')
            ->when(isset($validated['status']), fn ($query) => $query->where('status', $validated['status']))
            ->when($search !== '', fn ($query) => $query->whereHas('member', fn ($memberQuery) => $memberQuery
                ->where('member_no', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', "%{$search}%"))))
            ->latest('loan_date')
            ->latest('id')
            ->paginate($validated['per_page'] ?? 15)
            ->withQueryString();

        return LoanResource::collection($loans)->response();
    }

    public function store(Request $request, CreateLoan $createLoan): JsonResponse
    {
        $validated = $request->validate([
            'member_id' => ['required', 'integer', 'exists:members,id'],
            'processed_by_user_id' => ['required', 'integer', 'exists:users,id'],
            'loan_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:loan_date'],
            'book_copy_ids' => ['required', 'array', 'min:1'],
            'book_copy_ids.*' => ['required', 'integer', 'distinct', 'exists:book_copies,id'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $loan = $createLoan->handle($validated)->load([
            'member.user',
            'processedByUser',
            'items.bookCopy.book',
            'items.returnItem',
        ])->loadCount('items');

        return (new LoanResource($loan))->response()->setStatusCode(201);
    }

    public function show(Loan $loan): JsonResponse
    {
        $loan->load([
            'member.user',
            'processedByUser',
            'items.bookCopy.book',
            'items.returnItem',
        ])->loadCount('items');

        return (new LoanResource($loan))->response();
    }
}
