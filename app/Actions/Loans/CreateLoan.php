<?php

namespace App\Actions\Loans;

use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateLoan
{
    /**
     * @param  array{
     *     member_id: int,
     *     processed_by_user_id: int,
     *     loan_date: string,
     *     due_date: string,
     *     book_copy_ids: array<int, int>,
     *     notes?: ?string
     * }  $attributes
     */
    public function handle(array $attributes): Loan
    {
        return DB::transaction(function () use ($attributes): Loan {
            $member = Member::with('user')->findOrFail($attributes['member_id']);

            if ($member->status !== 'active' || ! $member->user->is_active) {
                throw ValidationException::withMessages([
                    'member_id' => 'Anggota tidak aktif dan tidak dapat melakukan peminjaman.',
                ]);
            }

            $staff = User::query()
                ->whereKey($attributes['processed_by_user_id'])
                ->where('is_active', true)
                ->whereHas('role', fn ($query) => $query->whereIn('slug', ['admin', 'petugas']))
                ->first();

            if ($staff === null) {
                throw ValidationException::withMessages([
                    'processed_by_user_id' => 'Petugas harus memiliki akun aktif dengan role Admin atau Petugas.',
                ]);
            }

            $copies = BookCopy::query()
                ->whereIn('id', $attributes['book_copy_ids'])
                ->where('status', 'available')
                ->whereHas('book', fn ($query) => $query->where('is_active', true))
                ->lockForUpdate()
                ->get();

            if ($copies->count() !== count($attributes['book_copy_ids'])) {
                throw ValidationException::withMessages([
                    'book_copy_ids' => 'Satu atau lebih eksemplar sudah tidak tersedia.',
                ]);
            }

            $loan = Loan::create([
                'member_id' => $member->id,
                'processed_by_user_id' => $staff->id,
                'loan_date' => $attributes['loan_date'],
                'due_date' => $attributes['due_date'],
                'status' => 'active',
                'notes' => $attributes['notes'] ?? null,
            ]);

            foreach ($copies as $copy) {
                $reserved = BookCopy::query()
                    ->whereKey($copy->id)
                    ->where('status', 'available')
                    ->update([
                        'status' => 'on_loan',
                        'updated_at' => now(),
                    ]);

                if ($reserved !== 1) {
                    throw ValidationException::withMessages([
                        'book_copy_ids' => 'Satu atau lebih eksemplar sudah tidak tersedia.',
                    ]);
                }

                $loan->items()->create(['book_copy_id' => $copy->id]);
            }

            return $loan;
        });
    }
}
