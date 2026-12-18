<?php

declare(strict_types=1);

namespace App\Console\ListParserEvaluation;

use JsonException;

/**
 * Reads the fixture of `list-parser:evaluate`: a JSON list of entries, each with the `text` a
 * shopper typed and the `expected` catalogue names. Any other key of an entry (the `phrases` the
 * replay parser of the tests answers) is left alone.
 */
final class EvaluationFixture
{
    /**
     * Returns the lists of the fixture, in the file's order.
     *
     * @return list<FixtureList>
     *
     * @throws FixtureUnreadable when the file is missing, is not JSON or an entry is malformed.
     */
    public static function read(string $path): array
    {
        $content = is_file($path) && is_readable($path) ? file_get_contents($path) : false;

        if ($content === false) {
            throw FixtureUnreadable::missing($path);
        }

        try {
            $entries = json_decode($content, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            throw FixtureUnreadable::invalid($path, 'not JSON ('.$error->getMessage().')');
        }

        if (
            ! is_array($entries)
            || ! array_is_list($entries)
        ) {
            throw FixtureUnreadable::invalid($path, 'the top level is not a list of entries');
        }

        $lists = [];

        foreach ($entries as $index => $entry) {
            $lists[] = self::entry($path, $index + 1, $entry);
        }

        return $lists;
    }

    /**
     * Reads one entry, numbered from 1 for the error message.
     *
     * @throws FixtureUnreadable when the entry has no text or its expected names are not strings.
     */
    private static function entry(string $path, int $number, mixed $entry): FixtureList
    {
        $text = is_array($entry) ? ($entry['text'] ?? null) : null;
        $expected = is_array($entry) ? ($entry['expected'] ?? null) : null;

        if (
            ! is_string($text)
            || trim($text) === ''
        ) {
            throw FixtureUnreadable::invalid($path, sprintf('entry %d has no "text"', $number));
        }

        $names = is_array($expected) ? array_values(array_filter($expected, is_string(...))) : null;

        if (
            $names === null
            || $names !== $expected
        ) {
            throw FixtureUnreadable::invalid($path, sprintf('the "expected" of entry %d is not a list of names', $number));
        }

        return new FixtureList($text, $names);
    }
}
