<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Routing\TrackRouteGeneration;
use App\Domain\Shared\InvalidIdentifier;
use App\Domain\Shared\InvalidName;
use App\Domain\Store\LayoutRefused;
use App\Domain\Store\StoreId;
use App\Domain\Store\StoreNotFound;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The controller that starts the finding of a store's routes on the queue; the layout page shows
 * its progress.
 */
final readonly class RouteGenerationController
{
    /**
     * Takes the tracking use case.
     */
    public function __construct(private TrackRouteGeneration $routes) {}

    /**
     * Queues the generation and goes back to the layout page.
     *
     * @throws NotFoundHttpException when no store has the id.
     * @throws InvalidIdentifier when an id is zero or negative.
     * @throws InvalidName when a name is blank, too long or not valid UTF-8.
     * @throws LayoutRefused when the layout breaks a rule of the Store aggregate.
     */
    public function store(int $store): RedirectResponse
    {
        try {
            $this->routes->start(new StoreId($store));
        } catch (StoreNotFound $error) {
            throw new NotFoundHttpException($error->getMessage(), $error);
        }

        return redirect()->route('admin.stores.show', $store)->with('status', __('stores.status.generating'));
    }
}
