<?php

namespace App\Http\Controllers;

use App\Actions\Loans\CreateLoan;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Member;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LoanController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        $loans = Loan::query()
            ->with(['member.user', 'processedByUser'])
            ->withCount('items')
            ->when($search !== '', fn ($query) => $query->whereHas('member', fn ($memberQuery) => $memberQuery
                ->where('member_no', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', "%{$search}%"))))
            ->latest('loan_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('loans.index', compact('loans', 'search'));
    }

    public function create(): View
    {
        return view('loans.create', [
            'members' => Member::with('user')->where('status', 'active')->whereHas('user', fn ($query) => $query->where('is_active', true))->orderBy('member_no')->get(),
            'staff' => $this->activeStaff(),
            'copies' => BookCopy::with('book')->where('status', 'available')->whereHas('book', fn ($query) => $query->where('is_active', true))->orderBy('inventory_code')->get(),
        ]);
    }

    public function store(Request $request, CreateLoan $createLoan): RedirectResponse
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

        $loan = $createLoan->handle($validated);

        return to_route('loans.show', $loan)->with('success', 'Peminjaman berhasil dicatat dan eksemplar telah ditandai dipinjam.');
    }

    public function show(Loan $loan): View
    {
        $loan->load([
            'member.user',
            'processedByUser',
            'items.bookCopy.book',
            'items.returnItem.loanReturn.processedByUser',
        ]);

        return view('loans.show', compact('loan'));
    }

    /**
     * @return Collection<int, User>
     */
    private function activeStaff(): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->whereHas('role', fn ($query) => $query->whereIn('slug', ['admin', 'petugas']))
            ->orderBy('name')
            ->get();
    }
}
