<?php

declare(strict_types=1);

namespace App\Application\ShoppingList;

/**
 * Why a typed list could not be read; logged, never shown to the shopper.
 */
enum UnreadableReason: string
{
    case Timeout = 'timeout';
    case Throttled = 'throttled';
    case Refused = 'refused';
    case InvalidAnswer = 'invalid_answer';
    case NotConfigured = 'not_configured';
}
