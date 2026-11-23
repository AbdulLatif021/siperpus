<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class MemberPortalController extends Controller
{
    public function catalog(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        $books = Book::query()
            ->where('is_active', true)
            ->with('category')
            ->withCount(['copies as available_copies_count' => fn ($query) => $query->where('status', 'available')])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%")
                    ->orWhere('isbn', 'like', "%{$search}%");
            }))
            ->orderBy('title')
            ->paginate(12)
            ->withQueryString();

        return view('member.catalog.index', compact('books', 'search'));
    }

    public function showBook(Book $book): View
    {
        abort_unless($book->is_active, 404);

        $book->load('category');
        $book->loadCount(['copies as available_copies_count' => fn ($query) => $query->where('status', 'available')]);

        return view('member.catalog.show', compact('book'));
    }

    public function loans(Request $request): View
    {
        $loans = $this->memberFor($request)->loans()
            ->with('items.bookCopy.book')
            ->withCount('items')
            ->latest('loan_date')
            ->latest('id')
            ->paginate(10);

        return view('member.loans.index', compact('loans'));
    }

    public function showLoan(Request $request, Loan $loan): View
    {
        $ownedLoan = $this->memberFor($request)->loans()
            ->with(['processedByUser', 'items.bookCopy.book', 'items.returnItem.loanReturn'])
            ->findOrFail($loan->id);

        return view('member.loans.show', ['loan' => $ownedLoan]);
    }

    private function memberFor(Request $request): Member
    {
        $member = $request->user()->member;

        abort_unless($member !== null, 403);

        return $member;
    }
}
