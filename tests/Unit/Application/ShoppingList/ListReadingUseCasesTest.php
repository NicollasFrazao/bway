<?php

declare(strict_types=1);

use App\Application\ShoppingList\AddChosenProducts;
use App\Application\ShoppingList\AddProductToList;
use App\Application\ShoppingList\ItemPhrase;
use App\Application\ShoppingList\ListTextUnreadable;
use App\Application\ShoppingList\PhraseSuggestions;
use App\Application\ShoppingList\ProductCandidate;
use App\Application\ShoppingList\ShowShoppingList;
use App\Application\ShoppingList\SuggestListItems;
use App\Application\ShoppingList\UnreadableReason;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductId;
use App\Domain\Catalog\ProductName;
use App\Domain\Shared\InvalidIdentifier;
use App\Domain\Shared\InvalidName;
use App\Domain\Shared\UserId;
use App\Domain\ShoppingList\DuplicateListItem;
use App\Domain\ShoppingList\ListItem;
use Tests\Support\Domain\InMemoryProductCatalog;
use Tests\Support\Domain\InMemoryShoppingListRepository;
use Tests\Support\Domain\ScriptedListParser;

/**
 * Builds a catalogue from names, the first with id 1.
 *
 * @throws InvalidIdentifier when an id is zero or negative.
 * @throws InvalidName when a name is blank, too long or not valid UTF-8.
 */
function groceries(string ...$names): InMemoryProductCatalog
{
    $products = [];

    foreach (array_values($names) as $index => $name) {
        $products[] = new Product(new ProductId($index + 1), ProductName::from($name));
    }

    return new InMemoryProductCatalog(...$products);
}

/**
 * Describes each phrase's candidates as "name" or "name [x]" when ticked or "name (on list)".
 *
 * @param  list<PhraseSuggestions>  $suggestions  The suggestions to describe.
 * @return array<string, list<string>>
 */
function offers(array $suggestions): array
{
    $described = [];

    foreach ($suggestions as $suggestion) {
        $described[$suggestion->phrase->name] = array_map(
            static fn (ProductCandidate $candidate): string => $candidate->product->name->value
                .($candidate->preselected ? ' [x]' : '')
                .($candidate->onList ? ' (on list)' : ''),
            $suggestion->candidates,
        );
    }

    return $described;
}

/**
 * Suggests products for the scripted phrases, for user 4, over a catalogue and a list.
 *
 * @return list<PhraseSuggestions>
 *
 * @throws ListTextUnreadable when the parser cannot read the text.
 * @throws DuplicateListItem when a product is on the list already.
 * @throws InvalidIdentifier when an id is zero or negative.
 */
function suggest(ScriptedListParser $parser, InMemoryProductCatalog $catalog, ?InMemoryShoppingListRepository $lists = null): array
{
    return new SuggestListItems($parser, $catalog, $lists ?? new InMemoryShoppingListRepository)
        ->handle(new UserId(4), 'whatever was typed');
}

it('ticks the exact match, ranked before the names that start with the phrase and the rest', function (): void {
    $catalog = groceries('Brown rice', 'Rice flour', 'Rice', 'Beans');

    $offers = offers(suggest(ScriptedListParser::reading('rice'), $catalog));

    expect($offers)->toBe(['rice' => ['Rice [x]', 'Rice flour', 'Brown rice']]);
});

it('ticks the only match of a phrase, and nothing when several match without an exact one', function (): void {
    $catalog = groceries('Bananas', 'Beans', 'Black beans', 'Green beans');

    $offers = offers(suggest(ScriptedListParser::reading('banana', 'bean'), $catalog));

    expect($offers)->toBe([
        'banana' => ['Bananas [x]'],
        'bean' => ['Beans', 'Black beans', 'Green beans'],
    ]);
});

it('offers nothing for a phrase the catalogue does not have', function (): void {
    $suggestions = suggest(ScriptedListParser::reading('caviar', 'rice'), groceries('Rice'));

    expect(offers($suggestions))->toBe(['caviar' => [], 'rice' => ['Rice [x]']])
        ->and(($suggestions[0] ?? null)?->phrase->fragment)->toBe('caviar');
});

it('offers each product once in the whole list, and each phrase once, saying where a phrase\'s products went', function (): void {
    $catalog = groceries('Rice', 'Rice flour', 'Rice milk');

    $suggestions = suggest(ScriptedListParser::reading('rice', 'RICE', 'rice m'), $catalog);

    expect(offers($suggestions))->toBe([
        'rice' => ['Rice [x]', 'Rice flour', 'Rice milk'],
        'rice m' => [],
    ])->and(($suggestions[1] ?? null)?->offeredElsewhere)->toBeTrue();
});

it('offers and ticks a product under the phrase that is its exact name, even after a phrase it also matches', function (): void {
    $suggestions = suggest(ScriptedListParser::reading('rice', 'rice flour'), groceries('Rice', 'Rice flour'));

    expect(offers($suggestions))->toBe(['rice' => ['Rice [x]'], 'rice flour' => ['Rice flour [x]']])
        ->and(array_map(static fn (PhraseSuggestions $suggestion): bool => $suggestion->offeredElsewhere, $suggestions))
        ->toBe([false, false]);
});

