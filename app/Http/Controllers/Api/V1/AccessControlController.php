<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\RoleResource;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccessControlController extends Controller
{
    private const EDITABLE_ROLE_PERMISSIONS = [
        'petugas' => [
            'books.manage',
            'copies.manage',
            'members.manage',
            'loans.manage',
            'returns.manage',
        ],
        'anggota' => [
            'catalog.view',
            'loans.view-own',
        ],
    ];

    public function index(): JsonResponse
    {
        $roles = Role::with('permissions')->orderBy('id')->get();

        return RoleResource::collection($roles)->response();
    }

    public function update(Request $request, Role $role): JsonResponse
    {
        abort_unless(array_key_exists($role->slug, self::EDITABLE_ROLE_PERMISSIONS), 404);

        $allowedSlugs = self::EDITABLE_ROLE_PERMISSIONS[$role->slug];
        $validated = $request->validate([
            'permission_ids' => ['sometimes', 'array'],
            'permission_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('permissions', 'id')->whereIn('slug', $allowedSlugs),
            ],
        ]);

        $role->permissions()->sync($validated['permission_ids'] ?? []);
        $role->load('permissions');

        return (new RoleResource($role))->response();
    }
}
