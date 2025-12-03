<?php

declare(strict_types=1);

use App\Data\JsonOrder;
use App\Dto\BuyerDto;
use App\Service\AmazonFbaShippingService;
use App\Service\Mock\MockFbaApiClient;

require __DIR__ . '/../bootstrap.php';

$mockDir = __DIR__ . '/../mock';

$order = new JsonOrder(16400, $mockDir);
$buyerData = json_decode(file_get_contents($mockDir . '/buyer.29664.json'), true);
$buyer = BuyerDto::fromArray($buyerData);

$client = new MockFbaApiClient(true);
$service = new AmazonFbaShippingService($client, pollIntervalMs: 50, pollTimeoutMs: 2000);

$tracking = $service->ship($order, $buyer);

if (!is_string($tracking) || $tracking === '') {
    fwrite(STDERR, "Expected non-empty tracking string\n");
    exit(1);
}

echo "Success: tracking=$tracking\n";
