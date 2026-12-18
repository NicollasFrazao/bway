<?php

declare(strict_types=1);

namespace App\Console\ListParserEvaluation;

/**
 * Precision and recall over every list of the fixture, counted product by product: a product
 * ticked and expected is a hit, wherever it is in the fixture.
 */
final readonly class EvaluationScore
{
    /**
     * Counts the products of the outcomes.
     *
     * @param  int  $hits  Products both expected and ticked.
     * @param  int  $ticked  Products ticked in advance.
     * @param  int  $expected  Products expected.
     */
    private function __construct(
        public int $hits,
        public int $ticked,
        public int $expected,
    ) {}

    /**
     * Adds up the outcomes of every list.
     *
     * @param  list<ListOutcome>  $outcomes  The outcome of each list of the fixture.
     */
    public static function of(array $outcomes): self
    {
        $hits = 0;
        $ticked = 0;
        $expected = 0;

        foreach ($outcomes as $outcome) {
            $hits += $outcome->hits();
            $ticked += count($outcome->ticked);
            $expected += count($outcome->expected);
        }

        return new self($hits, $ticked, $expected);
    }

    /**
     * Returns the share of the ticked products that were expected, from 0 to 1; null when nothing
     * was ticked.
     */
    public function precision(): ?float
    {
        return $this->ticked === 0 ? null : $this->hits / $this->ticked;
    }

    /**
     * Returns the share of the expected products that were ticked, from 0 to 1; null when nothing
     * was expected.
     */
    public function recall(): ?float
    {
        return $this->expected === 0 ? null : $this->hits / $this->expected;
    }
}
