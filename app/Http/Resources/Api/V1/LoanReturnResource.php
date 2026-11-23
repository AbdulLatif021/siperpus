<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoanReturnResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'processed_by' => $this->whenLoaded('processedByUser', fn (): array => [
                'id' => $this->processedByUser->id,
                'name' => $this->processedByUser->name,
            ]),
            'returned_at' => $this->returned_at,
            'notes' => $this->notes,
            'items_count' => $this->whenCounted('items'),
            'items' => ReturnItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
