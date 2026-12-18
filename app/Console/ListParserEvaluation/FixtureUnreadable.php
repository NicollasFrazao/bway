<?php

declare(strict_types=1);

namespace App\Console\ListParserEvaluation;

use RuntimeException;

/**
 * The error raised when the fixture of `list-parser:evaluate` cannot be used: missing, not JSON,
 * not shaped as a list of entries, or naming a product the catalogue does not have.
 */
final class FixtureUnreadable extends RuntimeException
{
    /**
     * Builds the error for a path that is not a readable file.
     */
    public static function missing(string $path): self
    {
        return new self(sprintf('The fixture %s is missing or cannot be read.', $path));
    }

    /**
     * Builds the error for a file whose content is not what a fixture holds.
     */
    public static function invalid(string $path, string $problem): self
    {
        return new self(sprintf('The fixture %s cannot be read: %s.', $path, $problem));
    }

    /**
     * Builds the error for an expected product no product of the catalogue is named exactly.
     */
    public static function unknownProduct(string $name): self
    {
        return new self(sprintf(
            'The fixture expects "%s", which the catalogue does not have; seed it with ProductCatalogSeeder.',
            $name,
        ));
    }
}
