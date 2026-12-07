<?php

declare(strict_types=1);

namespace Tests\Support\Domain;

use App\Domain\Store\Assortment;
use App\Domain\Store\AssortmentRepository;
use App\Domain\Store\ProductInSeveralSectors;
use App\Domain\Store\StoreId;

/**
 * An assortment repository that serves a fixed set of assortments from memory.
 */
final class InMemoryAssortmentRepository implements AssortmentRepository
{
    /**
     * The assortments, keyed by store id.
     *
     * @var array<int, Assortment>
     */
    private array $assortments;

    /**
     * Holds the assortments the tests need, at most one per store.
     */
    public function __construct(Assortment ...$assortments)
    {
        $keyed = [];

        foreach ($assortments as $assortment) {
            $keyed[$assortment->storeId->value] = $assortment;
        }

        $this->assortments = $keyed;
    }

    /**
     * Returns the store's assortment, or an empty one.
     *
     * @throws ProductInSeveralSectors when a product is placed in more than one sector.
     */
    public function forStore(StoreId $storeId): Assortment
    {
        return $this->assortments[$storeId->value] ?? new Assortment($storeId);
    }

    /**
     * Replaces the store's assortment.
     */
    public function save(Assortment $assortment): void
    {
        $this->assortments[$assortment->storeId->value] = $assortment;
    }
}
