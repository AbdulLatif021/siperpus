<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Returns\CreateReturn;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\LoanReturnResource;
use App\Models\LoanReturn;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReturnController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);
        $search = trim($validated['search'] ?? '');

        $returns = LoanReturn::query()
            ->with(['processedByUser', 'items.loanItem.loan.member.user', 'items.loanItem.bookCopy.book'])
            ->withCount('items')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereHas('items.loanItem.loan.member', fn ($memberQuery) => $memberQuery
                    ->where('member_no', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', "%{$search}%")))
                ->orWhereHas('items.loanItem.bookCopy', fn ($copyQuery) => $copyQuery
                    ->where('inventory_code', 'like', "%{$search}%")
                    ->orWhereHas('book', fn ($bookQuery) => $bookQuery->where('title', 'like', "%{$search}%")))))
            ->latest('returned_at')
            ->latest('id')
            ->paginate($validated['per_page'] ?? 15)
            ->withQueryString();

        return LoanReturnResource::collection($returns)->response();
    }

    public function store(Request $request, CreateReturn $createReturn): JsonResponse
    {
        $validated = $request->validate([
            'loan_id' => ['required', 'integer', 'exists:loans,id'],
            'processed_by_user_id' => ['required', 'integer', 'exists:users,id'],
            'returned_at' => ['required', 'date'],
            'loan_item_ids' => ['required', 'array', 'min:1'],
            'loan_item_ids.*' => ['required', 'integer', 'distinct', 'exists:loan_items,id'],
            'conditions' => ['required', 'array'],
            'conditions.*' => ['required', Rule::in(['good', 'damaged'])],
            'item_notes' => ['sometimes', 'nullable', 'array'],
            'item_notes.*' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $return = $createReturn->handle($validated)->load([
            'processedByUser',
            'items.loanItem.loan',
            'items.loanItem.bookCopy.book',
        ])->loadCount('items');

        return (new LoanReturnResource($return))->response()->setStatusCode(201);
    }

    public function show(LoanReturn $return): JsonResponse
    {
        $return->load([
            'processedByUser',
            'items.loanItem.loan.member.user',
            'items.loanItem.bookCopy.book',
        ])->loadCount('items');

        return (new LoanReturnResource($return))->response();
    }
}
