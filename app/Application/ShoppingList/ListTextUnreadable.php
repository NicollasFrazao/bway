<?php

declare(strict_types=1);

namespace App\Application\ShoppingList;

use RuntimeException;

/**
 * The error raised when a typed list cannot be read into item phrases; nothing was suggested and
 * nothing was stored.
 *
 * The message names the reason only, never the text, so it can be logged.
 */
final class ListTextUnreadable extends RuntimeException
{
    /**
     * Use {@see ListTextUnreadable::because()}.
     */
    private function __construct(public readonly UnreadableReason $reason)
    {
        parent::__construct(sprintf('The typed list could not be read: %s.', $reason->value));
    }

    /**
     * Builds the error for one reason.
     */
    public static function because(UnreadableReason $reason): self
    {
        return new self($reason);
    }
}
