<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'member' => $this->whenLoaded('member', fn (): array => [
                'id' => $this->member->id,
                'member_no' => $this->member->member_no,
                'name' => $this->member->user->name,
            ]),
            'processed_by' => $this->whenLoaded('processedByUser', fn (): array => [
                'id' => $this->processedByUser->id,
                'name' => $this->processedByUser->name,
            ]),
            'loan_date' => $this->loan_date?->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'status' => $this->status,
            'is_overdue' => $this->status === 'active' && $this->due_date?->isBefore(today()),
            'notes' => $this->notes,
            'items_count' => $this->whenCounted('items'),
            'items' => LoanItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
