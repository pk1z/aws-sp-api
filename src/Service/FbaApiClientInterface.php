<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\CreateFulfillmentOrderRequest;
use App\Dto\GetFulfillmentOrderResponse;

interface FbaApiClientInterface
{
    /**
     * Create a fulfillment order via SP-API (FBA Outbound -> createFulfillmentOrder).
     * Implementations should throw \RuntimeException on API errors.
     */
    public function createFulfillmentOrder(CreateFulfillmentOrderRequest $request): void;

    /**
     * Get fulfillment order details (FBA Outbound -> getFulfillmentOrder) and return DTO.
     */
    public function getFulfillmentOrder(string $sellerFulfillmentOrderId): GetFulfillmentOrderResponse;

    /**
     * Returns true if the client is configured to use the SP-API sandbox host.
     */
    public function isSandbox(): bool;

    /**
     * Sandbox-only helper: Advance fulfillment order status through
     * Planning → Processing → Complete to emulate shipment lifecycle.
     * Implementations should be a no-op or throw in non-sandbox environments.
     */
    public function setFulfillmentOrderStatusShipped(string $sellerFulfillmentOrderId): void;
}
