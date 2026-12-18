<?php

declare(strict_types=1);

use App\Application\ShoppingList\ListTextParser;
use App\Application\ShoppingList\UnreadableReason;
use App\Infrastructure\Persistence\Eloquent\ProductRecord;
use Database\Seeders\ProductCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Domain\ScriptedListParser;
use Tests\Support\FixtureListParser;
use Tests\Support\ScratchRepository;

use function Pest\Laravel\instance;
use function Pest\Laravel\seed;

/*
 * php artisan list-parser:evaluate: the score of the configured parser on a fixture of typed lists.
 * A poor score is printed, not failed; only a fixture that cannot be used fails the command.
 */
uses(RefreshDatabase::class);

/**
 * Writes a fixture in a scratch folder and returns its absolute path.
 */
function scratchFixture(string $contents): string
{
    $repository = ScratchRepository::withIndex("# Index\n");
    $repository->write('lists.json', $contents);

    return $repository->root.'/lists.json';
}

/**
 * Puts a small catalogue in the database.
 */
function smallCatalogue(): void
{
    ProductRecord::query()->forceCreate(['id' => 1, 'name' => 'Rice']);
    ProductRecord::query()->forceCreate(['id' => 2, 'name' => 'Rice flour']);
    ProductRecord::query()->forceCreate(['id' => 3, 'name' => 'Beans']);
}

it('scores the replayed fixture on the seeded catalogue at full precision and recall', function (): void {
    seed(ProductCatalogSeeder::class);
    instance(ListTextParser::class, FixtureListParser::fromFixture());

    command('list-parser:evaluate')
        ->expectsOutputToContain('List 1 (arroz / feijão / óleo / sal / açúcar): no miss')
        ->expectsOutputToContain('List 8 (quinoa, tofu, leite de amêndoas): no miss')
        ->expectsOutputToContain('Precision: 100.0% (109 of 109 ticked products were expected)')
        ->expectsOutputToContain('Recall: 100.0% (109 of 109 expected products were ticked)')
        ->assertSuccessful();
});

it('prints each list\'s misses and the products ticked but not expected', function (): void {
    smallCatalogue();
    instance(ListTextParser::class, ScriptedListParser::reading('rice', 'rice flour'));
    $fixture = scratchFixture((string) json_encode([
        ['text' => 'arroz e feijão', 'expected' => ['Rice', 'Beans']],
        ['text' => 'arroz', 'expected' => ['Rice']],
    ]));

    command("list-parser:evaluate --fixture={$fixture}")
        ->expectsOutputToContain('List 1 (arroz e feijão): missed Beans; ticked but not expected Rice flour')
        ->expectsOutputToContain('List 2 (arroz): ticked but not expected Rice flour')
        ->expectsOutputToContain('Precision: 50.0% (2 of 4 ticked products were expected)')
        ->expectsOutputToContain('Recall: 66.7% (2 of 3 expected products were ticked)')
        ->assertSuccessful();
});

it('counts a list the parser cannot read as nothing ticked, and still succeeds', function (): void {
    smallCatalogue();
    instance(ListTextParser::class, ScriptedListParser::failing(UnreadableReason::Timeout));
    $fixture = scratchFixture((string) json_encode([
        ['text' => "arroz\n".str_repeat('feijão ', 10), 'expected' => ['Rice']],
        ['text' => 'caviar', 'expected' => []],
    ]));

    command("list-parser:evaluate --fixture={$fixture}")
        ->expectsOutputToContain('List 1 (arroz / feijão feijão feijão feijão feijão feijã…): unreadable (timeout); missed Rice')
        ->expectsOutputToContain('List 2 (caviar): unreadable (timeout)')
        ->expectsOutputToContain('Precision: n/a (0 of 0 ticked products were expected)')
        ->expectsOutputToContain('Recall: 0.0% (0 of 1 expected products were ticked)')
        ->assertSuccessful();
});

it('reads a relative fixture path from the repository root', function (): void {
    smallCatalogue();
    instance(ListTextParser::class, ScriptedListParser::reading('beans'));
    $fixture = scratchFixture((string) json_encode([['text' => 'feijão', 'expected' => ['Beans']]]));
    app()->setBasePath(dirname($fixture));

    command('list-parser:evaluate --fixture=lists.json')
        ->expectsOutputToContain('Recall: 100.0% (1 of 1 expected products were ticked)')
        ->assertSuccessful();
});

it('fails when the fixture cannot be used', function (string $contents, string $message): void {
    smallCatalogue();
    instance(ListTextParser::class, ScriptedListParser::reading('rice'));
    $fixture = scratchFixture($contents);

    command("list-parser:evaluate --fixture={$fixture}")->expectsOutputToContain($message)->assertFailed();
})->with([
    'not JSON' => ['{', 'cannot be read: not JSON'],
    'not a list' => ['{"text": "arroz"}', 'the top level is not a list of entries'],
    'an entry without text' => ['[{"text": " ", "expected": []}]', 'entry 1 has no "text"'],
    'an entry that is not an object' => ['["arroz"]', 'entry 1 has no "text"'],
    'expected names that are not strings' => ['[{"text": "arroz", "expected": [1]}]', 'the "expected" of entry 1 is not a list of names'],
    'expected names missing' => ['[{"text": "arroz"}]', 'the "expected" of entry 1 is not a list of names'],
    'a product the catalogue does not have' => ['[{"text": "arroz", "expected": ["rice"]}]', 'The fixture expects "rice", which the catalogue does not have'],
]);

it('fails when the fixture does not exist', function (): void {
    command('list-parser:evaluate --fixture=/nowhere/lists.json')
        ->expectsOutputToContain('The fixture /nowhere/lists.json is missing or cannot be read.')
        ->assertFailed();
});
