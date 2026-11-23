<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        $users = User::query()
            ->with('role')
            ->withCount(['loans', 'returns'])
            ->whereHas('role', fn ($query) => $query->whereIn('slug', ['admin', 'petugas']))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('users.index', compact('users', 'search'));
    }

    public function create(): View
    {
        return view('users.create', ['roles' => $this->staffRoles()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->whereIn('slug', ['admin', 'petugas'])],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'is_active' => ['required', 'boolean'],
        ]);

        User::create($validated);

        return to_route('users.index')->with('success', 'Akun petugas berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        abort_unless($user->role?->slug !== 'anggota', 404);

        return view('users.edit', [
            'user' => $user,
            'roles' => $this->staffRoles(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role?->slug !== 'anggota', 404);

        $validated = $request->validate([
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->whereIn('slug', ['admin', 'petugas'])],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($user->is($request->user())
            && ((int) $validated['role_id'] !== $user->role_id || ! (bool) $validated['is_active'])) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan atau mengganti role akun sendiri.');
        }

        $user->update([
            'role_id' => $validated['role_id'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'is_active' => $validated['is_active'],
            ...(! empty($validated['password']) ? ['password' => $validated['password']] : []),
        ]);

        return to_route('users.index')->with('success', 'Akun berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role?->slug !== 'anggota', 404);

        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if ($user->loans()->exists() || $user->returns()->exists()) {
            return back()->with('error', 'Akun tidak dapat dihapus karena tercatat sebagai petugas transaksi.');
        }

        $user->delete();

        return to_route('users.index')->with('success', 'Akun berhasil dihapus.');
    }

    /**
     * @return Collection<int, Role>
     */
    private function staffRoles(): Collection
    {
        return Role::whereIn('slug', ['admin', 'petugas'])->orderBy('name')->get();
    }
}
