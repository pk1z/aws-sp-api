<?php declare(strict_types=1);

namespace App\Enum;

/**
 * SP-API FBA Outbound fulfillmentAction
 */
enum FulfillmentAction: string
{
    case Ship = 'Ship';
    case Hold = 'Hold';
}

