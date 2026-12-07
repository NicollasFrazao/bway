<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\FloorPlan\StoreGridWriter;
use App\Application\Routing\FindRouteBetweenSectors;
use App\Application\Routing\TrackRouteGeneration;
use App\Application\Store\AreaInput;
use App\Application\Store\CreateStore;
use App\Application\Store\EditPartitions;
use App\Application\Store\EditSectors;
use App\Application\Store\LayoutWriter;
use App\Domain\FloorPlan\FloorPlanMapper;
use App\Domain\FloorPlan\InvalidColor;
use App\Domain\FloorPlan\LegendColorClassifier;
use App\Domain\FloorPlan\UnreadableFloorPlan;
use App\Domain\FloorPlan\WallFrameNotFound;
use App\Domain\Grid\EmptyGrid;
use App\Domain\Grid\InvalidGridArea;
use App\Domain\Grid\RaggedGrid;
use App\Domain\Routing\AStarPathfinder;
use App\Domain\Routing\ManhattanDistance;
use App\Domain\Shared\InvalidName;
use App\Domain\Store\LayoutRefused;
use App\Domain\Store\StoreId;
use Tests\Support\Domain\ImmediateTransaction;
use Tests\Support\Domain\InMemoryRouteCache;
use Tests\Support\Domain\InMemoryStoreGridRepository;
use Tests\Support\Domain\InMemoryStoreRepository;
use Tests\Support\Domain\RecordingRouteGenerationQueue;

/**
 * The in-memory adapters of store management and the use cases over them, with a U-shaped shop drawn
 * as text: walkways round the edges, floor in the middle (cells 2..4 of rows 2..4).
 */
final readonly class StoreKit
{
    /**
     * The store repository the use cases of the kit share.
     */
    public InMemoryStoreRepository $stores;

    /**
     * The grids of the kit's stores.
     */
    public InMemoryStoreGridRepository $grids;

    /**
     * The routes of the kit's stores, and their pairs without one.
     */
    public InMemoryRouteCache $routes;

    /**
     * The queue that records the route generations the kit asks for.
     */
    public RecordingRouteGenerationQueue $queue;

    /**
     * Starts with no store.
     */
    public function __construct()
    {
        $this->stores = new InMemoryStoreRepository;
        $this->grids = new InMemoryStoreGridRepository;
        $this->routes = new InMemoryRouteCache;
        $this->queue = new RecordingRouteGenerationQueue;
    }

    /**
     * Returns the U shop's floor plan, as text for TextFloorPlanDecoder.
     */
    public static function plan(): string
    {
        return implode("\n", ['RRRRRRR', 'ROOOOOR', 'RO...OR', 'RO...OR', 'RO...OR', 'ROOOOOR', 'RRRRRRR']);
    }

    /**
     * Creates the U shop with the entrance given.
     *
     * @throws UnreadableFloorPlan when the file is not an image that can be decoded.
     * @throws WallFrameNotFound when no pixel of the plan is a wall.
     * @throws InvalidGridArea when an area starts at a negative cell or has no width or height.
     * @throws InvalidName when a name is blank, too long or not valid UTF-8.
     * @throws LayoutRefused when the layout breaks a rule of the Store aggregate.
     * @throws EmptyGrid when there is no row, or the first row has no cell.
     * @throws RaggedGrid when a row is longer or shorter than the first.
     * @throws InvalidColor when a channel is outside 0 to 255.
     */
    public function create(string $name = 'U shop', ?AreaInput $entrance = null): StoreId
    {
        return new CreateStore(
            $this->stores,
            new FloorPlanMapper(new LegendColorClassifier, new TextFloorPlanDecoder),
            new StoreGridWriter($this->grids, $this->routes, new ImmediateTransaction),
            new ImmediateTransaction,
        )->handle($name, $entrance ?? new AreaInput(1, 1, 1, 1), self::plan());
    }

    /**
     * Builds the sectors use case.
     */
    public function sectors(): EditSectors
    {
        return new EditSectors($this->stores, $this->writer());
    }

    /**
     * Builds the partitions use case.
     */
    public function partitions(): EditPartitions
    {
        return new EditPartitions($this->stores, $this->writer());
    }

    /**
     * Builds the writer of layouts.
     */
    private function writer(): LayoutWriter
    {
        return new LayoutWriter($this->stores, $this->grids, $this->routes, new ImmediateTransaction);
    }

    /**
     * Builds the route search, with A*.
     */
    public function find(): FindRouteBetweenSectors
    {
        return new FindRouteBetweenSectors($this->stores, $this->grids, $this->routes, new AStarPathfinder(new ManhattanDistance));
    }

    /**
     * Builds the tracking of route generation, pushing to the recording queue.
     */
    public function tracking(): TrackRouteGeneration
    {
        return new TrackRouteGeneration($this->stores, $this->routes, $this->queue);
    }
}
