<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\ShoppingList\ItemPhrase;
use App\Application\ShoppingList\ListTextParser;
use App\Application\ShoppingList\ListTextUnreadable;
use App\Application\ShoppingList\UnreadableReason;
use JsonException;
use RuntimeException;

/**
 * A list parser that replays the `phrases` of the evaluation fixture (`tests/Fixtures/list-parser/`):
 * for the text of an entry it answers what an ideal parser answers, so a test measures the matching
 * against the catalogue and not a model.
 */
final readonly class FixtureListParser implements ListTextParser
{
    /**
     * The fixture CI replays.
     */
    public const string FIXTURE = __DIR__.'/../Fixtures/list-parser/lists.json';

    /**
     * Holds the phrases of each entry.
     *
     * @param  array<string, list<array{name: string, fragment: string}>>  $phrases  By entry text.
     */
    private function __construct(private array $phrases) {}

    /**
     * Reads the phrases of every entry of the fixture.
     *
     * @throws JsonException when the fixture is not JSON.
     * @throws RuntimeException when the fixture is missing or an entry has no text or phrases.
     */
    public static function fromFixture(string $path = self::FIXTURE): self
    {
        $content = file_get_contents($path);

        if ($content === false) {
            throw new RuntimeException("The fixture {$path} cannot be read.");
        }

        $phrases = [];

        foreach ((array) json_decode($content, true, flags: JSON_THROW_ON_ERROR) as $entry) {
            if (
                ! is_array($entry)
                || ! is_string($entry['text'] ?? null)
                || ! is_array($entry['phrases'] ?? null)
            ) {
                throw new RuntimeException("An entry of {$path} has no text or no phrases.");
            }

            $phrases[$entry['text']] = array_values(array_map(self::phrase(...), $entry['phrases']));
        }

        return new self($phrases);
    }

    /**
     * Answers the phrases of the entry whose text this is.
     *
     * @return list<ItemPhrase>
     *
     * @throws ListTextUnreadable when no entry has this text (an invalid answer), or a name is blank.
     */
    public function parse(string $text): array
    {
        if (! isset($this->phrases[$text])) {
            throw ListTextUnreadable::because(UnreadableReason::InvalidAnswer);
        }

        return array_map(
            static fn (array $phrase): ItemPhrase => ItemPhrase::from($phrase['name'], $phrase['fragment']),
            $this->phrases[$text],
        );
    }

    /**
     * Checks the shape of one phrase of the fixture.
     *
     * @return array{name: string, fragment: string}
     *
     * @throws RuntimeException when the phrase has no string name and fragment.
     */
    private static function phrase(mixed $phrase): array
    {
        if (
            ! is_array($phrase)
            || ! is_string($phrase['name'] ?? null)
            || ! is_string($phrase['fragment'] ?? null)
        ) {
            throw new RuntimeException('A phrase of the fixture has no name or no fragment.');
        }

        return ['name' => $phrase['name'], 'fragment' => $phrase['fragment']];
    }
}
