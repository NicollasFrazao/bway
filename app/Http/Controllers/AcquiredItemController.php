<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\ShoppingList\AcquireItem;
use App\Domain\Catalog\ProductId;
use App\Domain\Shared\InvalidIdentifier;
use App\Domain\ShoppingList\DuplicateListItem;
use App\Domain\ShoppingList\ProductNotInList;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Ticking an item off during a visit (v1's `ic_adquirido`): it leaves the shopper's own list.
 */
final readonly class AcquiredItemController
{
    /**
     * Takes the use case that acquires an item.
     */
    public function __construct(private AcquireItem $acquire) {}

    /**
     * Marks the product as bought and goes back to the visit, planned again without it.
     *
     * A PUT is idempotent: a product already off the list is where the request wants it, so a second
     * request, from a resent form or a double tap, ends on the visit too instead of failing.
     *
     * @throws AuthenticationException when nobody is signed in.
     * @throws InvalidIdentifier when an id is zero or negative.
     * @throws DuplicateListItem when a product is on the list already.
     */
    public function update(Request $request, int $store, int $product): RedirectResponse
    {
        try {
            $item = $this->acquire->handle(SignedInUser::id($request), new ProductId($product));
        } catch (ProductNotInList) {
            return redirect()->route('visit', $store)->with('status', __('visit.status.off_list'));
        }

        return redirect()->route('visit', $store)->with('status', __('visit.status.acquired', ['product' => $item->productName->value]));
    }
}
