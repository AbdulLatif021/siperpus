<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoanItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'book_copy' => $this->whenLoaded('bookCopy', fn (): BookCopyResource => new BookCopyResource($this->bookCopy)),
            'return_item' => $this->whenLoaded(
                'returnItem',
                fn (): ?ReturnItemResource => $this->returnItem === null ? null : new ReturnItemResource($this->returnItem),
            ),
        ];
    }
}
