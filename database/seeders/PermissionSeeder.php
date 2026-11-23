<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $permissions = [
            'categories.manage' => ['Kelola kategori', 'Membuat dan mengubah kategori buku.'],
            'books.manage' => ['Kelola buku', 'Mengelola katalog buku.'],
            'copies.manage' => ['Kelola eksemplar', 'Mengelola stok eksemplar fisik.'],
            'members.manage' => ['Kelola anggota', 'Mengelola data anggota perpustakaan.'],
            'loans.manage' => ['Kelola peminjaman', 'Mencatat dan melihat transaksi peminjaman.'],
            'returns.manage' => ['Kelola pengembalian', 'Mencatat dan melihat transaksi pengembalian.'],
            'users.manage' => ['Kelola akun', 'Membuat, mengubah, dan menonaktifkan akun petugas.'],
            'permissions.manage' => ['Kelola hak akses', 'Mengubah permission role Petugas dan Anggota.'],
            'catalog.view' => ['Lihat katalog', 'Melihat katalog dan detail buku aktif.'],
            'loans.view-own' => ['Lihat peminjaman sendiri', 'Melihat riwayat peminjaman milik sendiri.'],
        ];

        foreach ($permissions as $slug => [$name, $description]) {
            Permission::firstOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'description' => $description],
            );
        }

        if (DB::table('permission_role')->exists()) {
            return;
        }

        $rolePermissions = [
            'admin' => array_keys($permissions),
            'petugas' => [
                'books.manage',
                'copies.manage',
                'members.manage',
                'loans.manage',
                'returns.manage',
            ],
            'anggota' => ['catalog.view', 'loans.view-own'],
        ];

        foreach ($rolePermissions as $slug => $permissionSlugs) {
            $role = Role::where('slug', $slug)->firstOrFail();

            $permissionIds = Permission::whereIn('slug', $permissionSlugs)->pluck('id')->all();
            $role->permissions()->sync($permissionIds);
        }
    }
}
