<?php

declare(strict_types=1);

namespace Tests\Support\Domain;

use App\Domain\Grid\GridArea;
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
use App\Domain\Store\StoreNotFound;
use App\Domain\Store\StoreRepository;

/**
 * A store repository in memory, keyed by id, in the order the stores were given or added.
 */
final class InMemoryStoreRepository implements StoreRepository
{
    /**
     * The stores, keyed by id.
     *
     * @var array<int, Store>
     */
    private array $stores = [];

    /**
     * Holds the stores the tests start with.
     */
    public function __construct(Store ...$stores)
    {
        foreach ($stores as $store) {
            $this->stores[$store->id->value] = $store;
        }
    }

    /**
     * Finds the store with that id.
     *
     * @throws StoreNotFound when none of the stores has it.
     */
    public function get(StoreId $id): Store
    {
        return $this->stores[$id->value] ?? throw StoreNotFound::withId($id);
    }

    /**
     * Lists every store, in the order given.
     *
     * @return list<Store>
     */
    public function all(): array
    {
        return array_values($this->stores);
    }

    /**
     * Adds a store with its entrance under the next ids.
     *
     * @throws InvalidIdentifier when an id is zero or negative.
     * @throws InvalidName when a name is blank, too long or not valid UTF-8.
     * @throws LayoutRefused when the layout breaks a rule of the Store aggregate.
     */
    public function add(Name $name, GridArea $entrance): Store
    {
        $store = new Store(
            new StoreId(count($this->stores) + 1),
            $name,
            [new Sector($this->nextSectorId(), Name::from('Entrance'), $entrance, SectorKind::Entrance)],
            [],
        );

        return $this->stores[$store->id->value] = $store;
    }

    /**
     * Replaces the store kept under its id.
     *
     * @throws StoreNotFound when none has it.
     */
    public function save(Store $store): void
    {
        $this->get($store->id);
        $this->stores[$store->id->value] = $store;
    }

    /**
     * Returns one more than the largest sector id of any store.
     *
     * @throws InvalidIdentifier when an id is zero or negative.
     */
    public function nextSectorId(): SectorId
    {
        $ids = [0];

        foreach ($this->stores as $store) {
            foreach ($store->sectors() as $sector) {
                $ids[] = $sector->id->value;
            }
        }

        return new SectorId(max($ids) + 1);
    }

    /**
     * Returns one more than the largest partition id of any store.
     *
     * @throws InvalidIdentifier when an id is zero or negative.
     */
    public function nextPartitionId(): PartitionId
    {
        $ids = [0];

        foreach ($this->stores as $store) {
            $ids = [...$ids, ...array_map(static fn (Partition $partition): int => $partition->id->value, $store->partitions())];
        }

        return new PartitionId(max($ids) + 1);
    }
}
