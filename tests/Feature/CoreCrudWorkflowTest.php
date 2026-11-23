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

class CoreCrudWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_can_be_created_with_validated_data(): void
    {
        $this->signInAsRole('admin');

        $response = $this->post(route('categories.store'), [
            'name' => 'Sains',
            'description' => 'Buku ilmu pengetahuan.',
        ]);

        $response->assertRedirectToRoute('categories.index');
        $this->assertDatabaseHas('categories', [
            'name' => 'Sains',
            'description' => 'Buku ilmu pengetahuan.',
        ]);
    }

    public function test_category_cannot_be_deleted_while_books_use_it(): void
    {
        $this->signInAsRole('admin');
        $category = Category::create(['name' => 'Sejarah']);
        $book = $this->createBook($category);

        $response = $this->delete(route('categories.destroy', $category));

        $response->assertSessionHas('error');
        $this->assertModelExists($book);
        $this->assertModelExists($category);
    }

    public function test_category_list_escapes_user_supplied_name(): void
    {
        $this->signInAsRole('admin');
        Category::create(['name' => '<script>alert(1)</script>']);

        $response = $this->get(route('categories.index'));

        $response->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_member_creation_creates_one_member_role_account_with_hashed_password(): void
    {
        $this->seed(PermissionSeeder::class);
        $this->signInAsRole('admin');

        $response = $this->post(route('members.store'), [
            'name' => 'Anggota Contoh',
            'email' => 'anggota@example.test',
            'password' => 'password-aman',
            'password_confirmation' => 'password-aman',
            'member_no' => 'M-2026-001',
            'phone' => '08123456789',
            'joined_at' => '2026-11-14',
            'status' => 'active',
        ]);

        $response->assertRedirectToRoute('members.index');
        $user = User::where('email', 'anggota@example.test')->firstOrFail();
        $this->assertSame('anggota', $user->role->slug);
        $this->assertTrue(Hash::check('password-aman', $user->password));
        $this->assertDatabaseHas('members', [
            'user_id' => $user->id,
            'member_no' => 'M-2026-001',
        ]);
        $this->get(route('members.show', $user->member))->assertOk();
    }

    public function test_staff_account_can_be_created_with_one_staff_role(): void
    {
        $this->seed(PermissionSeeder::class);
        $this->signInAsRole('admin');
        $role = Role::where('slug', 'petugas')->firstOrFail();

        $response = $this->post(route('users.store'), [
            'role_id' => $role->id,
            'name' => 'Petugas Contoh',
            'email' => 'petugas@example.test',
            'password' => 'password-aman',
            'password_confirmation' => 'password-aman',
            'is_active' => '1',
        ]);

        $response->assertRedirectToRoute('users.index');
        $user = User::where('email', 'petugas@example.test')->firstOrFail();
        $this->assertSame($role->id, $user->role_id);
        $this->assertSame('petugas', $user->role->slug);
        $this->get(route('users.index'))->assertOk();
    }

    public function test_staff_account_cannot_be_created_with_member_role(): void
    {
        $this->seed(PermissionSeeder::class);
        $this->signInAsRole('admin');
        $memberRole = Role::where('slug', 'anggota')->firstOrFail();

        $response = $this->post(route('users.store'), [
            'role_id' => $memberRole->id,
            'name' => 'Akun Salah',
            'email' => 'salah@example.test',
            'password' => 'password-aman',
            'password_confirmation' => 'password-aman',
            'is_active' => '1',
        ]);

        $response->assertSessionHasErrors('role_id');
        $this->assertDatabaseMissing('users', ['email' => 'salah@example.test']);
    }

    public function test_book_can_be_created_with_existing_category(): void
    {
        $this->signInAsRole('admin');
        $category = Category::create(['name' => 'Teknologi']);

        $response = $this->post(route('books.store'), [
            'category_id' => $category->id,
            'title' => 'Dasar Pemrograman',
            'author' => 'Penulis Contoh',
            'is_active' => '1',
        ]);

        $book = Book::where('title', 'Dasar Pemrograman')->firstOrFail();
        $response->assertRedirectToRoute('books.show', $book);
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'category_id' => $category->id,
            'is_active' => true,
        ]);
        $this->get(route('books.show', $book))->assertOk();
    }

    public function test_loan_cannot_be_created_with_unavailable_copy(): void
    {
        [$member, $staff] = $this->createBorrowingAccounts();
        $this->actingAs($staff);
        $copy = $this->createCopy(status: 'maintenance');

        $response = $this->post(route('loans.store'), $this->loanPayload($member, $staff, [$copy]));

        $response->assertSessionHasErrors('book_copy_ids');
        $this->assertDatabaseCount('loans', 0);
        $this->assertDatabaseHas('book_copies', [
            'id' => $copy->id,
            'status' => 'maintenance',
        ]);
    }

    public function test_valid_loan_reserves_available_copy_and_records_history(): void
    {
        [$member, $staff] = $this->createBorrowingAccounts();
        $this->actingAs($staff);
        $copy = $this->createCopy();

        $response = $this->post(route('loans.store'), $this->loanPayload($member, $staff, [$copy]));

        $loan = Loan::query()->firstOrFail();
        $response->assertRedirectToRoute('loans.show', $loan);
        $this->assertDatabaseHas('loan_items', [
            'loan_id' => $loan->id,
            'book_copy_id' => $copy->id,
        ]);
        $this->assertDatabaseHas('book_copies', [
            'id' => $copy->id,
            'status' => 'on_loan',
        ]);
        $this->get(route('loans.show', $loan))->assertOk();
    }

    public function test_partial_returns_update_copy_state_and_complete_loan_after_last_item(): void
    {
        [$member, $staff] = $this->createBorrowingAccounts();
        $this->actingAs($staff);
        $firstCopy = $this->createCopy(status: 'on_loan');
        $secondCopy = $this->createCopy(status: 'on_loan');
        $loan = Loan::create([
            'member_id' => $member->id,
            'processed_by_user_id' => $staff->id,
            'loan_date' => '2026-11-14',
            'due_date' => '2026-11-21',
            'status' => 'active',
        ]);
        $firstItem = LoanItem::create(['loan_id' => $loan->id, 'book_copy_id' => $firstCopy->id]);
        $secondItem = LoanItem::create(['loan_id' => $loan->id, 'book_copy_id' => $secondCopy->id]);

        $firstResponse = $this->post(route('returns.store'), $this->returnPayload($loan, $staff, $firstItem, 'damaged'));

        $firstReturn = $loan->fresh()->items()->firstOrFail()->returnItem->loanReturn;
        $firstResponse->assertRedirectToRoute('returns.show', $firstReturn);
        $this->get(route('returns.show', $firstReturn))->assertOk();
        $this->get(route('returns.index'))->assertOk();
        $this->assertDatabaseHas('book_copies', ['id' => $firstCopy->id, 'status' => 'maintenance']);
        $this->assertDatabaseHas('loans', ['id' => $loan->id, 'status' => 'active']);

        $duplicateResponse = $this->post(route('returns.store'), $this->returnPayload($loan, $staff, $firstItem, 'good'));

        $duplicateResponse->assertSessionHasErrors('loan_item_ids');
        $this->assertDatabaseCount('return_items', 1);
        $this->assertDatabaseHas('book_copies', ['id' => $firstCopy->id, 'status' => 'maintenance']);

        $secondResponse = $this->post(route('returns.store'), $this->returnPayload($loan, $staff, $secondItem, 'good'));

        $secondReturn = $loan->fresh()->items()->whereKey($secondItem->id)->firstOrFail()->returnItem->loanReturn;
        $secondResponse->assertRedirectToRoute('returns.show', $secondReturn);
        $this->assertDatabaseHas('book_copies', ['id' => $secondCopy->id, 'status' => 'available']);
        $this->assertDatabaseHas('loans', ['id' => $loan->id, 'status' => 'completed']);
        $this->assertDatabaseCount('return_items', 2);
    }

    public function test_core_crud_pages_render_without_existing_records(): void
    {
        $this->signInAsRole('admin');

        foreach ([
            'dashboard',
            'categories.index',
            'categories.create',
            'books.index',
            'books.create',
            'copies.index',
            'copies.create',
            'members.index',
            'members.create',
            'users.index',
            'users.create',
            'loans.index',
            'loans.create',
            'returns.index',
            'returns.create',
        ] as $routeName) {
            $this->get(route($routeName))->assertOk();
        }
    }

    /**
     * @return array{Member, User}
     */
    private function createBorrowingAccounts(): array
    {
        $this->seed(PermissionSeeder::class);
        $memberRole = Role::where('slug', 'anggota')->firstOrFail();
        $staffRole = Role::where('slug', 'petugas')->firstOrFail();
        $memberUser = User::factory()->create(['role_id' => $memberRole->id, 'is_active' => true]);
        $staff = User::factory()->create(['role_id' => $staffRole->id, 'is_active' => true]);

        $member = Member::create([
            'user_id' => $memberUser->id,
            'member_no' => 'M-001',
            'joined_at' => '2026-01-01',
            'status' => 'active',
        ]);

        return [$member, $staff];
    }

    private function signInAsRole(string $roleSlug): User
    {
        $this->seed(PermissionSeeder::class);
        $role = Role::where('slug', $roleSlug)->firstOrFail();
        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        $this->actingAs($user);

        return $user;
    }

    private function createBook(Category $category): Book
    {
        return Book::create([
            'category_id' => $category->id,
            'title' => 'Buku Contoh',
            'author' => 'Penulis',
            'is_active' => true,
        ]);
    }

    private function createCopy(string $status = 'available'): BookCopy
    {
        $category = Category::create(['name' => 'Kategori '.(Category::count() + 1)]);
        $book = $this->createBook($category);

        return BookCopy::create([
            'book_id' => $book->id,
            'inventory_code' => 'INV-'.(BookCopy::count() + 1),
            'status' => $status,
        ]);
    }

    /**
     * @param  array<int, BookCopy>  $copies
     * @return array<string, mixed>
     */
    private function loanPayload(Member $member, User $staff, array $copies): array
    {
        return [
            'member_id' => $member->id,
            'processed_by_user_id' => $staff->id,
            'loan_date' => '2026-11-14',
            'due_date' => '2026-11-21',
            'book_copy_ids' => array_map(fn (BookCopy $copy): int => $copy->id, $copies),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function returnPayload(Loan $loan, User $staff, LoanItem $item, string $condition): array
    {
        return [
            'loan_id' => $loan->id,
            'processed_by_user_id' => $staff->id,
            'returned_at' => '2026-11-14 10:30:00',
            'loan_item_ids' => [$item->id],
            'conditions' => [$item->id => $condition],
        ];
    }
}
