<?php

declare(strict_types=1);

namespace App\Application\Routing;

use App\Domain\Grid\CoordinateOutsideGrid;
use App\Domain\Grid\EmptyGrid;
use App\Domain\Grid\NegativeCoordinate;
use App\Domain\Grid\RaggedGrid;
use App\Domain\Routing\BrokenRoute;
use App\Domain\Routing\RouteNotFound;
use App\Domain\Shared\InvalidIdentifier;
use App\Domain\Shared\InvalidName;
use App\Domain\Store\GridNotMapped;
use App\Domain\Store\LayoutRefused;
use App\Domain\Store\SectorId;
use App\Domain\Store\SectorNotInStore;
use App\Domain\Store\StoreId;
use App\Domain\Store\StoreNotFound;
use App\Domain\Visit\RouteLengths;

/**
 * Route lengths from the routes FindRouteBetweenSectors finds once and then serves from the route
 * cache, so a visit is ordered on the walkways, not on straight lines.
 */
final readonly class RouteLengthsBetweenSectors implements RouteLengths
{
    /**
     * Takes the use case that finds and keeps the routes.
     */
    public function __construct(private FindRouteBetweenSectors $routes) {}

    /**
     * Returns the steps of the route between the centres of the two sectors.
     *
     * @throws StoreNotFound when no store has that id.
     * @throws SectorNotInStore when either sector is not one of the store's.
     * @throws GridNotMapped when the store's floor plan has not been mapped.
     * @throws RouteNotFound when no walkway joins the two sectors.
     * @throws CoordinateOutsideGrid when a cell is beyond the right or the bottom edge of the grid.
     * @throws NegativeCoordinate when a cell has a negative x or y.
     * @throws EmptyGrid when there is no row, or the first row has no cell.
     * @throws RaggedGrid when a row is longer or shorter than the first.
     * @throws BrokenRoute when there is no cell, or two consecutive cells are not one step apart.
     * @throws InvalidIdentifier when an id is zero or negative.
     * @throws InvalidName when a name is blank, too long or not valid UTF-8.
     * @throws LayoutRefused when the layout breaks a rule of the Store aggregate.
     */
    public function between(StoreId $storeId, SectorId $from, SectorId $to): int
    {
        return $this->routes->handle($storeId, $from, $to)->length();
    }
}
