<?php

declare(strict_types=1);

namespace App\Dto;

readonly class ItemDto
{
    public function __construct(
        public string $sellerSku,
        public string $sellerFulfillmentOrderItemId,
        public int $quantity,
    ) {
    }

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return [
            'sellerSku' => $this->sellerSku,
            'sellerFulfillmentOrderItemId' => $this->sellerFulfillmentOrderItemId,
            'quantity' => $this->quantity,
        ];
    }
}
