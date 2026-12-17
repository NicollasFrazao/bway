<?php

declare(strict_types=1);

namespace App\Application\ShoppingList;

/**
 * One product named in a typed list: the name to look up in the catalogue and the fragment of the
 * text it was read from. A quantity, if the shopper typed one, is not kept.
 */
final readonly class ItemPhrase
{
    /**
     * Holds an already normalised phrase; use {@see ItemPhrase::from()} to build one.
     */
    private function __construct(
        public string $name,
        public string $fragment,
    ) {}

    /**
     * Normalises the name (outer spaces removed, inner runs of whitespace made one space, lower
     * case) and keeps the fragment as typed, trimmed.
     *
     * @throws ListTextUnreadable when the name is blank or not valid UTF-8: an invalid answer.
     */
    public static function from(string $name, string $fragment): self
    {
        $normalised = preg_replace('/\s+/u', ' ', $name);

        if (
            $normalised === null
            || trim($normalised) === ''
        ) {
            throw ListTextUnreadable::because(UnreadableReason::InvalidAnswer);
        }

        return new self(mb_strtolower(trim($normalised)), trim($fragment));
    }
}
