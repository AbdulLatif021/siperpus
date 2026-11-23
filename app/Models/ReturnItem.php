<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnItem extends Model
{
    protected $table = 'return_items';

    protected $fillable = [
        'return_id',
        'loan_item_id',
        'condition_on_return',
        'notes',
    ];

    public function loanReturn(): BelongsTo
    {
        return $this->belongsTo(LoanReturn::class, 'return_id');
    }

    public function loanItem(): BelongsTo
    {
        return $this->belongsTo(LoanItem::class);
    }
}
