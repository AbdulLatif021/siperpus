<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Loan;
use App\Models\LoanReturn;
use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class ApiV1Test extends TestCase
{
    use RefreshDatabase;

    public function test_guest_receives_json_401_for_protected_api_routes(): void
    {
        $this->getJson('/api/v1/books')
            ->assertUnauthorized()
            ->assertJsonStructure(['message']);
    }

    public function test_authenticated_web_session_can_call_json_api_endpoints(): void
    {
        $admin = $this->createUser('admin');
        config(['cors.allowed_origins' => ['http://localhost']]);

        $this->withHeaders(['Origin' => 'http://localhost'])
            ->post('/login', [
                'email' => $admin->email,
                'password' => 'password',
            ])->assertRedirectToRoute('dashboard');

        $this->withHeaders(['Origin' => 'http://localhost'])
            ->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.role', 'admin');
    }

    public function test_api_login_returns_200_with_an_expiring_sanctum_token_for_an_active_user(): void
    {
        $admin = $this->createUser('admin');
        config(['sanctum.expiration' => 1440]);

        $this->travelTo('2026-11-23 12:00:00 UTC', function () use ($admin): void {
            $this->postJson('/api/v1/auth/login', [
                'email' => $admin->email,
                'password' => 'password',
                'device_name' => 'Postman',
            ])
                ->assertOk()
                ->assertJsonStructure([
                    'data' => [
                        'access_token',
                        'token_type',
                        'expires_at',
                        'user' => ['id', 'name', 'email', 'role'],
                    ],
                ])
                ->assertJsonPath('data.token_type', 'Bearer')
                ->assertJsonPath('data.user.id', $admin->id)
                ->assertJsonPath('data.expires_at', '2026-11-24T12:00:00+00:00');

            $this->assertDatabaseCount('personal_access_tokens', 1);
            $this->assertSame(
                '2026-11-24 12:00:00',
                PersonalAccessToken::query()->firstOrFail()->expires_at->utc()->format('Y-m-d H:i:s'),
            );
        });
    }

    public function test_trusted_frontend_api_login_creates_a_web_session_without_returning_a_token(): void
    {
        $admin = $this->createUser('admin');

        $this->withHeaders(['Origin' => 'http://localhost'])
            ->postJson('/api/v1/auth/login', [
                'email' => $admin->email,
                'password' => 'password',
            ])
            ->assertOk()
            ->assertJsonPath('data.authenticated', true)
            ->assertJsonPath('data.user.id', $admin->id)
            ->assertJsonMissingPath('data.access_token');

        $this->assertAuthenticatedAs($admin, 'web');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_page_uses_api_login_with_a_web_form_fallback(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('action="'.route('login.store').'"', false)
            ->assertSee('data-api-url="'.route('v1.auth.login').'"', false);
    }

    public function test_staff_dashboard_uses_api_data_while_retaining_server_rendered_content(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin, 'web')
            ->get('/')->assertOk()
            ->assertSee('data-api-resource-url="'.route('v1.dashboard.show').'"', false)
            ->assertSee('data-api-list="recent_loans"', false)
            ->assertSee('Ringkasan SIPERPUS');
    }

    public function test_api_login_returns_401_when_credentials_are_invalid(): void
    {
        $admin = $this->createUser('admin');

        $this->postJson('/api/v1/auth/login', [
            'email' => $admin->email,
            'password' => 'wrong-password',
        ])
            ->assertUnauthorized()
            ->assertJsonStructure(['message']);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_api_login_returns_401_when_account_is_inactive(): void
    {
        $admin = $this->createUser('admin', ['is_active' => false]);

        $this->postJson('/api/v1/auth/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertUnauthorized();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_api_login_returns_401_when_member_profile_is_inactive(): void
    {
        $member = $this->createUser('anggota');
        $this->createMember($member, 'M-105', 'inactive');

        $this->postJson('/api/v1/auth/login', [
            'email' => $member->email,
            'password' => 'password',
        ])->assertUnauthorized();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_sanctum_bearer_token_can_access_protected_api_routes(): void
    {
        $admin = $this->createUser('admin');
        $token = $admin->createToken('test-client')->plainTextToken;

        $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.role', 'admin');
    }

    public function test_sanctum_bearer_token_can_create_api_resources_without_a_web_session(): void
    {
        $admin = $this->createUser('admin');
        $category = Category::create(['name' => 'Teknologi']);
        $token = $admin->createToken('test-client')->plainTextToken;

        $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->postJson('/api/v1/books', [
                'category_id' => $category->id,
                'title' => 'API Tanpa Sesi Web',
                'author' => 'Penulis',
                'is_active' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'API Tanpa Sesi Web');

        $this->assertDatabaseHas('books', ['title' => 'API Tanpa Sesi Web']);
    }

    public function test_invalid_sanctum_token_returns_401_for_protected_api_routes(): void
    {
        $this->withHeaders(['Authorization' => 'Bearer invalid-token'])
            ->getJson('/api/v1/dashboard')
            ->assertUnauthorized()
            ->assertJsonStructure(['message']);
    }

    public function test_inactive_account_token_returns_403_and_is_revoked(): void
    {
        $admin = $this->createUser('admin');
        $token = $admin->createToken('test-client');
        $admin->update(['is_active' => false]);

        $this->withHeaders(['Authorization' => 'Bearer '.$token->plainTextToken])
            ->getJson('/api/v1/dashboard')
            ->assertForbidden();

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $token->accessToken->id,
        ]);
    }

    public function test_expired_sanctum_token_returns_401_for_protected_api_routes(): void
    {
        $admin = $this->createUser('admin');
        $token = $admin->createToken('expired-client', ['*'], now()->subMinute())->plainTextToken;

        $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->getJson('/api/v1/dashboard')
            ->assertUnauthorized();
    }

    public function test_member_sanctum_token_returns_403_for_staff_management_routes(): void
    {
        $member = $this->createUser('anggota');
        $this->createMember($member, 'M-104');
        $token = $member->createToken('member-client')->plainTextToken;

        $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->getJson('/api/v1/users')
            ->assertForbidden();
    }

    public function test_api_logout_revokes_only_the_current_sanctum_token(): void
    {
        $admin = $this->createUser('admin');
        $otherToken = $admin->createToken('other-client');
        $currentToken = $admin->createToken('current-client');

        $this->withHeaders(['Authorization' => 'Bearer '.$currentToken->plainTextToken])
            ->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Sesi API berhasil diakhiri.');

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $currentToken->accessToken->id,
        ]);
        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $otherToken->accessToken->id,
        ]);
    }

    public function test_stateful_api_logout_invalidates_the_web_session(): void
    {
        $admin = $this->createUser('admin');
        config(['cors.allowed_origins' => ['http://localhost']]);

        $this->withHeaders(['Origin' => 'http://localhost'])
            ->post('/login', [
                'email' => $admin->email,
                'password' => 'password',
            ])->assertRedirectToRoute('dashboard');

        $this->withHeaders(['Origin' => 'http://localhost'])
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->assertGuest('web');
    }

    public function test_api_cors_allows_configured_origin_with_credentials(): void
    {
        config(['cors.allowed_origins' => ['https://frontend.example.test']]);

        $this->withHeaders([
            'Origin' => 'https://frontend.example.test',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'authorization,content-type',
        ])
            ->options('/api/v1/auth/login')
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'https://frontend.example.test')
            ->assertHeader('Access-Control-Allow-Credentials', 'true');
    }

    public function test_cors_allows_configured_origin_to_use_stateful_login(): void
    {
        config(['cors.allowed_origins' => ['https://frontend.example.test']]);

        $this->withHeaders([
            'Origin' => 'https://frontend.example.test',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'content-type,x-xsrf-token',
        ])
            ->options('/login')
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'https://frontend.example.test')
            ->assertHeader('Access-Control-Allow-Credentials', 'true');
    }

    public function test_api_cors_does_not_allow_an_unlisted_origin(): void
    {
        config(['cors.allowed_origins' => ['https://frontend.example.test']]);

        $this->withHeaders(['Origin' => 'https://untrusted.example.test'])
            ->getJson('/api/v1/dashboard')
            ->assertUnauthorized()
            ->assertHeader('Access-Control-Allow-Origin', 'https://frontend.example.test');
    }

    public function test_staff_can_search_paginated_books_but_cannot_manage_categories(): void
    {
        $staff = $this->createUser('petugas');
        $category = Category::create(['name' => 'Sains']);
        Book::create([
            'category_id' => $category->id,
            'title' => 'Sains Terapan',
            'author' => 'Penulis A',
            'is_active' => true,
        ]);
        Book::create([
            'category_id' => $category->id,
            'title' => 'Sejarah Kota',
            'author' => 'Penulis B',
            'is_active' => true,
        ]);

        $this->actingAs($staff, 'web')
            ->getJson('/api/v1/books?search=Sains&per_page=1')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.title', 'Sains Terapan')
            ->assertJsonPath('data.0.available_copies_count', 0);

        $this->actingAs($staff, 'web')
            ->getJson('/api/v1/categories')
            ->assertForbidden()
            ->assertJsonStructure(['message']);
    }

    public function test_api_book_creation_returns_201_and_validated_json_resource(): void
    {
        $admin = $this->createUser('admin');
        $category = Category::create(['name' => 'Teknologi']);

        $this->actingAs($admin, 'web')
            ->postJson('/api/v1/books', [
                'category_id' => $category->id,
                'title' => 'Pemrograman Laravel',
                'author' => 'Penulis Contoh',
                'is_active' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Pemrograman Laravel')
            ->assertJsonPath('data.category.id', $category->id);

        $this->assertDatabaseHas('books', [
            'category_id' => $category->id,
            'title' => 'Pemrograman Laravel',
        ]);
    }

    public function test_api_validation_errors_are_json_and_do_not_create_a_book(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin, 'web')
            ->postJson('/api/v1/books', ['title' => 'Data tidak lengkap'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id', 'author', 'is_active']);

        $this->assertDatabaseMissing('books', ['title' => 'Data tidak lengkap']);
    }

    public function test_api_user_resource_does_not_expose_password_or_remember_token(): void
    {
        $admin = $this->createUser('admin');
        $this->createUser('petugas');

        $this->actingAs($admin, 'web')
            ->getJson('/api/v1/users')
            ->assertOk()
            ->assertJsonMissingPath('data.0.password')
            ->assertJsonMissingPath('data.0.remember_token')
            ->assertJsonStructure([
                'data' => [[
                    'id',
                    'name',
                    'email',
                    'is_active',
                    'role',
                ]],
            ]);
    }

    public function test_member_can_read_only_their_own_loan_through_the_api(): void
    {
        $memberUser = $this->createUser('anggota');
        $member = $this->createMember($memberUser, 'M-101');
        $loan = $this->createLoan($member);

        $this->actingAs($memberUser, 'web')
            ->getJson('/api/v1/my/loans/'.$loan->id)
            ->assertOk()
            ->assertJsonPath('data.id', $loan->id)
            ->assertJsonPath('data.member.member_no', 'M-101');
    }

    public function test_member_gets_404_for_another_members_loan(): void
    {
        $memberUser = $this->createUser('anggota');
        $this->createMember($memberUser, 'M-103');
        $otherMember = $this->createMember($this->createUser('anggota'), 'M-102');
        $loan = $this->createLoan($otherMember);

        $this->actingAs($memberUser, 'web')
            ->getJson('/api/v1/my/loans/'.$loan->id)
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }

    public function test_inactive_account_receives_json_forbidden_response(): void
    {
        $user = $this->createUser('admin', ['is_active' => false]);

        $this->actingAs($user, 'web')
            ->getJson('/api/v1/dashboard')
            ->assertForbidden()
            ->assertJsonPath('message', 'Akun tidak aktif atau tidak memiliki profil yang valid.');
    }

    public function test_api_loan_creation_reserves_the_copy_and_returns_201(): void
    {
        $staff = $this->createUser('petugas');
        $member = $this->createMember($this->createUser('anggota'), 'M-201');
        $copy = $this->createCopy();

        $this->actingAs($staff, 'web')
            ->postJson('/api/v1/loans', [
                'member_id' => $member->id,
                'processed_by_user_id' => $staff->id,
                'loan_date' => '2026-11-21',
                'due_date' => '2026-11-28',
                'book_copy_ids' => [$copy->id],
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.items.0.book_copy.inventory_code', $copy->inventory_code);

        $this->assertDatabaseHas('book_copies', [
            'id' => $copy->id,
            'status' => 'on_loan',
        ]);
        $this->assertDatabaseHas('loans', [
            'member_id' => $member->id,
            'processed_by_user_id' => $staff->id,
            'status' => 'active',
        ]);
    }

    public function test_api_loan_rejects_an_unavailable_copy_without_creating_a_loan(): void
    {
        $staff = $this->createUser('petugas');
        $member = $this->createMember($this->createUser('anggota'), 'M-202');
        $copy = $this->createCopy('maintenance');

        $this->actingAs($staff, 'web')
            ->postJson('/api/v1/loans', [
                'member_id' => $member->id,
                'processed_by_user_id' => $staff->id,
                'loan_date' => '2026-11-21',
                'due_date' => '2026-11-28',
                'book_copy_ids' => [$copy->id],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('book_copy_ids');

        $this->assertDatabaseCount('loans', 0);
        $this->assertDatabaseHas('book_copies', [
            'id' => $copy->id,
            'status' => 'maintenance',
        ]);
    }

    public function test_api_return_creation_updates_copy_and_completes_the_loan(): void
    {
        $staff = $this->createUser('petugas');
        $member = $this->createMember($this->createUser('anggota'), 'M-301');
        $copy = $this->createCopy('on_loan');
        $loan = $this->createLoan($member, $copy);
        $item = $loan->items()->firstOrFail();

        $this->actingAs($staff, 'web')
            ->postJson('/api/v1/returns', [
                'loan_id' => $loan->id,
                'processed_by_user_id' => $staff->id,
                'returned_at' => '2026-11-21 10:30:00',
                'loan_item_ids' => [$item->id],
                'conditions' => [$item->id => 'good'],
            ])
            ->assertCreated()
            ->assertJsonPath('data.items.0.condition_on_return', 'good');

        $this->assertDatabaseHas('book_copies', [
            'id' => $copy->id,
            'status' => 'available',
        ]);
        $this->assertDatabaseHas('loans', [
            'id' => $loan->id,
            'status' => 'completed',
        ]);
        $this->assertDatabaseCount('return_items', 1);
    }

    public function test_api_does_not_allow_a_loan_item_to_be_returned_twice(): void
    {
        $staff = $this->createUser('petugas');
        $member = $this->createMember($this->createUser('anggota'), 'M-302');
        $copy = $this->createCopy('on_loan');
        $loan = $this->createLoan($member, $copy);
        $item = $loan->items()->firstOrFail();
        $return = LoanReturn::create([
            'processed_by_user_id' => $staff->id,
            'returned_at' => '2026-11-21 10:30:00',
        ]);
        $return->items()->create([
            'loan_item_id' => $item->id,
            'condition_on_return' => 'good',
        ]);

        $this->actingAs($staff, 'web')
            ->postJson('/api/v1/returns', [
                'loan_id' => $loan->id,
                'processed_by_user_id' => $staff->id,
                'returned_at' => '2026-11-21 11:00:00',
                'loan_item_ids' => [$item->id],
                'conditions' => [$item->id => 'good'],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('loan_item_ids');

        $this->assertDatabaseCount('returns', 1);
        $this->assertDatabaseCount('return_items', 1);
    }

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

    private function createCopy(string $status = 'available'): BookCopy
    {
        $category = Category::create(['name' => 'Kategori '.(Category::count() + 1)]);
        $book = Book::create([
            'category_id' => $category->id,
            'title' => 'Buku '.(Book::count() + 1),
            'author' => 'Penulis',
            'is_active' => true,
        ]);

        return BookCopy::create([
            'book_id' => $book->id,
            'inventory_code' => 'INV-'.(BookCopy::count() + 1),
            'status' => $status,
        ]);
    }

    private function createLoan(Member $member, ?BookCopy $copy = null): Loan
    {
        $staff = $this->createUser('petugas');
        $loan = Loan::create([
            'member_id' => $member->id,
            'processed_by_user_id' => $staff->id,
            'loan_date' => '2026-11-14',
            'due_date' => '2026-11-21',
            'status' => 'active',
        ]);

        if ($copy !== null) {
            $loan->items()->create(['book_copy_id' => $copy->id]);
        }

        return $loan;
    }
}
