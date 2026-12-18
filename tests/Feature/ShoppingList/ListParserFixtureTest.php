<?php

declare(strict_types=1);

use App\Application\ShoppingList\AddChosenProducts;
use App\Application\ShoppingList\ItemPhrase;
use App\Application\ShoppingList\ListTextParser;
use App\Application\ShoppingList\PhraseSuggestions;
use App\Application\ShoppingList\ProductCandidate;
use App\Application\ShoppingList\SuggestListItems;
use App\Console\ListParserEvaluation\EvaluationFixture;
use App\Console\ListParserEvaluation\FixtureList;
use App\Console\ListParserEvaluation\FixtureUnreadable;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductId;
use App\Domain\Shared\UserId;
use App\Domain\ShoppingList\ListItem;
use App\Domain\ShoppingList\ShoppingListRepository;
use App\Infrastructure\Persistence\Eloquent\User;
use Database\Seeders\ProductCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FixtureListParser;

use function Pest\Laravel\instance;
use function Pest\Laravel\seed;

/*
 * The evaluation fixture of the list parser (tests/Fixtures/list-parser/), replayed as an ideal
 * parser would answer it, through the matching against the seeded catalogue and the confirmation:
 * this tests the matching, not a model.
 */
uses(RefreshDatabase::class);

/**
 * Returns the lists of the fixture, as the data set of a test.
 *
 * @return array<string, array{FixtureList}> By text.
 *
 * @throws FixtureUnreadable when the fixture is missing or malformed.
 */
function listParserFixture(): array
{
    $data = [];

    foreach (EvaluationFixture::read(FixtureListParser::FIXTURE) as $list) {
        $data[$list->text] = [$list];
    }

    return $data;
}

beforeEach(function (): void {
    seed(ProductCatalogSeeder::class);
    instance(ListTextParser::class, FixtureListParser::fromFixture());
});

it('holds about thirty lists, each naming products of the seeded catalogue', function (): void {
    $lists = listParserFixture();
    $catalogue = array_merge(...array_values(ProductCatalogSeeder::DEPARTMENTS));

    expect(count($lists))->toBeGreaterThanOrEqual(30);

    foreach ($lists as [$list]) {
        expect(array_diff($list->expected, $catalogue))->toBe([]);
    }
});

it('ticks every expected product, offers nothing for a product outside the catalogue, and adds what was ticked', function (FixtureList $list): void {
    $owner = new UserId(User::factory()->create()->id);
    $expected = $list->expected;
    $expectedPhrases = array_map(mb_strtolower(...), $expected);
    $phraseNames = array_map(static fn (ItemPhrase $phrase): string => $phrase->name, FixtureListParser::fromFixture()->parse($list->text));

    $suggestions = app(SuggestListItems::class)->handle($owner, $list->text);

    expect(array_map(static fn (PhraseSuggestions $phrase): string => $phrase->phrase->name, $suggestions))
        ->toBe(array_values(array_unique($phraseNames)));

    $ticked = [];

    foreach ($suggestions as $phrase) {
        if (! in_array($phrase->phrase->name, $expectedPhrases, true)) {
            expect($phrase->candidates)->toBe([], "\"{$phrase->phrase->name}\" is not in the catalogue");
        }

        foreach (array_filter($phrase->candidates, static fn (ProductCandidate $candidate): bool => $candidate->preselected) as $candidate) {
            $ticked[] = $candidate->product;
        }
    }

    expect(array_map(static fn (Product $product): string => $product->name->value, $ticked))->toEqualCanonicalizing($expected);

    $added = app(AddChosenProducts::class)->handle($owner, ...array_map(static fn (Product $product): ProductId => $product->id, $ticked));

    expect($added->added)->toBe(count($expected))
        ->and(array_map(
            static fn (ListItem $item): string => $item->productName->value,
            app(ShoppingListRepository::class)->forOwner($owner)->items(),
        ))->toEqualCanonicalizing($expected);
})->with(listParserFixture(...));
