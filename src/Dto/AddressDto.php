<?php

declare(strict_types=1);

namespace App\Dto;

/**
 * Immutable address value object.
 */
readonly class AddressDto
{
    public function __construct(
        public string $name,
        public string $addressLine1,
        public string $city,
        public string $stateOrRegion,
        public string $postalCode,
        public string $countryCode,
        public string $phone,
    ) {
    }

    /**
     * @return array<string,string>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'addressLine1' => $this->addressLine1,
            'city' => $this->city,
            'stateOrRegion' => $this->stateOrRegion,
            'postalCode' => $this->postalCode,
            'countryCode' => $this->countryCode,
            'phone' => $this->phone,
        ];
    }
}
