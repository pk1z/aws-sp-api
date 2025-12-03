<?php

declare(strict_types=1);

namespace App\Data;

use App\Dto\OrderDto;

abstract class AbstractOrder
{
    public function __construct(private readonly int $id)
    {
    }

    private ?OrderDto $dto = null;

    abstract protected function loadOrderDto(int $id): OrderDto;

    final public function getOrderId(): int
    {
        return $this->id;
    }

    final public function load(): void
    {
        $this->dto = $this->loadOrderDto($this->getOrderId());
    }

    final public function getDto(): OrderDto
    {
        if ($this->dto === null) {
            $this->load();
        }

        return $this->dto;
    }
}