it('gives a tie to the earlier phrase, and does not tick what is left of several matches', function (): void {
    $suggestions = suggest(ScriptedListParser::reading('ric', 'rice', 'caviar'), groceries('Rice', 'Rice flour'));

    expect(offers($suggestions))->toBe(['ric' => ['Rice flour'], 'rice' => ['Rice [x]'], 'caviar' => []])
        ->and(array_map(static fn (PhraseSuggestions $suggestion): bool => $suggestion->offeredElsewhere, $suggestions))
        ->toBe([false, false, false]);
});

it('says so when every product a phrase matches is offered under an earlier phrase', function (): void {
    $suggestions = suggest(ScriptedListParser::reading('rice', 'ric'), groceries('Rice', 'Rice flour'));

    expect(offers($suggestions))->toBe(['rice' => ['Rice [x]', 'Rice flour'], 'ric' => []])
        ->and(array_map(static fn (PhraseSuggestions $suggestion): bool => $suggestion->offeredElsewhere, $suggestions))
        ->toBe([false, true]);
});

it('marks the products on the list already and does not tick them', function (): void {
    $lists = new InMemoryShoppingListRepository;
    $catalog = groceries('Rice', 'Beans');
    new AddProductToList($lists, $catalog)->handle(new UserId(4), new ProductId(1));

    $offers = offers(suggest(ScriptedListParser::reading('rice', 'beans'), $catalog, $lists));

    expect($offers)->toBe(['rice' => ['Rice (on list)'], 'beans' => ['Beans [x]']]);
});

it('offers at most five products a phrase and reads at most thirty phrases', function (): void {
    $catalog = groceries('Tea 1', 'Tea 2', 'Tea 3', 'Tea 4', 'Tea 5', 'Tea 6');
    $names = array_map(static fn (int $n): string => "item {$n}", range(1, 31));

    $suggestions = suggest(ScriptedListParser::reading('tea', ...$names), $catalog);

    expect($suggestions)->toHaveCount(SuggestListItems::MAX_PHRASES)
        ->and(($suggestions[0] ?? null)?->candidates)->toHaveCount(SuggestListItems::MAX_CANDIDATES);
});

it('stores nothing while suggesting', function (): void {
    $lists = new InMemoryShoppingListRepository;

    suggest(ScriptedListParser::reading('rice'), groceries('Rice'), $lists);

    expect(new ShowShoppingList($lists)->handle(new UserId(4)))->toBe([]);
});

it('lets the parser\'s failure through, with its reason', function (UnreadableReason $reason): void {
    try {
        suggest(ScriptedListParser::failing($reason), groceries('Rice'));
    } catch (ListTextUnreadable $error) {
        expect($error->reason)->toBe($reason)
            ->and($error->getMessage())->toBe("The typed list could not be read: {$reason->value}.");

        return;
    }

    throw new LogicException('The failure did not reach the caller.');
})->with(UnreadableReason::cases());

it('normalises a phrase\'s name and keeps its fragment as typed', function (): void {
    $phrase = ItemPhrase::from("  Brown \t RICE ", ' 2 kg Brown RICE ');

    expect($phrase->name)->toBe('brown rice')
        ->and($phrase->fragment)->toBe('2 kg Brown RICE');
});

it('refuses a blank phrase as an invalid answer', function (string $name): void {
    expect(static fn (): ItemPhrase => ItemPhrase::from($name, $name))
        ->toThrow(ListTextUnreadable::class, 'invalid_answer');
})->with(['blank' => ['  '], 'not UTF-8' => ["\xff"]]);

it('adds the chosen products once and counts those on the list and those unknown', function (): void {
    $lists = new InMemoryShoppingListRepository;
    $catalog = groceries('Rice', 'Beans', 'Bananas');
    $add = new AddProductToList($lists, $catalog);
    $add->handle(new UserId(4), new ProductId(2));

    $outcome = new AddChosenProducts($add)->handle(
        new UserId(4),
        new ProductId(1),
        new ProductId(1),
        new ProductId(2),
        new ProductId(3),
        new ProductId(9),
    );

    expect([$outcome->added, $outcome->alreadyOnList, $outcome->unknown])->toBe([2, 1, 1])
        ->and(array_map(
            static fn (ListItem $item): string => $item->productName->value,
            new ShowShoppingList($lists)->handle(new UserId(4)),
        ))->toBe(['Bananas', 'Beans', 'Rice']);
});

it('adds nothing when nothing was chosen', function (): void {
    $outcome = new AddChosenProducts(new AddProductToList(new InMemoryShoppingListRepository, groceries('Rice')))
        ->handle(new UserId(4));

    expect([$outcome->added, $outcome->alreadyOnList, $outcome->unknown])->toBe([0, 0, 0]);
});
