<?php

declare(strict_types=1);

namespace App\Http\Requests\ShoppingList;

use App\Application\ShoppingList\SuggestListItems;
use App\Domain\Catalog\ProductId;
use App\Domain\Shared\InvalidIdentifier;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The products a shopper ticked on the suggestions of a typed list; none ticked is allowed.
 */
final class AddChosenProductsRequest extends FormRequest
{
    /**
     * The route a refused form goes back to: the suggestions page is the answer to a form, so it
     * cannot be gone back to.
     *
     * @var string
     */
    protected $redirectRoute = 'shopping-list';

    /**
     * Describes the shape of the input: at most as many ids as the suggestions can offer.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'product_ids' => ['sometimes', 'array', 'max:'.(SuggestListItems::MAX_PHRASES * SuggestListItems::MAX_CANDIDATES)],
            'product_ids.*' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * Returns the products ticked.
     *
     * @return list<ProductId>
     *
     * @throws InvalidIdentifier when an id is zero or negative.
     */
    public function productIds(): array
    {
        return array_values(array_map(
            static fn (mixed $id): ProductId => new ProductId(is_numeric($id) ? (int) $id : 0),
            $this->array('product_ids'),
        ));
    }
}
