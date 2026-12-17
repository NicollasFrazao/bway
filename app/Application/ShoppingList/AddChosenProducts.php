<?php

declare(strict_types=1);

namespace App\Application\ShoppingList;

use App\Domain\Catalog\ProductId;
use App\Domain\Catalog\ProductNotFound;
use App\Domain\Shared\InvalidIdentifier;
use App\Domain\Shared\InvalidName;
use App\Domain\Shared\UserId;
use App\Domain\ShoppingList\DuplicateListItem;

/**
 * The use case that puts on a user's own list the products they confirmed from a typed list, one
 * by one, through {@see AddProductToList}.
 */
final readonly class AddChosenProducts
{
    /**
     * Takes the use case that adds one product.
     */
    public function __construct(private AddProductToList $add) {}

    /**
     * Adds each chosen product once, skipping those on the list already and those the catalogue
     * does not have, and counts each case.
     *
     * @throws InvalidIdentifier when an id is zero or negative.
     * @throws InvalidName when a name is blank, too long or not valid UTF-8.
     */
    public function handle(UserId $owner, ProductId ...$productIds): ChosenProductsAdded
    {
        $added = 0;
        $alreadyOnList = 0;
        $unknown = 0;
        $unique = [];

        foreach ($productIds as $productId) {
            $unique[$productId->value] = $productId;
        }

        foreach ($unique as $productId) {
            try {
                $this->add->handle($owner, $productId);
                $added++;
            } catch (DuplicateListItem) {
                $alreadyOnList++;
            } catch (ProductNotFound) {
                $unknown++;
            }
        }

        return new ChosenProductsAdded($added, $alreadyOnList, $unknown);
    }
}
