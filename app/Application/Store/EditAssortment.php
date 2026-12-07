<?php

declare(strict_types=1);

namespace App\Application\Store;

use App\Domain\Catalog\ProductCatalog;
use App\Domain\Catalog\ProductId;
use App\Domain\Catalog\ProductNotFound;
use App\Domain\Shared\InvalidIdentifier;
use App\Domain\Shared\InvalidName;
use App\Domain\Store\Assortment;
use App\Domain\Store\AssortmentRepository;
use App\Domain\Store\LayoutRefused;
use App\Domain\Store\ProductInSeveralSectors;
use App\Domain\Store\SectorId;
use App\Domain\Store\SectorNotInStore;
use App\Domain\Store\SectorProduct;
use App\Domain\Store\StoreId;
use App\Domain\Store\StoreNotFound;
use App\Domain\Store\StoreRepository;

/**
 * The use case that places the products of the catalogue in the sectors of a store; v1 had to be
 * edited in the database.
 */
final readonly class EditAssortment
{
    /**
     * Takes the assortments, the stores and the catalogue.
     */
    public function __construct(
        private AssortmentRepository $assortments,
        private StoreRepository $stores,
        private ProductCatalog $catalog,
    ) {}

    /**
     * Returns the store, every product and the current assortment.
     *
     * @throws StoreNotFound when no store has the id.
     * @throws InvalidIdentifier when an id is zero or negative.
     * @throws InvalidName when a name is blank, too long or not valid UTF-8.
     * @throws LayoutRefused when the layout breaks a rule of the Store aggregate.
     * @throws ProductInSeveralSectors when a product is placed in more than one sector.
     */
    public function show(StoreId $storeId): AssortmentView
    {
        return new AssortmentView(
            $this->stores->get($storeId),
            $this->catalog->search(''),
            $this->assortments->forStore($storeId),
        );
    }

    /**
     * Replaces the assortment: each product in the sector given, or not sold when it has none.
     *
     * @param  array<int, int>  $placements  Sector ids keyed by product id.
     *
     * @throws StoreNotFound when no store has the id.
     * @throws SectorNotInStore when a sector is not the store's.
     * @throws ProductNotFound when a product is not in the catalogue.
     * @throws InvalidIdentifier when an id is zero or negative.
     * @throws InvalidName when a name is blank, too long or not valid UTF-8.
     * @throws LayoutRefused when the layout breaks a rule of the Store aggregate.
     */
    public function save(StoreId $storeId, array $placements): void
    {
        $store = $this->stores->get($storeId);
        $sectorProducts = [];

        foreach ($placements as $productId => $sectorId) {
            $sector = $store->sector(new SectorId($sectorId));
            $product = $this->catalog->get(new ProductId($productId));
            $sectorProducts[] = new SectorProduct($sector->id, $product->id);
        }

        $this->assortments->save(Assortment::ofPlacements($storeId, ...$sectorProducts));
    }
}
