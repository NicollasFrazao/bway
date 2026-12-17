<?php

declare(strict_types=1);

namespace App\Application\ShoppingList;

use App\Domain\Catalog\Product;

/**
 * A product of the catalogue offered for one phrase of a typed list, for the shopper to confirm.
 */
final readonly class ProductCandidate
{
    /**
     * Describes the offer.
     *
     * @param  bool  $preselected  Whether the box starts ticked: only for the exact match, or the only
     *                             match, of a phrase, and never for a product already on the list.
     * @param  bool  $onList  Whether the product is on the shopper's list already.
     */
    public function __construct(
        public Product $product,
        public bool $preselected,
        public bool $onList,
    ) {}
}
