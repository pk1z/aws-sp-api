<?php

declare(strict_types=1);

namespace App\Service;

use App\Data\AbstractOrder;
use App\Data\BuyerInterface;
use App\Dto\AddressDto;
use App\Dto\BuyerDto;
use App\Enum\FulfillmentAction;
use App\Enum\FulfillmentPolicy;
use App\Enum\ShippingSpeedCategory;
use App\Dto\CreateFulfillmentOrderRequest;
use App\Dto\GetFulfillmentOrderResponse;
use App\Dto\ItemDto;
use App\Dto\OrderDto;
use App\ShippingServiceInterface;
use RuntimeException;


class AmazonFbaShippingService implements ShippingServiceInterface
{
    private FbaApiClientInterface $client;
    private int $pollIntervalMs;
    private int $pollTimeoutMs;

    public function __construct(FbaApiClientInterface $client, int $pollIntervalMs = 3000, int $pollTimeoutMs = 12000)
    {
        $this->client = $client;
        $this->pollIntervalMs = $pollIntervalMs;
        $this->pollTimeoutMs = $pollTimeoutMs;
    }

    /**
     * Create a fulfillment order and wait for a tracking number.
     *
     * @throws RuntimeException
     */
    public function ship(AbstractOrder $order, BuyerInterface $buyer): string
    {
        $order->load();

        $orderId = (string)$order->getOrderId();
        $orderDto = $order->getDto();

        $destinationAddress = $this->buildAddress($orderDto, $buyer);
        $items = $this->buildItems($orderDto);
        if ($items === []) {
            throw new RuntimeException('Order has no items to fulfill');
        }

        $request = new CreateFulfillmentOrderRequest(
            sellerFulfillmentOrderId: $orderId,
            displayableOrderId: $orderId,
            displayableOrderDate: $this->inferOrderDate($orderDto),
            displayableOrderComment: ($orderDto->comments ?? ('Order ' . $orderId)),
            shippingSpeedCategory: ShippingSpeedCategory::Standard,
            destinationAddress: $destinationAddress,
            items: $items,
            fulfillmentAction: FulfillmentAction::Ship,
            fulfillmentPolicy: FulfillmentPolicy::FillOrKill,
            marketplaceId: $this->resolveMarketplaceId($orderDto),
            notificationEmails: $this->extractBuyerEmails($buyer),
        );

        try {
            $this->client->createFulfillmentOrder($request);
        } catch (RuntimeException $e) {
            $msg = $e->getMessage();
            if (str_contains($msg, 'Order Already Exists') !== false) {
                throw new RuntimeException('Cannot create fulfillment order: order already exists for ' . $orderId);
            }
            throw $e;
        }

        // In SP-API sandbox, advance through Planning -> Processing -> Complete
        // before polling for tracking to emulate real-world carrier updates.
        if ($this->client->isSandbox()) {
            $this->client->setFulfillmentOrderStatusShipped($orderId);
        }

        $deadline = (int)(microtime(true) * 1000) + $this->pollTimeoutMs;
        do {
            $details = $this->client->getFulfillmentOrder($orderId);
            $tracking = $this->extractTrackingNumber($details);
            if ($tracking !== null && $tracking !== '') {
                return $tracking;
            }

            usleep($this->pollIntervalMs * 1000);
        } while ((int)(microtime(true) * 1000) < $deadline);

        throw new RuntimeException('Tracking number not available yet');
    }

    /**
     * @return ItemDto[]
     */
    private function buildItems($order): array
    {
        $items = [];
        foreach ($order->products as $idx => $p) {
            $sku = $p->sku ?? $p->productCode;
            $qty = (int)$p->quantity;
            if (!$sku || $qty <= 0) {
                continue;
            }
            $items[] = new ItemDto(
                sellerSku: (string)$sku,
                sellerFulfillmentOrderItemId: (string)($p->orderProductId ?? ($idx + 1)),
                quantity: $qty,
            );
        }

        return $items;
    }

    private function buildAddress($order, BuyerInterface $buyerDto): AddressDto
    {
        $countryCode = $order->shippingCountry ?? ($buyerDto?->countryCode ?? (string)($buyer['country_code'] ?? 'US'));
        $state = $order->shippingState ?? ($buyerDto?->state ?? (string)($buyer['state'] ?? ''));
        $city = $order->shippingCity ?? ($buyerDto?->city ?? (string)($buyer['city'] ?? ''));
        $postalCode = $order->shippingZip ?? ($buyerDto?->zip ?? (string)($buyer['zip'] ?? ''));
        $name = $order->buyerName ?? ($buyerDto?->name ?? ($buyerDto?->shopUsername ?? (string)($buyer['name'] ?? $buyer['shop_username'] ?? '')));
        $addressLine1 = $order->shippingStreet ?? ($buyerDto?->addressLine1 ?? (string)($buyer['address_line1'] ?? ''));

        $phone = (string)($buyerDto?->phone ?? ($buyer['phone'] ?? ''));

        return new AddressDto(
            name: $name ?: 'Recipient',
            addressLine1: $addressLine1 ?: 'Address line 1',
            city: $city ?: 'City',
            stateOrRegion: $state ?: 'N/A',
            postalCode: $postalCode ?: '00000',
            countryCode: $countryCode ?: 'US',
            phone: $phone ?: '0000000000',
        );
    }

    private function inferOrderDate($order): string
    {
        $date = $order->orderDate ?? null;
        if (is_string($date) && $date !== '') {
            // Accept as-is if looks like a date
            return preg_match('/^\d{4}-\d{2}-\d{2}/', $date) ? ($date . 'T00:00:00Z') : (string)$date;
        }

        return gmdate('c');
    }

    private function extractTrackingNumber(GetFulfillmentOrderResponse $response): ?string
    {
        return $response->findFirstTrackingNumber();
    }

    private function resolveMarketplaceId(OrderDto $order): ?string
    {
        $env = getenv('SPAPI_MARKETPLACE_ID');
        if ($env) {
            return (string)$env;
        }
        $host = (string)(getenv('SPAPI_HOST') ?: '');
        $country = strtoupper((string)($order->shippingCountry ?? 'US'));
        if (str_contains($host, '-na.')) {
            return 'ATVPDKIKX0DER'; // US
        }
        if (str_contains($host, '-eu.')) {
            return 'A1PA6795UKMFR9'; // DE as a safe default
        }
        if (str_contains($host, '-fe.')) {
            return 'A1VC38T7YXB528'; // JP as a safe default
        }

        // Fallback by country if host not conclusive
        return match ($country) {
            'US' => 'ATVPDKIKX0DER',
            default => null,
        };
    }

    /**
     * @return string[]|null
     */
    private function extractBuyerEmails(BuyerInterface $buyer): ?array
    {
        $email = null;
        if ($buyer instanceof BuyerDto) {
            $email = $buyer->email;
        }
        if (!$email) {
            $email = (string)($buyer['email'] ?? '');
        }

        return $email !== '' ? [$email] : null;
    }
}
