<?php

declare(strict_types=1);

namespace App\Dto;

readonly class PackageDto
{
    public function __construct(public ?string $trackingNumber)
    {
    }
}
