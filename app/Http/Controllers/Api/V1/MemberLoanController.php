<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\LoanResource;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MemberLoanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['sometimes', Rule::in(['active', 'completed'])],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);

        $loans = $this->memberFor($request)->loans()
            ->with(['member.user', 'processedByUser', 'items.bookCopy.book', 'items.returnItem'])
            ->withCount('items')
            ->when(isset($validated['status']), fn ($query) => $query->where('status', $validated['status']))
            ->latest('loan_date')
            ->latest('id')
            ->paginate($validated['per_page'] ?? 15)
            ->withQueryString();

        return LoanResource::collection($loans)->response();
    }

    public function show(Request $request, Loan $loan): JsonResponse
    {
        $ownedLoan = $this->memberFor($request)->loans()
            ->with(['member.user', 'processedByUser', 'items.bookCopy.book', 'items.returnItem'])
            ->withCount('items')
            ->findOrFail($loan->id);

        return (new LoanResource($ownedLoan))->response();
    }

    private function memberFor(Request $request): Member
    {
        $member = $request->user()->member;

        abort_unless($member !== null, 403);

        return $member;
    }
}
