<?php

declare(strict_types=1);

use App\Data\JsonOrder;
use App\Dto\BuyerDto;
use App\Service\AmazonFbaShippingService;
use App\Service\Mock\MockFbaApiClient;
use RuntimeException;

require __DIR__ . '/../bootstrap.php';

$mockDir = __DIR__ . '/../mock';

$order = new JsonOrder(16400, $mockDir);
$buyerData = json_decode(file_get_contents($mockDir . '/buyer.29664.json'), true);
$buyer = BuyerDto::fromArray($buyerData);

$client = new MockFbaApiClient(false, trackingDelayMs: 60_000);
$service = new AmazonFbaShippingService($client, pollIntervalMs: 50, pollTimeoutMs: 200);

try {
    $service->ship($order, $buyer);
    fwrite(STDERR, "Expected RuntimeException not thrown\n");
    exit(1);
} catch (RuntimeException $e) {
    echo "Timeout test passed: " . $e->getMessage() . "\n";
}
