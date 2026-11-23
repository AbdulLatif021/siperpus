<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\MemberResource;
use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MemberController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);
        $search = trim($validated['search'] ?? '');

        $members = Member::query()
            ->with('user')
            ->withCount('loans')
            ->when(isset($validated['status']), fn ($query) => $query->where('status', $validated['status']))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('member_no', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($userQuery) => $userQuery
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"))))
            ->orderBy('member_no')
            ->orderBy('id')
            ->paginate($validated['per_page'] ?? 15)
            ->withQueryString();

        return MemberResource::collection($members)->response();
    }

    public function store(Request $request): JsonResponse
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

        $member = DB::transaction(function () use ($validated): Member {
            $memberRole = Role::where('slug', 'anggota')->firstOrFail();
            $user = User::create([
                'role_id' => $memberRole->id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'is_active' => true,
            ]);

            return $user->member()->create([
                'member_no' => $validated['member_no'],
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'joined_at' => $validated['joined_at'],
                'status' => $validated['status'],
            ]);
        });

        $member->load('user');

        return (new MemberResource($member))->response()->setStatusCode(201);
    }

    public function show(Member $member): JsonResponse
    {
        $member->load('user')->loadCount('loans');

        return (new MemberResource($member))->response();
    }

    public function update(Request $request, Member $member): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($member->user_id)],
            'password' => ['sometimes', 'nullable', 'string', 'min:8', 'confirmed'],
            'member_no' => ['sometimes', 'required', 'string', 'max:30', Rule::unique('members', 'member_no')->ignore($member)],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'address' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'joined_at' => ['sometimes', 'required', 'date'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ]);

        DB::transaction(function () use ($member, $validated): void {
            $userUpdates = array_intersect_key($validated, array_flip(['name', 'email']));
            if (isset($validated['password']) && $validated['password'] !== '') {
                $userUpdates['password'] = $validated['password'];
            }

            if ($userUpdates !== []) {
                $member->user->update($userUpdates);
            }

            $member->update(array_intersect_key($validated, array_flip([
                'member_no',
                'phone',
                'address',
                'joined_at',
                'status',
            ])));
        });

        $member->refresh()->load('user')->loadCount('loans');

        return (new MemberResource($member))->response();
    }

    public function destroy(Member $member): JsonResponse
    {
        if ($member->loans()->exists()) {
            abort(409, 'Anggota tidak dapat dihapus karena memiliki riwayat transaksi.');
        }

        DB::transaction(fn () => $member->user->delete());

        return response()->json(status: 204);
    }
}
