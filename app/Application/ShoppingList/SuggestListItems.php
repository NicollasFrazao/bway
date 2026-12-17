<?php

declare(strict_types=1);

namespace App\Application\ShoppingList;

use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductCatalog;
use App\Domain\Shared\UserId;
use App\Domain\ShoppingList\DuplicateListItem;
use App\Domain\ShoppingList\ShoppingList;
use App\Domain\ShoppingList\ShoppingListRepository;

/**
 * The use case that reads a typed list and offers, for each phrase, the products of the catalogue
 * it may mean; it stores nothing, so nothing reaches the list until the shopper confirms.
 */
final readonly class SuggestListItems
{
    /**
     * The most phrases of one list that are looked up; the rest are dropped.
     */
    public const int MAX_PHRASES = 30;

    /**
     * The most products offered for one phrase.
     */
    public const int MAX_CANDIDATES = 5;

    private const int EXACT = 0;

    private const int PREFIX = 1;

    private const int CONTAINS = 2;

    /**
     * Takes the parser, the catalogue and the shopping lists.
     */
    public function __construct(
        private ListTextParser $parser,
        private ProductCatalog $catalog,
        private ShoppingListRepository $lists,
    ) {}

    /**
     * Returns the suggestions of each phrase, in the order typed: the exact match first, then the
     * names that start with the phrase, then the rest. Each product is offered once in the whole
     * list, under the phrase it matches best (on a tie, the earlier phrase).
     *
     * @return list<PhraseSuggestions>
     *
     * @throws ListTextUnreadable when the parser cannot read the text.
     * @throws DuplicateListItem when a product is on the list already.
     */
    public function handle(UserId $owner, string $text): array
    {
        $list = $this->lists->forOwner($owner);
        $phrases = $this->phrases($text);
        $found = array_map(
            fn (ItemPhrase $phrase): array => $this->catalog->search($phrase->name),
            $phrases,
        );
        $homes = $this->homes($phrases, $found);
        $suggestions = [];

        foreach ($phrases as $index => $phrase) {
            $matches = $found[$index] ?? [];
            $products = array_slice(
                $this->ranked(
                    array_values(array_filter(
                        $matches,
                        static fn (Product $product): bool => ($homes[$product->id->value] ?? null) === $index,
                    )),
                    $phrase->name,
                ),
                0,
                self::MAX_CANDIDATES,
            );

            $suggestions[] = new PhraseSuggestions(
                $phrase,
                $this->candidates($phrase, $products, count($matches) === 1, $list),
                count($matches),
            );
        }

        return $suggestions;
    }

    /**
     * Picks, for each product found, the phrase it matches best: exactly, then by its start, then
     * anywhere; on a tie, the earlier phrase.
     *
     * @param  list<ItemPhrase>  $phrases
     * @param  list<list<Product>>  $found  The products the catalogue found for each phrase.
     * @return array<int, int> The index of each product's phrase, by product id.
     */
    private function homes(array $phrases, array $found): array
    {
        $homes = [];
        $ranks = [];

        foreach ($phrases as $index => $phrase) {
            foreach ($found[$index] ?? [] as $product) {
                $id = $product->id->value;
                $rank = $this->rank($product, $phrase->name);

                if (
                    isset($ranks[$id])
                    && $rank >= $ranks[$id]
                ) {
                    continue;
                }

                $ranks[$id] = $rank;
                $homes[$id] = $index;
            }
        }

        return $homes;
    }

    /**
     * Reads the phrases, each name once, at most MAX_PHRASES of them.
     *
     * @return list<ItemPhrase>
     *
     * @throws ListTextUnreadable when the parser cannot read the text.
     */
    private function phrases(string $text): array
    {
        $unique = [];

        foreach ($this->parser->parse($text) as $phrase) {
            $unique[$phrase->name] ??= $phrase;
        }

        return array_slice(array_values($unique), 0, self::MAX_PHRASES);
    }

    /**
     * Ranks the products against the name; within a rank, the catalogue's order.
     *
     * @param  list<Product>  $products
     * @return list<Product>
     */
    private function ranked(array $products, string $name): array
    {
        usort(
            $products,
            fn (Product $a, Product $b): int => $this->rank($a, $name) <=> $this->rank($b, $name),
        );

        return $products;
    }

    /**
     * Tells how well a product's name matches the phrase: exactly, by its start, or anywhere.
     */
    private function rank(Product $product, string $name): int
    {
        $productName = mb_strtolower($product->name->value);

        if ($productName === $name) {
            return self::EXACT;
        }

        return str_starts_with($productName, $name) ? self::PREFIX : self::CONTAINS;
    }

    /**
     * Turns the products of one phrase into candidates, ticking the exact match, or the product
     * when it is the only one the catalogue found for the phrase.
     *
     * @param  list<Product>  $products
     * @param  bool  $isOnly  Whether the catalogue found a single product for the phrase.
     * @return list<ProductCandidate>
     */
    private function candidates(ItemPhrase $phrase, array $products, bool $isOnly, ShoppingList $list): array
    {
        $hasExact = $products !== [] && $this->rank($products[0], $phrase->name) === self::EXACT;

        return array_map(
            function (Product $product) use ($phrase, $list, $hasExact, $isOnly): ProductCandidate {
                $onList = $list->contains($product->id);
                $isChosen = $hasExact ? $this->rank($product, $phrase->name) === self::EXACT : $isOnly;

                return new ProductCandidate($product, $isChosen && ! $onList, $onList);
            },
            $products,
        );
    }
}
