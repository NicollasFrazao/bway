<?php

declare(strict_types=1);

namespace App\Infrastructure\ListParsing;

use App\Application\ShoppingList\ListTextParser;
use App\Application\ShoppingList\ListTextUnreadable;
use App\Application\ShoppingList\UnreadableReason;

/**
 * The list parser bound when reading a typed list is off (`LIST_PARSER=none`, the default): it reads
 * nothing.
 */
final readonly class NoListParser implements ListTextParser
{
    /**
     * Refuses every text, since no parser is configured.
     *
     * @return list<never>
     *
     * @throws ListTextUnreadable always, as not configured.
     */
    public function parse(string $text): array
    {
        throw ListTextUnreadable::because(UnreadableReason::NotConfigured);
    }
}
