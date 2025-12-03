<?php

declare(strict_types=1);

namespace App\Service\Mock;

use App\Dto\CreateFulfillmentOrderRequest;
use App\Dto\GetFulfillmentOrderResponse;
use App\Service\FbaApiClientInterface;
use Override;
use RuntimeException;

/**
 * In-memory mock of SP-API FBA Outbound client used for tests/examples.
 */
class MockFbaApiClient implements FbaApiClientInterface
{
    /** @var array<string, array{created: int, tracking?: string}> */
    private array $orders = [];

    private bool $immediateTracking;
    private int $trackingDelayMs;

    public function __construct(bool $immediateTracking = true, int $trackingDelayMs = 0)
    {
        $this->immediateTracking = $immediateTracking;
        $this->trackingDelayMs = $trackingDelayMs;
    }

    #[Override]
    public function createFulfillmentOrder(CreateFulfillmentOrderRequest $request): void
    {
        $id = (string)$request->sellerFulfillmentOrderId;
        $this->orders[$id] = ['created' => (int)(microtime(true) * 1000)];
        if ($this->immediateTracking && $this->trackingDelayMs === 0) {
            $this->orders[$id]['tracking'] = $this->generateTracking($id);
        }
    }

    #[Override]
    public function getFulfillmentOrder(string $sellerFulfillmentOrderId): GetFulfillmentOrderResponse
    {
        $now = (int)(microtime(true) * 1000);
        $id = (string)$sellerFulfillmentOrderId;
        if (!isset($this->orders[$id])) {
            throw new RuntimeException('Order not found: ' . $id);
        }
        // Simulate delayed tracking if configured
        if (!isset($this->orders[$id]['tracking']) && $this->trackingDelayMs > 0) {
            if ($now - $this->orders[$id]['created'] >= $this->trackingDelayMs) {
                $this->orders[$id]['tracking'] = $this->generateTracking($id);
            }
        }

        $tracking = $this->orders[$id]['tracking'] ?? null;
        $raw = [
            'fulfillmentShipments' => $tracking ? [
                [
                    'packages' => [ [ 'trackingNumber' => $tracking ] ],
                ],
            ] : [],
        ];

        return GetFulfillmentOrderResponse::fromArray($raw);
    }

    public function isSandbox(): bool
    {
        return false;
    }

    public function setFulfillmentOrderStatusShipped(string $sellerFulfillmentOrderId): void
    {
        // No-op for mock; tracking generation is controlled by constructor flags.
        // Optionally, we could simulate immediate tracking here if needed.
    }

    private function generateTracking(string $seed): string
    {
        return 'TST-' . strtoupper(substr(hash('sha256', $seed . '|' . microtime(true)), 0, 12));
    }
}
