<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReturnItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'loan_item' => $this->whenLoaded('loanItem', fn (): array => [
                'id' => $this->loanItem->id,
                'loan_id' => $this->loanItem->loan_id,
                'inventory_code' => $this->loanItem->bookCopy->inventory_code,
                'book_title' => $this->loanItem->bookCopy->book->title,
                'member_name' => $this->loanItem->loan->member->user->name,
            ]),
            'condition_on_return' => $this->condition_on_return,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
        ];
    }
}
