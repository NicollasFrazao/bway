<?php

declare(strict_types=1);

namespace App\Application\ShoppingList;

/**
 * The products offered for one phrase of a typed list; none when the catalogue has nothing that
 * matches it, or when everything it matches is offered under another phrase it matches better.
 */
final readonly class PhraseSuggestions
{
    /**
     * Whether the catalogue found products for the phrase that are all offered under other phrases,
     * so the phrase has no candidates although something matched it.
     */
    public bool $offeredElsewhere;

    /**
     * Describes the suggestions of one phrase.
     *
     * @param  list<ProductCandidate>  $candidates  Best match first; empty when nothing was found,
     *                                              or when it all is offered under other phrases.
     * @param  int  $found  How many products the catalogue found for the phrase, offered here or not.
     */
    public function __construct(
        public ItemPhrase $phrase,
        public array $candidates,
        int $found,
    ) {
        $this->offeredElsewhere = $found > 0 && $candidates === [];
    }
}
