<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_for_protected_routes(): void
    {
        $this->get(route('login'))->assertOk();
        $this->get(route('users.index'))->assertRedirectToRoute('login');
    }

    public function test_valid_active_user_can_login_and_session_is_authenticated(): void
    {
        $user = $this->createUser('admin');

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirectToRoute('dashboard');
        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_invalid_credentials_do_not_authenticate_user(): void
    {
        $user = $this->createUser('admin');

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_inactive_account_cannot_login(): void
    {
        $user = $this->createUser('admin', ['is_active' => false]);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_inactive_member_profile_cannot_login(): void
    {
        $user = $this->createUser('anggota');
        $this->createMember($user, 'M-100', 'inactive');

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_logout_invalidates_authentication(): void
    {
        $user = $this->createUser('admin');

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirectToRoute('login');

        $this->assertGuest();
    }

    public function test_admin_can_access_management_routes(): void
    {
        $this->actingAs($this->createUser('admin'));

        $this->get(route('users.index'))->assertOk();
        $this->get(route('categories.index'))->assertOk();
        $this->get(route('access.index'))->assertOk();
    }

    public function test_petugas_cannot_manage_accounts_or_access_settings(): void
    {
        $this->actingAs($this->createUser('petugas'));

        $this->get(route('books.index'))->assertOk();
        $this->get(route('users.index'))->assertForbidden();
        $this->get(route('categories.index'))->assertForbidden();
        $this->get(route('access.index'))->assertForbidden();
    }

    public function test_admin_can_revoke_petugas_permission_and_route_enforces_it(): void
    {
        $this->seed(PermissionSeeder::class);
        $admin = $this->createUser('admin');
        $petugas = $this->createUser('petugas');
        $role = Role::where('slug', 'petugas')->firstOrFail();

        $response = $this->actingAs($admin)->put(route('access.roles.update', $role), []);

        $response->assertRedirectToRoute('access.index');
        $this->assertFalse($petugas->fresh()->hasPermission('books.manage'));
        $this->actingAs($petugas)->get(route('books.index'))->assertForbidden();
    }

    public function test_member_can_see_catalog_and_only_their_own_loan_records(): void
    {
        $memberUser = $this->createUser('anggota');
        $otherMemberUser = $this->createUser('anggota');
        $member = $this->createMember($memberUser, 'M-101');
        $otherMember = $this->createMember($otherMemberUser, 'M-102');
        $category = Category::create(['name' => 'Koleksi Umum']);
        $book = Book::create([
            'category_id' => $category->id,
            'title' => 'Katalog Terlihat',
            'author' => 'Penulis',
            'is_active' => true,
        ]);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'inventory_code' => 'INV-MEMBER-1',
            'status' => 'on_loan',
        ]);
        $ownLoan = $this->createLoan($member, $copy);

        $otherCopy = BookCopy::create([
            'book_id' => $book->id,
            'inventory_code' => 'INV-MEMBER-2',
            'status' => 'on_loan',
        ]);
        $otherLoan = $this->createLoan($otherMember, $otherCopy);

        $this->actingAs($memberUser);
        $this->get(route('catalog.index'))->assertOk()->assertSee('Katalog Terlihat');
        $this->get(route('member.loans.index'))->assertOk()->assertSee('#'.$ownLoan->id);
        $this->get(route('member.loans.show', $ownLoan))->assertOk();
        $this->get(route('member.loans.show', $otherLoan))->assertNotFound();
        $this->get(route('books.index'))->assertForbidden();
        $this->get(route('users.index'))->assertForbidden();
    }

    public function test_active_middleware_logs_out_user_after_account_is_disabled(): void
    {
        $user = $this->createUser('admin');
        $this->actingAs($user);
        $user->update(['is_active' => false]);

        $this->get(route('dashboard'))->assertRedirectToRoute('login');
        $this->assertGuest();
    }

    public function test_admin_bootstrap_command_creates_a_hashed_account_without_default_credentials(): void
    {
        $this->seed(PermissionSeeder::class);

        $this->artisan('app:create-admin-user')
            ->expectsQuestion('Nama admin', 'Admin CLI')
            ->expectsQuestion('Email admin', 'admin-cli@example.test')
            ->expectsQuestion('Kata sandi admin (minimal 8 karakter)', 'rahasia-aman')
            ->expectsQuestion('Ulangi kata sandi admin', 'rahasia-aman')
            ->assertExitCode(0);

        $user = User::where('email', 'admin-cli@example.test')->firstOrFail();
        $this->assertSame('admin', $user->role->slug);
        $this->assertTrue(Hash::check('rahasia-aman', $user->password));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createUser(string $roleSlug, array $attributes = []): User
    {
        $this->seed(PermissionSeeder::class);
        $role = Role::where('slug', $roleSlug)->firstOrFail();

        return User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
            ...$attributes,
        ]);
    }

    private function createMember(User $user, string $memberNumber, string $status = 'active'): Member
    {
        return Member::create([
            'user_id' => $user->id,
            'member_no' => $memberNumber,
            'joined_at' => '2026-01-01',
            'status' => $status,
        ]);
    }

    private function createLoan(Member $member, BookCopy $copy): Loan
    {
        $staffRole = Role::where('slug', 'petugas')->firstOrFail();
        $staff = User::factory()->create(['role_id' => $staffRole->id]);
        $loan = Loan::create([
            'member_id' => $member->id,
            'processed_by_user_id' => $staff->id,
            'loan_date' => '2026-11-14',
            'due_date' => '2026-11-21',
            'status' => 'active',
        ]);

        LoanItem::create([
            'loan_id' => $loan->id,
            'book_copy_id' => $copy->id,
        ]);

        return $loan;
    }
}
