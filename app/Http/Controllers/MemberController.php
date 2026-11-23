<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MemberController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        $members = Member::query()
            ->with('user')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where('member_no', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search): void {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            })
            ->orderBy('member_no')
            ->paginate(10)
            ->withQueryString();

        return view('members.index', compact('members', 'search'));
    }

    public function create(): View
    {
        return view('members.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'member_no' => ['required', 'string', 'max:30', 'unique:members,member_no'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:5000'],
            'joined_at' => ['required', 'date'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        DB::transaction(function () use ($validated): void {
            $memberRole = Role::where('slug', 'anggota')->firstOrFail();
            $user = User::create([
                'role_id' => $memberRole->id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'is_active' => true,
            ]);

            $user->member()->create([
                'member_no' => $validated['member_no'],
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'joined_at' => $validated['joined_at'],
                'status' => $validated['status'],
            ]);
        });

        return to_route('members.index')->with('success', 'Anggota dan akun Anggota berhasil ditambahkan.');
    }

    public function show(Member $member): View
    {
        return view('members.show', [
            'member' => $member->load(['user', 'loans' => fn ($query) => $query->latest('loan_date')->latest('id')]),
        ]);
    }

    public function edit(Member $member): View
    {
        return view('members.edit', ['member' => $member->load('user')]);
    }

    public function update(Request $request, Member $member): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($member->user_id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'member_no' => ['required', 'string', 'max:30', Rule::unique('members', 'member_no')->ignore($member)],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:5000'],
            'joined_at' => ['required', 'date'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        DB::transaction(function () use ($member, $validated): void {
            $member->user->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                ...(! empty($validated['password']) ? ['password' => $validated['password']] : []),
            ]);
            $member->update([
                'member_no' => $validated['member_no'],
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'joined_at' => $validated['joined_at'],
                'status' => $validated['status'],
            ]);
        });

        return to_route('members.show', $member)->with('success', 'Data anggota berhasil diperbarui.');
    }

    public function destroy(Member $member): RedirectResponse
    {
        if ($member->loans()->exists()) {
            return back()->with('error', 'Anggota tidak dapat dihapus karena memiliki riwayat transaksi.');
        }

        DB::transaction(fn () => $member->user->delete());

        return to_route('members.index')->with('success', 'Anggota berhasil dihapus.');
    }
}
