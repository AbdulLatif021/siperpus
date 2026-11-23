<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        if ($request->user()->role->slug === 'anggota') {
            $member = $request->user()->member;

            return view('member-dashboard', [
                'activeLoans' => $member->loans()
                    ->where('status', 'active')
                    ->with('items.bookCopy.book')
                    ->latest('loan_date')
                    ->latest('id')
                    ->get(),
                'recentLoans' => $member->loans()
                    ->withCount('items')
                    ->latest('loan_date')
                    ->latest('id')
                    ->limit(5)
                    ->get(),
            ]);
        }

        return view('dashboard', [
            'bookCount' => Book::count(),
            'categoryCount' => Category::count(),
            'memberCount' => Member::count(),
            'activeLoanCount' => Loan::where('status', 'active')->count(),
            'recentLoans' => Loan::with(['member.user', 'items.bookCopy.book'])
                ->latest('loan_date')
                ->latest('id')
                ->limit(5)
                ->get(),
        ]);
    }
}
