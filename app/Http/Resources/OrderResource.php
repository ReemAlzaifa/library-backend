<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'payment_status' => $this->payment_status,
            'payment_method' => $this->payment_method,
            'has_payment_proof' => $this->paymentProof !== null,
            'address' => $this->address,
            'latitude' => (float) $this->latitude,
            'longitude' => (float) $this->longitude,
            'total_price' => (float) $this->total_price,
            'created_at' => $this->created_at->copy()->utc()->format('Y-m-d\TH:i:s\Z'),
            'borrower' => $this->whenLoaded('borrower', fn () => [
                'id' => $this->borrower->id,
                'name' => $this->borrower->name,
                'phone' => $this->borrower->phone,
            ]),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'id' => $item->id,
                'book' => $item->book ? ['id' => $item->book->id, 'title' => $item->book->title] : null,
                'quantity' => (int) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'return_date' => $item->return_date->format('Y-m-d'),
                'days_remaining' => (int) now()->startOfDay()->diffInDays($item->return_date->copy()->startOfDay(), false),
            ])->all()),
        ];
    }
}