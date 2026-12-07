<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Store\EditAssortment;
use App\Domain\Catalog\ProductNotFound;
use App\Domain\Shared\InvalidIdentifier;
use App\Domain\Shared\InvalidName;
use App\Domain\Store\LayoutRefused;
use App\Domain\Store\ProductInSeveralSectors;
use App\Domain\Store\SectorNotInStore;
use App\Domain\Store\StoreId;
use App\Domain\Store\StoreNotFound;
use App\Http\Requests\Admin\AssortmentRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Which sector of a store sells each product.
 */
final readonly class AssortmentController
{
    /**
     * Takes the assortment use case.
     */
    public function __construct(private EditAssortment $assortment) {}

    /**
     * Shows the assortment form: every product with a choice of the store's sectors.
     *
     * @throws NotFoundHttpException when no store has the id.
     * @throws InvalidIdentifier when an id is zero or negative.
     * @throws InvalidName when a name is blank, too long or not valid UTF-8.
     * @throws LayoutRefused when the layout breaks a rule of the Store aggregate.
     * @throws ProductInSeveralSectors when a product is placed in more than one sector.
     */
    public function edit(int $store): View
    {
        try {
            return view('admin.stores.assortment', ['view' => $this->assortment->show(new StoreId($store))]);
        } catch (StoreNotFound $error) {
            throw new NotFoundHttpException($error->getMessage(), $error);
        }
    }

    /**
     * Saves the assortment.
     *
     * @throws ValidationException when a sector or a product does not exist.
     * @throws NotFoundHttpException when no store has the id.
     * @throws InvalidIdentifier when an id is zero or negative.
     * @throws InvalidName when a name is blank, too long or not valid UTF-8.
     * @throws LayoutRefused when the layout breaks a rule of the Store aggregate.
     */
    public function update(AssortmentRequest $request, int $store): RedirectResponse
    {
        try {
            $this->assortment->save(new StoreId($store), $request->placements());
        } catch (StoreNotFound $error) {
            throw new NotFoundHttpException($error->getMessage(), $error);
        } catch (SectorNotInStore|ProductNotFound) {
            throw ValidationException::withMessages(['sectors' => __('stores.errors.assortment')]);
        }

        return redirect()->route('admin.stores.show', $store)->with('status', __('stores.status.assortment'));
    }
}
