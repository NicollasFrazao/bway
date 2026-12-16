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
     * names that start with the phrase, then the rest; each product offered once in the whole list.
     *
     * @return list<PhraseSuggestions>
     *
     * @throws ListTextUnreadable when the parser cannot read the text.
     * @throws DuplicateListItem when a product is on the list already.
     */
    public function handle(UserId $owner, string $text): array
    {
        $list = $this->lists->forOwner($owner);
        $offered = [];
        $suggestions = [];

        foreach ($this->phrases($text) as $phrase) {
            $products = array_slice(
                array_values(array_filter(
                    $this->ranked($phrase->name),
                    static fn (Product $product): bool => ! isset($offered[$product->id->value]),
                )),
                0,
                self::MAX_CANDIDATES,
            );

            foreach ($products as $product) {
                $offered[$product->id->value] = true;
            }

            $suggestions[] = new PhraseSuggestions($phrase, $this->candidates($phrase, $products, $list));
        }

        return $suggestions;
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
     * Finds the products that match the name, ranked; within a rank, the catalogue's order.
     *
     * @return list<Product>
     */
    private function ranked(string $name): array
    {
        $products = $this->catalog->search($name);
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
     * Turns the products of one phrase into candidates, ticking the exact match or the only one.
     *
     * @param  list<Product>  $products
     * @return list<ProductCandidate>
     */
    private function candidates(ItemPhrase $phrase, array $products, ShoppingList $list): array
    {
        $hasExact = $products !== [] && $this->rank($products[0], $phrase->name) === self::EXACT;
        $isOnly = count($products) === 1;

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
