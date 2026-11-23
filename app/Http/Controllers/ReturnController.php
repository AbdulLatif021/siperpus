<?php

namespace App\Http\Controllers;

use App\Actions\Returns\CreateReturn;
use App\Models\Loan;
use App\Models\LoanReturn;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReturnController extends Controller
{
    public function index(): View
    {
        $returns = LoanReturn::query()
            ->with(['processedByUser', 'items.loanItem.loan.member.user', 'items.loanItem.bookCopy.book'])
            ->withCount('items')
            ->latest('returned_at')
            ->latest('id')
            ->paginate(10);

        return view('returns.index', compact('returns'));
    }

    public function create(): View
    {
        return view('returns.create', [
            'loans' => Loan::query()
                ->with(['member.user', 'items.bookCopy.book', 'items.returnItem'])
                ->where('status', 'active')
                ->latest('loan_date')
                ->get(),
            'staff' => User::query()
                ->where('is_active', true)
                ->whereHas('role', fn ($query) => $query->whereIn('slug', ['admin', 'petugas']))
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request, CreateReturn $createReturn): RedirectResponse
    {
        $validated = $request->validate([
            'loan_id' => ['required', 'integer', 'exists:loans,id'],
            'processed_by_user_id' => ['required', 'integer', 'exists:users,id'],
            'returned_at' => ['required', 'date'],
            'loan_item_ids' => ['required', 'array', 'min:1'],
            'loan_item_ids.*' => ['required', 'integer', 'distinct', 'exists:loan_items,id'],
            'conditions' => ['required', 'array'],
            'conditions.*' => ['required', Rule::in(['good', 'damaged'])],
            'item_notes' => ['nullable', 'array'],
            'item_notes.*' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $return = $createReturn->handle($validated);

        return to_route('returns.show', $return)->with('success', 'Pengembalian berhasil dicatat.');
    }

    public function show(LoanReturn $loanReturn): View
    {
        $loanReturn->load([
            'processedByUser',
            'items.loanItem.loan.member.user',
            'items.loanItem.bookCopy.book',
        ]);

        return view('returns.show', compact('loanReturn'));
    }
}
