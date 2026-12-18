<?php

declare(strict_types=1);

namespace App\Console\ListParserEvaluation;

use App\Application\ShoppingList\ListTextUnreadable;
use App\Application\ShoppingList\PhraseSuggestions;
use App\Application\ShoppingList\SuggestListItems;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductCatalog;
use App\Domain\Shared\InvalidIdentifier;
use App\Domain\Shared\UserId;
use App\Domain\ShoppingList\DuplicateListItem;

/**
 * Runs each list of the fixture through {@see SuggestListItems} and compares the candidates ticked
 * in advance, which is what a shopper who only presses "Add" would get, with the products expected.
 */
final readonly class ListParserEvaluator
{
    /**
     * The owner the lists are read for; with {@see NoShoppingLists} the owner's list is always empty.
     */
    private const int OWNER = 1;

    /**
     * Takes the use case built on the parser under evaluation, and the catalogue that names the
     * expected products.
     */
    public function __construct(
        private SuggestListItems $suggest,
        private ProductCatalog $catalog,
    ) {}

    /**
     * Returns the outcome of each list, in the fixture's order. A list the parser cannot read is an
     * outcome with nothing ticked, not an error.
     *
     * @param  list<FixtureList>  $lists  The lists of the fixture.
     * @return list<ListOutcome>
     *
     * @throws FixtureUnreadable when an expected name is not the exact name of a catalogue product.
     * @throws InvalidIdentifier when an id is zero or negative.
     * @throws DuplicateListItem when the shopping lists hold a product twice; those of the
     *                           evaluation are always empty.
     */
    public function evaluate(array $lists): array
    {
        $owner = new UserId(self::OWNER);
        $outcomes = [];

        foreach ($lists as $list) {
            $outcomes[] = $this->outcome($owner, $list);
        }

        return $outcomes;
    }

    /**
     * Reads one list and collects what was ticked.
     *
     * @throws FixtureUnreadable when an expected name is not the exact name of a catalogue product.
     * @throws DuplicateListItem when the shopping lists hold a product twice.
     */
    private function outcome(UserId $owner, FixtureList $list): ListOutcome
    {
        $expected = $this->resolve($list->expected);

        try {
            $suggestions = $this->suggest->handle($owner, $list->text);
        } catch (ListTextUnreadable $error) {
            return new ListOutcome($list->text, $expected, [], $error->reason);
        }

        return new ListOutcome($list->text, $expected, $this->ticked($suggestions), null);
    }

    /**
     * Finds the product each name is the exact name of, so the fixture does not depend on ids.
     *
     * @param  list<string>  $names
     * @return array<int, string> The names, by product id.
     *
     * @throws FixtureUnreadable when no product has exactly one of the names.
     */
    private function resolve(array $names): array
    {
        $products = [];

        foreach ($names as $name) {
            $matches = array_filter(
                $this->catalog->search($name),
                static fn (Product $product): bool => $product->name->value === $name,
            );
            $product = reset($matches);

            if ($product === false) {
                throw FixtureUnreadable::unknownProduct($name);
            }

            $products[$product->id->value] = $name;
        }

        return $products;
    }

    /**
     * Collects the candidates ticked in advance, under every phrase.
     *
     * @param  list<PhraseSuggestions>  $suggestions
     * @return array<int, string> Their names, by product id.
     */
    private function ticked(array $suggestions): array
    {
        $ticked = [];

        foreach ($suggestions as $phrase) {
            foreach ($phrase->candidates as $candidate) {
                if (! $candidate->preselected) {
                    continue;
                }

                $ticked[$candidate->product->id->value] = $candidate->product->name->value;
            }
        }

        return $ticked;
    }
}
