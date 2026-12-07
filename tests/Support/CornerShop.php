<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Domain\Grid\GridArea;
use App\Domain\Grid\GridCoordinate;
use App\Domain\Grid\InvalidGridArea;
use App\Domain\Shared\InvalidIdentifier;
use App\Domain\Shared\InvalidName;
use App\Domain\Shared\Name;
use App\Domain\Store\LayoutRefused;
use App\Domain\Store\Partition;
use App\Domain\Store\PartitionId;
use App\Domain\Store\Sector;
use App\Domain\Store\SectorId;
use App\Domain\Store\SectorKind;
use App\Domain\Store\Store;
use App\Domain\Store\StoreId;

/**
 * Store 1, small enough to draw: an entrance (sector 1) and a bakery (sector 2) one cell each, on a
 * walkway, and a dairy (sector 3) cut off from it by a partition.
 *
 *     RRR      the floor plan, 3 x 7 pixels (portrait, so the mapper does not turn it)
 *     ROR      entrance (1, 1)
 *     ROR
 *     ROR      bakery (1, 3)
 *     RGR      partition (1, 4)
 *     ROR      dairy (1, 5)
 *     RRR
 */
final class CornerShop
{
    /**
     * Builds the corner shop.
     *
     * @throws InvalidIdentifier when an id is zero or negative.
     * @throws InvalidName when a name is blank, too long or not valid UTF-8.
     * @throws InvalidGridArea when an area starts at a negative cell or has no width or height.
     * @throws LayoutRefused when the layout breaks a rule of the Store aggregate.
     */
    public static function store(): Store
    {
        return new Store(new StoreId(1), Name::from('Corner shop'), [
            self::sector(1, 'Entrance', 1, SectorKind::Entrance),
            self::sector(2, 'Bakery', 3, SectorKind::Sales),
            self::sector(3, 'Dairy', 5, SectorKind::Sales),
        ], [
            new Partition(new PartitionId(1), new GridArea(new GridCoordinate(1, 4), 1, 1)),
        ]);
    }

    /**
     * Returns its floor plan, as a text file TextFloorPlanDecoder reads.
     */
    public static function floorPlan(): string
    {
        return implode("\n", ['RRR', 'ROR', 'ROR', 'ROR', 'RGR', 'ROR', 'RRR']);
    }

    /**
     * Builds a one-cell sector on the middle column.
     *
     * @throws InvalidGridArea when an area starts at a negative cell or has no width or height.
     * @throws InvalidIdentifier when an id is zero or negative.
     * @throws InvalidName when a name is blank, too long or not valid UTF-8.
     */
    private static function sector(int $id, string $name, int $y, SectorKind $kind): Sector
    {
        return new Sector(new SectorId($id), Name::from($name), new GridArea(new GridCoordinate(1, $y), 1, 1), $kind);
    }
}
