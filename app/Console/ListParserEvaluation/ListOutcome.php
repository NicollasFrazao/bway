<?php

declare(strict_types=1);

namespace App\Console\ListParserEvaluation;

use App\Application\ShoppingList\UnreadableReason;

/**
 * What the parser and the matching made of one list of the fixture: the products expected, the
 * products ticked in advance, and why the list could not be read, if it could not.
 */
final readonly class ListOutcome
{
    /**
     * Describes the outcome.
     *
     * @param  array<int, string>  $expected  The expected products' names, by product id.
     * @param  array<int, string>  $ticked  The names of the candidates ticked in advance, by product id.
     * @param  UnreadableReason|null  $failure  Why the parser could not read the list; null when it did.
     */
    public function __construct(
        public string $text,
        public array $expected,
        public array $ticked,
        public ?UnreadableReason $failure,
    ) {}

    /**
     * Returns the names of the expected products that were not ticked.
     *
     * @return list<string>
     */
    public function missed(): array
    {
        return array_values(array_diff_key($this->expected, $this->ticked));
    }

    /**
     * Returns the names of the products ticked that were not expected.
     *
     * @return list<string>
     */
    public function wronglyTicked(): array
    {
        return array_values(array_diff_key($this->ticked, $this->expected));
    }

    /**
     * Counts the products both expected and ticked.
     */
    public function hits(): int
    {
        return count(array_intersect_key($this->expected, $this->ticked));
    }
}
