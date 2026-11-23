<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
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

    public function index(): View
    {
        return view('access.index', [
            'roles' => Role::with('permissions')->orderBy('id')->get(),
            'permissions' => Permission::orderBy('name')->get(),
            'editableRolePermissions' => self::EDITABLE_ROLE_PERMISSIONS,
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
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

        return to_route('access.index')->with('success', 'Hak akses role berhasil diperbarui.');
    }
}
