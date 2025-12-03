<?php declare(strict_types=1);

namespace App\Enum;

/**
 * SP-API FBA Outbound fulfillmentPolicy
 */
enum FulfillmentPolicy: string
{
    case FillOrKill = 'FillOrKill';
    case FillAll = 'FillAll';
    case FillAllAvailable = 'FillAllAvailable';
}

