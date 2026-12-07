<?php

declare(strict_types=1);

namespace App\Application\Store;

use App\Application\Routing\TrackRouteGeneration;
use App\Application\Visit\GridSize;
use App\Domain\Grid\EmptyGrid;
use App\Domain\Grid\RaggedGrid;
use App\Domain\Shared\InvalidIdentifier;
use App\Domain\Shared\InvalidName;
use App\Domain\Store\GridNotMapped;
use App\Domain\Store\LayoutRefused;
use App\Domain\Store\StoreGridRepository;
use App\Domain\Store\StoreId;
use App\Domain\Store\StoreNotFound;
use App\Domain\Store\StoreRepository;

/**
 * A store with its layout, its grid's size and the progress of its routes (use case).
 */
final readonly class ShowStoreLayout
{
    /**
     * Takes the stores, their grids and the tracking of their routes.
     */
    public function __construct(
        private StoreRepository $stores,
        private StoreGridRepository $grids,
        private TrackRouteGeneration $routes,
    ) {}

    /**
     * Returns the store's management view.
     *
     * @throws StoreNotFound when no store has the id.
     * @throws InvalidIdentifier when an id is zero or negative.
     * @throws InvalidName when a name is blank, too long or not valid UTF-8.
     * @throws LayoutRefused when the layout breaks a rule of the Store aggregate.
     * @throws EmptyGrid when there is no row, or the first row has no cell.
     * @throws RaggedGrid when a row is longer or shorter than the first.
     */
    public function handle(StoreId $storeId): StoreLayout
    {
        $store = $this->stores->get($storeId);

        try {
            $grid = $this->grids->forStore($storeId);
            $size = new GridSize($grid->width, $grid->height);
        } catch (GridNotMapped) {
            $size = null;
        }

        return new StoreLayout($store, $size, $this->routes->progress($storeId));
    }
}
