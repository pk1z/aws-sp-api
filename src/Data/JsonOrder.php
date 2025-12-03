<?php

declare(strict_types=1);

namespace App\Data;

use App\Dto\OrderDto;
use Override;
use RuntimeException;

class JsonOrder extends AbstractOrder
{
    private string $dir;

    public function __construct(int $id, string $dir)
    {
        parent::__construct($id);
        $this->dir = rtrim($dir, '/');
    }

    #[Override]
    protected function loadOrderDto(int $id): OrderDto
    {
        $file = $this->dir . '/order.' . $id . '.json';
        if (!is_file($file)) {
            throw new RuntimeException('Order fixture not found: ' . $file);
        }
        $json = file_get_contents($file);
        if ($json === false) {
            throw new RuntimeException('Failed to read order fixture: ' . $file);
        }
        $data = json_decode($json, true);
        if (!is_array($data)) {
            throw new RuntimeException('Invalid JSON in order fixture: ' . $file);
        }

        return OrderDto::fromArray($data);
    }
}
