<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\LoanResource;
use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        if ($request->user()->role->slug === 'anggota') {
            $member = $request->user()->member;
            abort_unless($member !== null, 403);

            $activeLoans = $member->loans()
                ->with(['member.user', 'processedByUser', 'items.bookCopy.book', 'items.returnItem'])
                ->withCount('items')
                ->where('status', 'active')
                ->latest('loan_date')
                ->latest('id')
                ->get();
            $recentLoans = $member->loans()
                ->with(['member.user', 'processedByUser', 'items.bookCopy.book', 'items.returnItem'])
                ->withCount('items')
                ->latest('loan_date')
                ->latest('id')
                ->limit(5)
                ->get();

            return response()->json([
                'data' => [
                    'role' => 'anggota',
                    'active_loans' => LoanResource::collection($activeLoans)->resolve($request),
                    'recent_loans' => LoanResource::collection($recentLoans)->resolve($request),
                ],
            ]);
        }

        $recentLoans = Loan::query()
            ->with(['member.user', 'processedByUser', 'items.bookCopy.book', 'items.returnItem'])
            ->withCount('items')
            ->latest('loan_date')
            ->latest('id')
            ->limit(5)
            ->get();

        return response()->json([
            'data' => [
                'role' => $request->user()->role->slug,
                'metrics' => [
                    'book_count' => Book::count(),
                    'category_count' => Category::count(),
                    'member_count' => Member::count(),
                    'active_loan_count' => Loan::where('status', 'active')->count(),
                ],
                'recent_loans' => LoanResource::collection($recentLoans)->resolve($request),
            ],
        ]);
    }
}
