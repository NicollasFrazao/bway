<?php

declare(strict_types=1);

namespace App\Application\FloorPlan;

use App\Domain\FloorPlan\FloorPlanMapper;
use App\Domain\FloorPlan\InvalidColor;
use App\Domain\FloorPlan\UnreadableFloorPlan;
use App\Domain\FloorPlan\WallFrameNotFound;
use App\Domain\Grid\EmptyGrid;
use App\Domain\Grid\Grid;
use App\Domain\Grid\InvalidGridArea;
use App\Domain\Grid\RaggedGrid;
use App\Domain\Shared\InvalidIdentifier;
use App\Domain\Shared\InvalidName;
use App\Domain\Store\LayoutRefused;
use App\Domain\Store\StoreId;
use App\Domain\Store\StoreNotFound;
use App\Domain\Store\StoreRepository;

/**
 * The use case that maps a store's floor plan to its grid and keeps it, in place of any earlier
 * mapping.
 *
 * The routes found on the earlier grid are forgotten, since walkways may have moved.
 */
final readonly class MapFloorPlan
{
    /**
     * Takes the store to map, the mapper, and the writer that keeps the new grid and forgets the old
     * routes together.
     */
    public function __construct(
        private StoreRepository $stores,
        private FloorPlanMapper $mapper,
        private StoreGridWriter $grids,
    ) {}

    /**
     * Maps the plan, checks the store's layout fits it, and keeps the grid under the store's id.
     *
     * @param  string  $floorPlan  The image file, as read from storage or an upload.
     *
     * @throws StoreNotFound when no store has that id.
     * @throws UnreadableFloorPlan when the file is not an image that can be decoded.
     * @throws WallFrameNotFound when the plan has no wall to frame the store.
     * @throws LayoutRefused when a sector or partition of the store reaches beyond the grid.
     * @throws EmptyGrid when there is no row, or the first row has no cell.
     * @throws RaggedGrid when a row is longer or shorter than the first.
     * @throws InvalidGridArea when an area starts at a negative cell or has no width or height.
     * @throws InvalidIdentifier when an id is zero or negative.
     * @throws InvalidName when a name is blank, too long or not valid UTF-8.
     * @throws InvalidColor when a channel is outside 0 to 255.
     */
    public function handle(StoreId $storeId, string $floorPlan): Grid
    {
        $store = $this->stores->get($storeId);
        $grid = $this->mapper->mapFile($floorPlan);
        $store->ensureFitsInside($grid);

        $this->grids->replace($storeId, $grid);

        return $grid;
    }
}
