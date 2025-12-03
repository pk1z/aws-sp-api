<?php declare(strict_types=1);

namespace App\Enum;

/**
 * SP-API FBA Outbound shippingSpeedCategory
 */
enum ShippingSpeedCategory: string
{
    case Standard = 'Standard';
    case Expedited = 'Expedited';
    case Priority = 'Priority';
    case ScheduledDelivery = 'ScheduledDelivery';
}

