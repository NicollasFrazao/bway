<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Config;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A middleware that hides the routes of reading a typed list while the feature is off
 * (`LIST_PARSER=none`, the default): they answer 404, as routes that do not exist.
 */
final class ListReadingEnabled
{
    /**
     * Tells whether a list parser is configured, so the list page offers the text box.
     */
    public static function isOn(): bool
    {
        return Config::string('services.list_parser.driver') !== 'none';
    }

    /**
     * Lets the request through when the feature is on.
     *
     * @param  Closure(Request): Response  $next  The rest of the pipeline.
     *
     * @throws NotFoundHttpException when the feature is off.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! self::isOn()) {
            throw new NotFoundHttpException;
        }

        return $next($request);
    }
}
