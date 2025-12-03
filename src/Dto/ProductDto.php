<?php

declare(strict_types=1);

namespace App\Dto;

readonly class ProductDto
{
    public function __construct(
        public ?string $orderProductId,
        public ?string $sku,
        public ?string $productCode,
        public int $quantity,
    ) {
    }
}
