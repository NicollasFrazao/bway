<?php

declare(strict_types=1);

namespace App\Application\Routing;

use App\Domain\Grid\CoordinateOutsideGrid;
use App\Domain\Grid\EmptyGrid;
use App\Domain\Grid\NegativeCoordinate;
use App\Domain\Grid\RaggedGrid;
use App\Domain\Routing\BrokenRoute;
use App\Domain\Routing\RouteCache;
use App\Domain\Routing\RouteNotFound;
use App\Domain\Shared\InvalidIdentifier;
use App\Domain\Shared\InvalidName;
use App\Domain\Store\GridNotMapped;
use App\Domain\Store\LayoutRefused;
use App\Domain\Store\SectorNotInStore;
use App\Domain\Store\StoreId;
use App\Domain\Store\StoreNotFound;
use App\Domain\Store\StoreRepository;
use LogicException;

/**
 * The use case, run by a queued job, that finds the route of every ordered pair of a store's
 * sectors not kept yet, and keeps the pairs that have none.
 *
 * Afterwards every visit of the store reads its routes.
 */
final readonly class GenerateStoreRoutes
{
    /**
     * Takes the stores, the route search and the cache.
     */
    public function __construct(
        private StoreRepository $stores,
        private FindRouteBetweenSectors $find,
        private RouteCache $routes,
    ) {}

    /**
     * Searches every pair still unknown.
     *
     * @throws StoreNotFound when no store has the id.
     * @throws GridNotMapped when the store's plan has not been mapped.
     * @throws CoordinateOutsideGrid when a cell is beyond the right or the bottom edge of the grid.
     * @throws NegativeCoordinate when a cell has a negative x or y.
     * @throws InvalidIdentifier when an id is zero or negative.
     * @throws InvalidName when a name is blank, too long or not valid UTF-8.
     * @throws LayoutRefused when the layout breaks a rule of the Store aggregate.
     * @throws EmptyGrid when there is no row, or the first row has no cell.
     * @throws RaggedGrid when a row is longer or shorter than the first.
     * @throws BrokenRoute when there is no cell, or two consecutive cells are not one step apart.
     */
    public function handle(StoreId $storeId): void
    {
        $sectors = $this->stores->get($storeId)->sectors();

        foreach ($sectors as $from) {
            foreach ($sectors as $to) {
                if (
                    $from->id->value === $to->id->value
                    || $this->routes->isUnreachable($storeId, $from->id, $to->id)
                ) {
                    continue;
                }

                try {
                    $this->find->handle($storeId, $from->id, $to->id);
                } catch (RouteNotFound) {
                    $this->routes->rememberUnreachable($storeId, $from->id, $to->id);
                } catch (SectorNotInStore $impossible) {
                    // Both sectors come from the store itself.
                    throw new LogicException($impossible->getMessage(), 0, $impossible);
                }
            }
        }
    }
}
