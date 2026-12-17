<?php

declare(strict_types=1);

namespace Tests\Support\Domain;

use App\Application\ShoppingList\ItemPhrase;
use App\Application\ShoppingList\ListTextParser;
use App\Application\ShoppingList\ListTextUnreadable;
use App\Application\ShoppingList\UnreadableReason;

/**
 * A list parser that answers what the test scripted: the same phrases for any text, or a failure
 * with its reason. It keeps the texts it was given, to show what reached the parser.
 */
final class ScriptedListParser implements ListTextParser
{
    /**
     * The texts parsed, in order.
     *
     * @var list<string>
     */
    public private(set) array $texts = [];

    /**
     * Holds the script.
     *
     * @param  list<string>  $names  The phrase names to answer, each its own fragment.
     * @param  UnreadableReason|null  $failure  The reason to fail with instead; null to answer.
     */
    private function __construct(
        private readonly array $names,
        private readonly ?UnreadableReason $failure,
    ) {}

    /**
     * Builds a parser that reads every text into these names.
     */
    public static function reading(string ...$names): self
    {
        return new self(array_values($names), null);
    }

    /**
     * Builds a parser that fails on every text for that reason.
     */
    public static function failing(UnreadableReason $reason): self
    {
        return new self([], $reason);
    }

    /**
     * Answers the scripted phrases, or fails as scripted.
     *
     * @return list<ItemPhrase>
     *
     * @throws ListTextUnreadable when the script says so, or a name is blank.
     */
    public function parse(string $text): array
    {
        $this->texts[] = $text;

        if ($this->failure instanceof UnreadableReason) {
            throw ListTextUnreadable::because($this->failure);
        }

        return array_map(static fn (string $name): ItemPhrase => ItemPhrase::from($name, $name), $this->names);
    }
}
