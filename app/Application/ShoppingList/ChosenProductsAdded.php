<?php

declare(strict_types=1);

namespace App\Application\ShoppingList;

/**
 * What happened to the products a shopper confirmed from a typed list, counted.
 */
final readonly class ChosenProductsAdded
{
    /**
     * Describes the outcome.
     *
     * @param  int  $added  The products put on the list.
     * @param  int  $alreadyOnList  The products left out because they were on the list already.
     * @param  int  $unknown  The ids left out because the catalogue has no such product.
     */
    public function __construct(
        public int $added,
        public int $alreadyOnList,
        public int $unknown,
    ) {}
}
