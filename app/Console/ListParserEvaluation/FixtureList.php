<?php

declare(strict_types=1);

namespace App\Console\ListParserEvaluation;

/**
 * One typed list of the evaluation fixture and the catalogue products a shopper means by it.
 */
final readonly class FixtureList
{
    /**
     * Describes the list.
     *
     * @param  list<string>  $expected  The exact catalogue names of the products meant; empty when
     *                                  the list names nothing the catalogue has.
     */
    public function __construct(
        public string $text,
        public array $expected,
    ) {}
}
