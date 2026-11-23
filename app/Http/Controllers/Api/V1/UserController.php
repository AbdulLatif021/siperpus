<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'role' => ['sometimes', Rule::in(['admin', 'petugas'])],
            'is_active' => ['sometimes', 'boolean'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);
        $search = trim($validated['search'] ?? '');

        $users = User::query()
            ->with('role')
            ->withCount(['loans', 'returns'])
            ->whereHas('role', fn ($query) => $query->whereIn('slug', ['admin', 'petugas']))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when(isset($validated['role']), fn ($query) => $query->whereHas(
                'role',
                fn ($roleQuery) => $roleQuery->where('slug', $validated['role']),
            ))
            ->when(isset($validated['is_active']), fn ($query) => $query->where('is_active', $validated['is_active']))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($validated['per_page'] ?? 15)
            ->withQueryString();

        return UserResource::collection($users)->response();
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->whereIn('slug', ['admin', 'petugas'])],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'is_active' => ['required', 'boolean'],
        ]);

        $user = User::create($validated)->load('role');

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function show(User $user): JsonResponse
    {
        abort_unless(in_array($user->role?->slug, ['admin', 'petugas'], true), 404);
        $user->load('role');

        return (new UserResource($user))->response();
    }

    public function update(Request $request, User $user): JsonResponse
    {
        abort_unless(in_array($user->role?->slug, ['admin', 'petugas'], true), 404);

        $validated = $request->validate([
            'role_id' => ['sometimes', 'required', 'integer', Rule::exists('roles', 'id')->whereIn('slug', ['admin', 'petugas'])],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'password' => ['sometimes', 'nullable', 'string', 'min:8', 'confirmed'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($user->is($request->user())
            && (isset($validated['role_id']) && (int) $validated['role_id'] !== $user->role_id
                || array_key_exists('is_active', $validated) && ! (bool) $validated['is_active'])) {
            abort(409, 'Anda tidak dapat menonaktifkan atau mengganti role akun sendiri.');
        }

        if (($validated['password'] ?? null) === null) {
            unset($validated['password']);
        }

        $user->update($validated);
        $user->load('role');

        return (new UserResource($user))->response();
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        abort_unless(in_array($user->role?->slug, ['admin', 'petugas'], true), 404);

        if ($user->is($request->user())) {
            abort(409, 'Anda tidak dapat menghapus akun sendiri.');
        }

        if ($user->loans()->exists() || $user->returns()->exists()) {
            abort(409, 'Akun tidak dapat dihapus karena tercatat sebagai petugas transaksi.');
        }

        $user->delete();

        return response()->json(status: 204);
    }
}
