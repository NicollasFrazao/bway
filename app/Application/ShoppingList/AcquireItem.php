<?php

declare(strict_types=1);

namespace App\Application\ShoppingList;

use App\Domain\Catalog\ProductId;
use App\Domain\Shared\UserId;
use App\Domain\ShoppingList\DuplicateListItem;
use App\Domain\ShoppingList\ListItem;
use App\Domain\ShoppingList\ProductNotInList;
use App\Domain\ShoppingList\ShoppingListRepository;

/**
 * The use case that marks a product of a user's own list as bought during a visit: it leaves the
 * list, so the next plan no longer stops for it.
 */
final readonly class AcquireItem
{
    /**
     * Takes the shopping lists.
     */
    public function __construct(private ShoppingListRepository $lists) {}

    /**
     * Takes the item off the list and stores the list.
     *
     * @throws ProductNotInList when the product is not on the owner's list.
     * @throws DuplicateListItem when a product is on the list already.
     */
    public function handle(UserId $owner, ProductId $productId): ListItem
    {
        $list = $this->lists->forOwner($owner);
        $item = $list->acquire($productId);
        $this->lists->save($list);

        return $item;
    }
}
