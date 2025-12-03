<?php

declare(strict_types=1);

use App\Data\JsonOrder;
use App\Dto\BuyerDto;
use App\Service\AmazonFbaShippingService;
use App\Service\Mock\MockFbaApiClient;
use App\Service\SpApi\Config as SpApiConfig;
use App\Service\SpApi\SpApiFbaClient;

require __DIR__ . '/../bootstrap.php';

$mockDir = __DIR__ . '/../mock';
$order = new JsonOrder(16406, $mockDir);
$buyerData = json_decode(file_get_contents($mockDir . '/buyer.29664.json'), true);
$buyer = BuyerDto::fromArray($buyerData);

if (getenv('AWS_ACCESS_KEY_ID') && getenv('AWS_SECRET_ACCESS_KEY') && getenv('LWA_CLIENT_ID') && getenv('LWA_CLIENT_SECRET')) {
    $cfg = SpApiConfig::fromEnv();
    $client = new SpApiFbaClient($cfg);
    fwrite(STDERR, "Using real SP-API client (" . $cfg->host . ")\n");
} else {
    $client = new MockFbaApiClient(true);
    fwrite(STDERR, "Using mock SP-API client (no credentials in env)\n");
}
$service = new AmazonFbaShippingService($client);

try {
    $tracking = $service->ship($order, $buyer);
    echo "Tracking number: $tracking\n";
} catch (RuntimeException $e) {
    fwrite(STDERR, $e->getMessage());
}
