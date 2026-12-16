<?php

declare(strict_types=1);

namespace App\Application\ShoppingList;

/**
 * Reads a list a shopper typed as free text into the phrases that name a product each (port;
 * implemented in Infrastructure).
 *
 * A phrase is only a name to look up: whatever the parser reads, the products come from the
 * catalogue and the shopper confirms them before anything reaches the list.
 */
interface ListTextParser
{
    /**
     * Splits the text into item phrases, in the order they were typed, quantities dropped.
     *
     * @return list<ItemPhrase> Empty when the text names nothing.
     *
     * @throws ListTextUnreadable when the text cannot be read, with the reason.
     */
    public function parse(string $text): array;
}
