<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Application\ShoppingList\ListTextParser;
use App\Application\ShoppingList\SuggestListItems;
use App\Application\ShoppingList\UnreadableReason;
use App\Console\ListParserEvaluation\EvaluationFixture;
use App\Console\ListParserEvaluation\EvaluationScore;
use App\Console\ListParserEvaluation\FixtureUnreadable;
use App\Console\ListParserEvaluation\ListOutcome;
use App\Console\ListParserEvaluation\ListParserEvaluator;
use App\Console\ListParserEvaluation\NoShoppingLists;
use App\Domain\Catalog\ProductCatalog;
use App\Domain\Shared\InvalidIdentifier;
use App\Domain\ShoppingList\DuplicateListItem;
use Illuminate\Console\Command;

/**
 * The `php artisan list-parser:evaluate` command, which runs the typed lists of a fixture through
 * the configured list parser and the matching against the catalogue, and prints the precision and
 * recall of the products ticked in advance.
 *
 * A poor score is a result, not a failure: the command fails only when the fixture cannot be used.
 */
final class EvaluateListParserCommand extends Command
{
    /**
     * The fixture read when `--fixture` is not given, relative to the repository root.
     */
    public const string DEFAULT_FIXTURE = 'tests/Fixtures/list-parser/lists.json';

    /**
     * How much of each list's text names it in the report.
     */
    private const int PREVIEW_LENGTH = 48;

    /**
     * How many digits a percentage keeps after the point.
     */
    private const int PERCENT_DECIMALS = 1;

    /**
     * The scale of a percentage.
     */
    private const int PERCENT = 100;

    /**
     * The command name and its option, as typed after `php artisan`.
     */
    protected $signature = 'list-parser:evaluate
        {--fixture='.self::DEFAULT_FIXTURE.' : The fixture to read, absolute or relative to the repository root}';

    /**
     * The line `php artisan list` shows.
     */
    protected $description = 'Measure the configured list parser against a fixture of typed lists: precision, recall and the misses of each list';

    /**
     * Evaluates every list of the fixture and prints the misses of each, then the overall score.
     *
     * @throws InvalidIdentifier when an id is zero or negative.
     * @throws DuplicateListItem when the shopping lists hold a product twice; those of the
     *                           evaluation are always empty.
     */
    public function handle(ListTextParser $parser, ProductCatalog $catalog): int
    {
        $evaluator = new ListParserEvaluator(new SuggestListItems($parser, $catalog, new NoShoppingLists), $catalog);

        try {
            $outcomes = $evaluator->evaluate(EvaluationFixture::read($this->fixturePath()));
        } catch (FixtureUnreadable $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }

        foreach ($outcomes as $index => $outcome) {
            $this->line(sprintf('List %d (%s): %s', $index + 1, $this->preview($outcome->text), $this->misses($outcome)));
        }

        $score = EvaluationScore::of($outcomes);
        $this->newLine();
        $this->info(sprintf('Precision: %s (%d of %d ticked products were expected)', $this->percent($score->precision()), $score->hits, $score->ticked));
        $this->info(sprintf('Recall: %s (%d of %d expected products were ticked)', $this->percent($score->recall()), $score->hits, $score->expected));

        return self::SUCCESS;
    }

    /**
     * Returns the fixture's path, resolving a relative one against the repository root.
     */
    private function fixturePath(): string
    {
        $option = $this->option('fixture');
        $path = is_string($option) && $option !== '' ? $option : self::DEFAULT_FIXTURE;

        return str_starts_with($path, DIRECTORY_SEPARATOR) ? $path : $this->laravel->basePath($path);
    }

    /**
     * Describes what went wrong with one list, or that nothing did.
     */
    private function misses(ListOutcome $outcome): string
    {
        $problems = [];

        if ($outcome->failure instanceof UnreadableReason) {
            $problems[] = 'unreadable ('.$outcome->failure->value.')';
        }

        if ($outcome->missed() !== []) {
            $problems[] = 'missed '.implode(', ', $outcome->missed());
        }

        if ($outcome->wronglyTicked() !== []) {
            $problems[] = 'ticked but not expected '.implode(', ', $outcome->wronglyTicked());
        }

        return $problems === [] ? 'no miss' : implode('; ', $problems);
    }

    /**
     * Shortens a list's text to one line for the report.
     */
    private function preview(string $text): string
    {
        $line = trim((string) preg_replace('/\s*\n\s*/u', ' / ', trim($text)));

        return mb_strlen($line) > self::PREVIEW_LENGTH ? mb_substr($line, 0, self::PREVIEW_LENGTH).'…' : $line;
    }

    /**
     * Formats a share as a percentage; "n/a" when there was nothing to divide by.
     */
    private function percent(?float $share): string
    {
        return $share === null ? 'n/a' : number_format($share * self::PERCENT, self::PERCENT_DECIMALS).'%';
    }
}
