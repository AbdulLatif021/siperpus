<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Member;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_category_through_the_api(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin, 'web')
            ->postJson('/api/v1/categories', [
                'name' => 'Kategori API',
                'description' => 'Kategori untuk pengujian API.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Kategori API');

        $this->assertDatabaseHas('categories', [
            'name' => 'Kategori API',
            'description' => 'Kategori untuk pengujian API.',
        ]);
    }

    public function test_admin_can_update_category_through_the_api(): void
    {
        $admin = $this->createUser('admin');
        $category = Category::create(['name' => 'Kategori Lama']);

        $this->actingAs($admin, 'web')
            ->patchJson('/api/v1/categories/'.$category->id, [
                'name' => 'Kategori Baru',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Kategori Baru');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Kategori Baru',
        ]);
    }

    public function test_admin_can_delete_unused_category_through_the_api(): void
    {
        $admin = $this->createUser('admin');
        $category = Category::create(['name' => 'Kategori Kosong']);

        $this->actingAs($admin, 'web')
            ->deleteJson('/api/v1/categories/'.$category->id)
            ->assertNoContent();

        $this->assertModelMissing($category);
    }

    public function test_category_delete_returns_409_when_books_use_it_through_the_api(): void
    {
        $admin = $this->createUser('admin');
        $category = Category::create(['name' => 'Kategori Terpakai']);
        $book = $this->createBook($category);

        $this->actingAs($admin, 'web')
            ->deleteJson('/api/v1/categories/'.$category->id)
            ->assertConflict()
            ->assertJsonPath('message', 'Kategori tidak dapat dihapus karena masih digunakan oleh buku.');

        $this->assertModelExists($category);
        $this->assertModelExists($book);
    }

    public function test_admin_can_create_a_book_copy_through_the_api(): void
    {
        $staff = $this->createUser('petugas');
        $category = Category::create(['name' => 'Kategori Eksemplar']);
        $book = $this->createBook($category);

        $this->actingAs($staff, 'web')
            ->postJson('/api/v1/copies', [
                'book_id' => $book->id,
                'inventory_code' => 'INV-API-001',
                'acquired_at' => '2026-01-15',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'available')
            ->assertJsonPath('data.inventory_code', 'INV-API-001');

        $this->assertDatabaseHas('book_copies', [
            'book_id' => $book->id,
            'inventory_code' => 'INV-API-001',
            'status' => 'available',
        ]);
    }

    public function test_copy_update_returns_409_when_copy_is_on_loan(): void
    {
        $staff = $this->createUser('petugas');
        $category = Category::create(['name' => 'Kategori Dipinjam']);
        $book = $this->createBook($category);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'inventory_code' => 'INV-ON-LOAN',
            'status' => 'on_loan',
        ]);

        $this->actingAs($staff, 'web')
            ->putJson('/api/v1/copies/'.$copy->id, [
                'inventory_code' => 'INV-CHANGED',
            ])
            ->assertConflict();

        $this->assertDatabaseHas('book_copies', [
            'id' => $copy->id,
            'inventory_code' => 'INV-ON-LOAN',
            'status' => 'on_loan',
        ]);
    }

    public function test_member_creation_through_the_api_assigns_member_role_and_hashes_password(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin, 'web')
            ->postJson('/api/v1/members', [
                'name' => 'Anggota API',
                'email' => 'anggota-api@example.test',
                'password' => 'password-aman',
                'password_confirmation' => 'password-aman',
                'member_no' => 'M-API-001',
                'phone' => '08123456789',
                'joined_at' => '2026-11-14',
                'status' => 'active',
            ])
            ->assertCreated()
            ->assertJsonPath('data.member_no', 'M-API-001')
            ->assertJsonMissingPath('data.user.password');

        $user = User::query()->where('email', 'anggota-api@example.test')->firstOrFail();
        $member = Member::query()->where('member_no', 'M-API-001')->firstOrFail();

        $this->assertSame('anggota', $user->role->slug);
        $this->assertTrue(Hash::check('password-aman', $user->password));
        $this->assertSame($user->id, $member->user_id);
    }

    public function test_member_update_ignores_an_attempt_to_change_the_account_role(): void
    {
        $admin = $this->createUser('admin');
        $memberUser = $this->createUser('anggota');
        $memberRoleId = $memberUser->role_id;
        $member = $this->createMember($memberUser);
        $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();

        $this->actingAs($admin, 'web')
            ->putJson('/api/v1/members/'.$member->id, [
                'name' => 'Nama Anggota Diperbarui',
                'role_id' => $adminRole->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.user.name', 'Nama Anggota Diperbarui');

        $this->assertDatabaseHas('users', [
            'id' => $memberUser->id,
            'role_id' => $memberRoleId,
            'name' => 'Nama Anggota Diperbarui',
        ]);
    }

    public function test_admin_can_create_a_staff_account_through_the_api(): void
    {
        $admin = $this->createUser('admin');
        $staffRole = Role::query()->where('slug', 'petugas')->firstOrFail();

        $this->actingAs($admin, 'web')
            ->postJson('/api/v1/users', [
                'role_id' => $staffRole->id,
                'name' => 'Petugas API',
                'email' => 'petugas-api@example.test',
                'password' => 'password-aman',
                'password_confirmation' => 'password-aman',
                'is_active' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.role.slug', 'petugas')
            ->assertJsonMissingPath('data.password');

        $user = User::query()->where('email', 'petugas-api@example.test')->firstOrFail();

        $this->assertSame($staffRole->id, $user->role_id);
        $this->assertTrue(Hash::check('password-aman', $user->password));
    }

    public function test_staff_account_api_rejects_the_member_role(): void
    {
        $admin = $this->createUser('admin');
        $memberRole = Role::query()->where('slug', 'anggota')->firstOrFail();

        $this->actingAs($admin, 'web')
            ->postJson('/api/v1/users', [
                'role_id' => $memberRole->id,
                'name' => 'Role Tidak Diizinkan',
                'email' => 'role-tidak-diizinkan@example.test',
                'password' => 'password-aman',
                'password_confirmation' => 'password-aman',
                'is_active' => true,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role_id');

        $this->assertDatabaseMissing('users', [
            'email' => 'role-tidak-diizinkan@example.test',
        ]);
    }

    public function test_petugas_receives_403_for_admin_only_api_routes(): void
    {
        $staff = $this->createUser('petugas');

        $this->actingAs($staff, 'web')
            ->getJson('/api/v1/users')
            ->assertForbidden();

        $this->actingAs($staff, 'web')
            ->getJson('/api/v1/access/roles')
            ->assertForbidden();
    }

    public function test_admin_cannot_disable_their_own_account_through_the_api(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin, 'web')
            ->patchJson('/api/v1/users/'.$admin->id, [
                'is_active' => false,
            ])
            ->assertConflict();

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'is_active' => true,
        ]);
    }

    public function test_admin_cannot_change_their_own_role_through_the_api(): void
    {
        $admin = $this->createUser('admin');
        $staffRole = Role::query()->where('slug', 'petugas')->firstOrFail();

        $this->actingAs($admin, 'web')
            ->patchJson('/api/v1/users/'.$admin->id, [
                'role_id' => $staffRole->id,
            ])
            ->assertConflict();

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role_id' => $admin->role_id,
        ]);
    }

    public function test_admin_cannot_delete_their_own_account_through_the_api(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin, 'web')
            ->deleteJson('/api/v1/users/'.$admin->id)
            ->assertConflict();

        $this->assertModelExists($admin);
    }

    public function test_admin_can_replace_staff_permissions_through_the_api(): void
    {
        $admin = $this->createUser('admin');
        $staffRole = Role::query()->where('slug', 'petugas')->firstOrFail();
        $booksPermission = Permission::query()->where('slug', 'books.manage')->firstOrFail();
        $copiesPermission = Permission::query()->where('slug', 'copies.manage')->firstOrFail();

        $this->actingAs($admin, 'web')
            ->putJson('/api/v1/access/roles/'.$staffRole->id, [
                'permission_ids' => [$booksPermission->id],
            ])
            ->assertOk()
            ->assertJsonPath('data.permissions.0.slug', 'books.manage');

        $this->assertDatabaseHas('permission_role', [
            'role_id' => $staffRole->id,
            'permission_id' => $booksPermission->id,
        ]);
        $this->assertDatabaseMissing('permission_role', [
            'role_id' => $staffRole->id,
            'permission_id' => $copiesPermission->id,
        ]);
    }

    public function test_role_api_rejects_permissions_outside_the_role_allowlist(): void
    {
        $admin = $this->createUser('admin');
        $memberRole = Role::query()->where('slug', 'anggota')->firstOrFail();
        $booksPermission = Permission::query()->where('slug', 'books.manage')->firstOrFail();
        $catalogPermission = Permission::query()->where('slug', 'catalog.view')->firstOrFail();

        $this->actingAs($admin, 'web')
            ->putJson('/api/v1/access/roles/'.$memberRole->id, [
                'permission_ids' => [$booksPermission->id],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('permission_ids.0');

        $this->assertDatabaseHas('permission_role', [
            'role_id' => $memberRole->id,
            'permission_id' => $catalogPermission->id,
        ]);
        $this->assertDatabaseMissing('permission_role', [
            'role_id' => $memberRole->id,
            'permission_id' => $booksPermission->id,
        ]);
    }

    private function createUser(string $roleSlug): User
    {
        $this->seed(PermissionSeeder::class);
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();

        return User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }

    private function createMember(User $user): Member
    {
        return Member::create([
            'user_id' => $user->id,
            'member_no' => 'M-API-ROLE-001',
            'joined_at' => '2026-01-01',
            'status' => 'active',
        ]);
    }

    private function createBook(Category $category): Book
    {
        return Book::create([
            'category_id' => $category->id,
            'title' => 'Buku '.$category->id,
            'author' => 'Penulis',
            'is_active' => true,
        ]);
    }
}
