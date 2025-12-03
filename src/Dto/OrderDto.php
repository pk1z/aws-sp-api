<?php

declare(strict_types=1);

namespace App\Dto;

readonly class OrderDto
{
    /**
     * @param ProductDto[] $products
     */
    public function __construct(
        public int $orderId,
        public ?string $orderDate,
        public ?string $comments,
        public ?string $shippingCountry,
        public ?string $shippingState,
        public ?string $shippingCity,
        public ?string $shippingStreet,
        public ?string $shippingZip,
        public ?string $buyerName,
        public array $products,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $get = static function(array $arr, array $keys): ?string {
            foreach ($keys as $k) {
                if (array_key_exists($k, $arr) && $arr[$k] !== null && $arr[$k] !== '') {
                    return (string)$arr[$k];
                }
            }
            return null;
        };

        $getInt = static function(array $arr, array $keys): int {
            foreach ($keys as $k) {
                if (array_key_exists($k, $arr) && $arr[$k] !== null && $arr[$k] !== '') {
                    return (int)$arr[$k];
                }
            }
            return 0;
        };

        $products = [];
        $rawProducts = $data['products'] ?? [];
        if (is_array($rawProducts)) {
            foreach ($rawProducts as $p) {
                $products[] = new ProductDto(
                    orderProductId: $get($p, ['order_product_id', 'id', 'orderItemId']),
                    sku: $get($p, ['sku', 'seller_sku', 'product_code']),
                    productCode: $get($p, ['product_code', 'sku']),
                    quantity: $getInt($p, ['quantity', 'qty', 'amount', 'ammount']),
                );
            }
        }

        $shippingStreet = $get($data, [
            'shipping_street', 'shipping_address', 'shipping_address1', 'shipping_address_line1', 'address', 'address_line1', 'address1', 'shipping_adress'
        ]);

        return new self(
            orderId: (int)($data['order_id'] ?? $data['id'] ?? 0),
            orderDate: $get($data, ['order_date', 'date']),
            comments: $get($data, ['comments', 'comment', 'note']),
            shippingCountry: $get($data, ['shipping_country', 'country_code', 'country']),
            shippingState: $get($data, ['shipping_state', 'state', 'stateOrRegion', 'region']),
            shippingCity: $get($data, ['shipping_city', 'city', 'locality']),
            shippingStreet: $shippingStreet,
            shippingZip: $get($data, ['shipping_zip', 'zip', 'postal_code', 'post_code', 'postcode']),
            buyerName: $get($data, ['buyer_name', 'recipient_name', 'name']),
            products: $products,
        );
    }
}
