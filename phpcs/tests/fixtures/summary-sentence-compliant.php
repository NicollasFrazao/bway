<?php

declare(strict_types=1);

/**
 * A summary on one line ends with a full stop.
 */
final class SummarySentenceCompliant
{
    /**
     * Returns the total of the list, a summary wrapped over two lines that ends with a full stop on
     * the second one.
     *
     * @return int
     */
    public function wrapped(): int
    {
        /** @var list<int> $prices */
        $prices = [1, 2];

        return array_sum($prices);
    }

    /**
     * Plans the visit.
     *
     * The long description after the blank line is not the summary, so it may end without one
     */
    public function withLongDescription(): void {}
}
