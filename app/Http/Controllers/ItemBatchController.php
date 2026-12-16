<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\ShoppingList\AddChosenProducts;
use App\Domain\Shared\InvalidIdentifier;
use App\Domain\Shared\InvalidName;
use App\Http\Requests\ShoppingList\AddChosenProductsRequest;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\RedirectResponse;

/**
 * Adding to the signed-in user's own list the products they confirmed from a typed list, as one
 * batch.
 */
final readonly class ItemBatchController
{
    /**
     * Takes the use case that adds the chosen products.
     */
    public function __construct(private AddChosenProducts $add) {}

    /**
     * Adds the ticked products and goes back to the list with how many were added, how many were on
     * it already and how many are not in the catalogue.
     *
     * @throws AuthenticationException when nobody is signed in.
     * @throws InvalidIdentifier when an id is zero or negative.
     * @throws InvalidName when a name is blank, too long or not valid UTF-8.
     */
    public function store(AddChosenProductsRequest $request): RedirectResponse
    {
        $outcome = $this->add->handle(SignedInUser::id($request), ...$request->productIds());

        return redirect()->route('shopping-list')->with('status', __('shopping-list.reading.added', [
            'added' => $outcome->added,
            'present' => $outcome->alreadyOnList,
            'unknown' => $outcome->unknown,
        ]));
    }
}
