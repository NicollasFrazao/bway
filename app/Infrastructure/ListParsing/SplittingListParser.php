<?php

declare(strict_types=1);

namespace App\Infrastructure\ListParsing;

use App\Application\ShoppingList\ItemPhrase;
use App\Application\ShoppingList\ListTextParser;
use App\Application\ShoppingList\ListTextUnreadable;
use App\Application\ShoppingList\UnreadableReason;

/**
 * A deterministic list parser for local development and tests (`LIST_PARSER=fake`): one phrase per
 * line, comma or semicolon, with leading bullets and quantities dropped. It reaches no network.
 */
final readonly class SplittingListParser implements ListTextParser
{
    /**
     * A leading bullet, then a number with an optional unit and "of": "- 2 kg of rice" leaves "rice".
     */
    private const string BULLET_AND_QUANTITY = '/^\s*[-*•·]?\s*(?:\d+(?:\.\d+)?\s*(?:x|kg|g|l|ml)?\b\s*(?:of\s+)?)?/iu';

    /**
     * Splits the text on line breaks, commas and semicolons; a fragment left with no name (only a
     * bullet or a number) is skipped.
     *
     * @return list<ItemPhrase>
     *
     * @throws ListTextUnreadable when the text is not valid UTF-8: an invalid answer.
     */
    public function parse(string $text): array
    {
        $fragments = preg_split('/[\r\n,;]+/u', $text);

        if ($fragments === false) {
            throw ListTextUnreadable::because(UnreadableReason::InvalidAnswer);
        }

        $phrases = [];

        foreach ($fragments as $fragment) {
            $name = preg_replace(self::BULLET_AND_QUANTITY, '', $fragment) ?? '';

            if (trim($name) === '') {
                continue;
            }

            $phrases[] = ItemPhrase::from($name, $fragment);
        }

        return $phrases;
    }
}
