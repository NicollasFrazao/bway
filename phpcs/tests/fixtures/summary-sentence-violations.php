<?php

declare(strict_types=1);

final class SummarySentenceViolations
{
    /** Returns the total */
    public function oneLine(): int
    {
        return 0;
    }

    /**
     * Returns the total of the list, a summary wrapped over two lines that does not end with a
     * full stop
     *
     * @return int
     */
    public function wrapped(): int
    {
        return 0;
    }

    /**
     * Returns the prices of the list:
     */
    public function colon(): void {}
}
