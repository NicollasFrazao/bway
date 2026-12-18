<?php

declare(strict_types=1);

namespace App\Console\ListParserEvaluation;

use App\Domain\Shared\UserId;
use App\Domain\ShoppingList\ShoppingList;
use App\Domain\ShoppingList\ShoppingListRepository;

/**
 * Shopping lists that are always empty and keep nothing, so the evaluation of the list parser
 * reads no shopper's list and no product counts as on a list already.
 */
final readonly class NoShoppingLists implements ShoppingListRepository
{
    /**
     * Returns an empty list for any owner.
     */
    public function forOwner(UserId $owner): ShoppingList
    {
        return ShoppingList::empty($owner);
    }

    /**
     * Keeps nothing: the evaluation never adds a product.
     */
    public function save(ShoppingList $list): void
    {
        // Nothing to keep: the lists of the evaluation are read only to be empty.
    }
}
