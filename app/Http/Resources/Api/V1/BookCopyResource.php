<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookCopyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'book_id' => $this->book_id,
            'inventory_code' => $this->inventory_code,
            'acquired_at' => $this->acquired_at?->toDateString(),
            'status' => $this->status,
            'book' => $this->whenLoaded('book', fn (): BookResource => new BookResource($this->book)),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
