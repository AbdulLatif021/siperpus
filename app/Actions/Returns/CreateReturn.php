<?php

namespace App\Actions\Returns;

use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\LoanReturn;
use App\Models\ReturnItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateReturn
{
    /**
     * @param  array{
     *     loan_id: int,
     *     processed_by_user_id: int,
     *     returned_at: string,
     *     loan_item_ids: array<int, int>,
     *     conditions: array<int, string>,
     *     item_notes?: array<int, ?string>,
     *     notes?: ?string
     * }  $attributes
     */
    public function handle(array $attributes): LoanReturn
    {
        return DB::transaction(function () use ($attributes): LoanReturn {
            $loan = Loan::with('items.returnItem')->findOrFail($attributes['loan_id']);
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

            if ($loan->status !== 'active') {
                throw ValidationException::withMessages([
                    'loan_id' => 'Peminjaman ini sudah selesai.',
                ]);
            }

            $items = LoanItem::query()
                ->with('bookCopy')
                ->where('loan_id', $loan->id)
                ->whereIn('id', $attributes['loan_item_ids'])
                ->whereDoesntHave('returnItem')
                ->lockForUpdate()
                ->get();

            if ($items->count() !== count($attributes['loan_item_ids'])) {
                throw ValidationException::withMessages([
                    'loan_item_ids' => 'Pilih hanya eksemplar dari peminjaman ini yang belum dikembalikan.',
                ]);
            }

            foreach ($items as $item) {
                if ($item->bookCopy->status !== 'on_loan') {
                    throw ValidationException::withMessages([
                        'loan_item_ids' => 'Status eksemplar tidak sesuai dengan data peminjaman.',
                    ]);
                }

                if (! array_key_exists($item->id, $attributes['conditions'])) {
                    throw ValidationException::withMessages([
                        'conditions' => 'Kondisi setiap eksemplar yang dikembalikan wajib dipilih.',
                    ]);
                }
            }

            $return = LoanReturn::create([
                'processed_by_user_id' => $staff->id,
                'returned_at' => $attributes['returned_at'],
                'notes' => $attributes['notes'] ?? null,
            ]);

            foreach ($items as $item) {
                $condition = $attributes['conditions'][$item->id];

                ReturnItem::create([
                    'return_id' => $return->id,
                    'loan_item_id' => $item->id,
                    'condition_on_return' => $condition,
                    'notes' => $attributes['item_notes'][$item->id] ?? null,
                ]);

                $updatedCopy = BookCopy::query()
                    ->whereKey($item->book_copy_id)
                    ->where('status', 'on_loan')
                    ->update([
                        'status' => $condition === 'good' ? 'available' : 'maintenance',
                        'updated_at' => now(),
                    ]);

                if ($updatedCopy !== 1) {
                    throw ValidationException::withMessages([
                        'loan_item_ids' => 'Status eksemplar berubah saat pengembalian diproses. Silakan muat ulang halaman.',
                    ]);
                }
            }

            if (! $loan->items()->whereDoesntHave('returnItem')->exists()) {
                $loan->update(['status' => 'completed']);
            }

            return $return;
        });
    }
}
