<?php

declare(strict_types=1);

namespace App\Domain\Store;

/**
 * Where the assortment of each store is kept (port; implemented in Infrastructure).
 */
interface AssortmentRepository
{
    /**
     * Loads what a store sells and where; a store with nothing recorded gets an empty assortment.
     *
     * @throws ProductInSeveralSectors when a product is placed in more than one sector.
     */
    public function forStore(StoreId $storeId): Assortment;

    /**
     * Replaces what the store sells, and where, with the assortment.
     */
    public function save(Assortment $assortment): void;
}
