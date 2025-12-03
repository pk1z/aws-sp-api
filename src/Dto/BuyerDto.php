<?php

declare(strict_types=1);

namespace App\Dto;

use App\Data\BuyerInterface;
use ArrayAccess;
use LogicException;
use Override;

/**
 * Buyer data transfer object. Implements ArrayAccess for backward compatibility
 * with existing code expecting BuyerInterface.
 */
readonly class BuyerDto implements BuyerInterface
{
    public function __construct(
        public ?string $countryCode,
        public ?string $state,
        public ?string $city,
        public ?string $zip,
        public ?string $name,
        public ?string $shopUsername,
        public ?string $email,
        public ?string $phone,
        public ?string $addressLine1,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        // Try to split address string into the first line if present
        $addr = isset($data['address']) && is_string($data['address']) ? trim($data['address']) : '';
        $addrLine1 = null;
        if ($addr !== '') {
            $parts = preg_split('/\r?\n/', $addr);
            $addrLine1 = $parts && isset($parts[1]) ? trim($parts[1]) : ($parts ? trim((string)$parts[0]) : null);
        }

        return new self(
            countryCode: isset($data['country_code']) ? (string)$data['country_code'] : (isset($data['country']) ? (string)$data['country'] : null),
            state: isset($data['state']) ? (string)$data['state'] : (isset($data['stateOrRegion']) ? (string)$data['stateOrRegion'] : (isset($data['region']) ? (string)$data['region'] : null)),
            city: isset($data['city']) ? (string)$data['city'] : (isset($data['locality']) ? (string)$data['locality'] : null),
            zip: isset($data['zip']) ? (string)$data['zip'] : (isset($data['postal_code']) ? (string)$data['postal_code'] : (isset($data['post_code']) ? (string)$data['post_code'] : (isset($data['postcode']) ? (string)$data['postcode'] : null))),
            name: isset($data['name']) ? (string)$data['name'] : (isset($data['recipient_name']) ? (string)$data['recipient_name'] : null),
            shopUsername: isset($data['shop_username']) ? (string)$data['shop_username'] : null,
            email: isset($data['email']) ? (string)$data['email'] : null,
            phone: isset($data['phone']) ? (string)$data['phone'] : null,
            addressLine1: isset($data['address_line1']) ? (string)$data['address_line1'] : (isset($data['address1']) ? (string)$data['address1'] : (isset($data['address_line_1']) ? (string)$data['address_line_1'] : $addrLine1)),
        );
    }

    // ArrayAccess for compatibility with BuyerInterface
    #[Override]
    public function offsetExists(mixed $offset): bool
    {
        return in_array((string)$offset, [
            'country_code','state','city','zip','name','shop_username','email','phone','address_line1',
        ], true);
    }

    #[Override]
    public function offsetGet(mixed $offset): mixed
    {
        return match ((string)$offset) {
            'country_code' => $this->countryCode,
            'state' => $this->state,
            'city' => $this->city,
            'zip' => $this->zip,
            'name' => $this->name,
            'shop_username' => $this->shopUsername,
            'email' => $this->email,
            'phone' => $this->phone,
            'address_line1' => $this->addressLine1,
            default => null,
        };
    }

    #[Override]
    public function offsetSet(mixed $offset, mixed $value): void
    {
        // Immutable; signal misuse clearly
        throw new LogicException('BuyerDto is readonly');
    }

    #[Override]
    public function offsetUnset(mixed $offset): void
    {
        throw new LogicException('BuyerDto is readonly');
    }
}
