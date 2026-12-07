<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A middleware that answers a form with `303 See Other` where Laravel redirects with `302 Found`
 * (post/redirect/get).
 *
 * A 303 tells the browser to follow with a `GET` whatever the form's method was, so reloading the
 * page it lands on never sends the form again. Doing it here, once for every route, keeps the
 * controllers on Laravel's plain `redirect()` and covers the framework's own redirects too (a
 * validation error going back to the form, a guest sent to sign in).
 */
final class SeeOtherAfterForm
{
    /**
     * Turns the `302` that answers a `POST`, `PUT`, `PATCH` or `DELETE` into a `303`.
     *
     * @param  Closure(Request): Response  $next  The rest of the pipeline.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (
            ! $request->isMethodSafe()
            && $response->getStatusCode() === Response::HTTP_FOUND
        ) {
            $response->setStatusCode(Response::HTTP_SEE_OTHER);
        }

        return $response;
    }
}
