<?php

declare(strict_types=1);

namespace App\Infrastructure\Queue;

use App\Application\Routing\GenerateStoreRoutes;
use App\Domain\Grid\CoordinateOutsideGrid;
use App\Domain\Grid\EmptyGrid;
use App\Domain\Grid\NegativeCoordinate;
use App\Domain\Grid\RaggedGrid;
use App\Domain\Routing\BrokenRoute;
use App\Domain\Shared\InvalidIdentifier;
use App\Domain\Shared\InvalidName;
use App\Domain\Store\GridNotMapped;
use App\Domain\Store\LayoutRefused;
use App\Domain\Store\StoreId;
use App\Domain\Store\StoreNotFound;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

/**
 * The queued job that finds every route of a store not kept yet; one job per store at a time.
 *
 * The worker of docker-compose.yml allows it ten minutes (`--timeout=600`): a large store has many
 * pairs.
 */
final class GenerateStoreRoutesJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use Queueable;

    /**
     * Holds the store's id.
     */
    public function __construct(public readonly int $storeId) {}

    /**
     * Returns the key that keeps two jobs of the same store from being queued together.
     */
    public function uniqueId(): string
    {
        return (string) $this->storeId;
    }

    /**
     * Runs the use case; a store deleted meanwhile has nothing to find.
     *
     * @throws InvalidIdentifier when an id is zero or negative.
     * @throws GridNotMapped when the store's floor plan has not been mapped.
     * @throws CoordinateOutsideGrid when a cell is beyond the right or the bottom edge of the grid.
     * @throws NegativeCoordinate when a cell has a negative x or y.
     * @throws EmptyGrid when there is no row, or the first row has no cell.
     * @throws RaggedGrid when a row is longer or shorter than the first.
     * @throws BrokenRoute when there is no cell, or two consecutive cells are not one step apart.
     * @throws InvalidName when a name is blank, too long or not valid UTF-8.
     * @throws LayoutRefused when the layout breaks a rule of the Store aggregate.
     */
    public function handle(GenerateStoreRoutes $generate): void
    {
        try {
            $generate->handle(new StoreId($this->storeId));
        } catch (StoreNotFound) {
            return;
        }
    }
}
