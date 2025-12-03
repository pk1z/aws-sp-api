<?php

declare(strict_types=1);

namespace App\Dto;

readonly class GetFulfillmentOrderResponse
{
    /**
     * @param FulfillmentShipmentDto[] $fulfillmentShipments
     */
    public function __construct(public array $fulfillmentShipments)
    {
    }

    /**
     * @param array<string,mixed> $data
     */
    public static function fromArray(array $data): self
    {
        // SP-API wraps real data under 'payload'; tests/mock feed a flat shape.
        $root = isset($data['payload']) && is_array($data['payload']) ? $data['payload'] : $data;
        $shipmentsRaw = $root['fulfillmentShipments'] ?? [];
        $shipments = [];
        if (is_array($shipmentsRaw)) {
            foreach ($shipmentsRaw as $shipment) {
                $packages = [];
                // Accept both our mock shape ('packages') and SP-API shape ('fulfillmentShipmentPackage').
                $pkgs = $shipment['packages'] ?? ($shipment['fulfillmentShipmentPackage'] ?? []);
                if (is_array($pkgs)) {
                    foreach ($pkgs as $pkg) {
                        $packages[] = new PackageDto(isset($pkg['trackingNumber']) ? (string)$pkg['trackingNumber'] : null);
                    }
                }
                $shipments[] = new FulfillmentShipmentDto($packages);
            }
        }

        return new self($shipments);
    }

    public function findFirstTrackingNumber(): ?string
    {
        foreach ($this->fulfillmentShipments as $shipment) {
            foreach ($shipment->packages as $pkg) {
                if (!empty($pkg->trackingNumber)) {
                    return (string)$pkg->trackingNumber;
                }
            }
        }

        return null;
    }
}
