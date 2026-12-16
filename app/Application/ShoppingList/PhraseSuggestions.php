<?php

declare(strict_types=1);

namespace App\Application\ShoppingList;

/**
 * The products offered for one phrase of a typed list; none when the catalogue has nothing that
 * matches it.
 */
final readonly class PhraseSuggestions
{
    /**
     * Describes the suggestions of one phrase.
     *
     * @param  list<ProductCandidate>  $candidates  Best match first; empty when nothing was found.
     */
    public function __construct(
        public ItemPhrase $phrase,
        public array $candidates,
    ) {}
}
