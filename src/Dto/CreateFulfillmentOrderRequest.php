<?php

declare(strict_types=1);

namespace App\Dto;

use App\Enum\FulfillmentAction;
use App\Enum\FulfillmentPolicy;
use App\Enum\ShippingSpeedCategory;

/**
 * DTO for SP-API createFulfillmentOrder.
 */
readonly class CreateFulfillmentOrderRequest
{
    /**
     * @param ItemDto[] $items
     * @param string[]|null $notificationEmails
     */
    public function __construct(
        public string $sellerFulfillmentOrderId,
        public string $displayableOrderId,
        public string $displayableOrderDate,
        public string $displayableOrderComment,
        public ShippingSpeedCategory $shippingSpeedCategory,
        public AddressDto $destinationAddress,
        public array $items,
        public FulfillmentAction $fulfillmentAction = FulfillmentAction::Ship,
        public FulfillmentPolicy $fulfillmentPolicy = FulfillmentPolicy::FillOrKill,
        public ?string $marketplaceId = null,
        public ?array $notificationEmails = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = [
            'sellerFulfillmentOrderId' => $this->sellerFulfillmentOrderId,
            'displayableOrderId' => $this->displayableOrderId,
            'displayableOrderDate' => $this->displayableOrderDate,
            'displayableOrderComment' => $this->displayableOrderComment,
            'shippingSpeedCategory' => $this->shippingSpeedCategory->value,
            'destinationAddress' => $this->destinationAddress->toArray(),
            'items' => array_map(fn (ItemDto $i) => $i->toArray(), $this->items),
            'fulfillmentAction' => $this->fulfillmentAction->value,
            'fulfillmentPolicy' => $this->fulfillmentPolicy->value,
        ];
        if ($this->marketplaceId) {
            $data['marketplaceId'] = $this->marketplaceId;
        }
        if (!empty($this->notificationEmails)) {
            $data['notificationEmails'] = $this->notificationEmails;
        }

        return $data;
    }
}
