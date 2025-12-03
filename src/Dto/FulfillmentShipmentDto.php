<?php

declare(strict_types=1);

namespace App\Dto;

/** @immutable */
readonly class FulfillmentShipmentDto
{
    /**
     * @param PackageDto[] $packages
     */
    public function __construct(public array $packages)
    {
    }
}
