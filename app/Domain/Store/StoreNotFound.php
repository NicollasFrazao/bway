<?php

declare(strict_types=1);

namespace App\Domain\Store;

use App\Domain\Shared\DomainError;

/**
 * The error of a store identity no store has.
 */
final class StoreNotFound extends DomainError
{
    /**
     * Builds the error for the missing id.
     */
    public static function withId(StoreId $id): self
    {
        return new self(sprintf('No store has id %d.', $id->value));
    }
}
