<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

use App\Domain\Shared\InvalidIdentifier;
use App\Domain\Shared\InvalidName;

/**
 * Every product a user can add to a shopping list (port; implemented in Infrastructure).
 */
interface ProductCatalog
{
    /**
     * Finds one product by its identity.
     *
     * @throws ProductNotFound when the catalogue has no product with that id.
     * @throws InvalidIdentifier when an id is zero or negative.
     * @throws InvalidName when a name is blank, too long or not valid UTF-8.
     */
    public function get(ProductId $id): Product;

    /**
     * Finds the products whose name contains the term, ignoring case, ordered by name.
     *
     * @return list<Product> Empty when nothing matches.
     */
    public function search(string $term): array;
}
