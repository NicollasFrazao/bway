<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\ShoppingList\ListTextParser;
use App\Infrastructure\ListParsing\NoListParser;
use App\Infrastructure\ListParsing\SplittingListParser;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Composition root of reading a typed list: binds the parser chosen by `services.list_parser.driver`
 * and defines the per-user rate limit of the reading route.
 */
final class ListParsingServiceProvider extends ServiceProvider
{
    /**
     * The rate limiter the suggestions route uses (`throttle:list-reading`).
     */
    public const string RATE_LIMITER = 'list-reading';

    /**
     * Binds the parser of the configured driver, read when the parser is resolved: `fake` splits the
     * text, anything else reads nothing. A driver added here goes in `ListReadingEnabled::DRIVERS`
     * too, which turns the feature on.
     */
    public function register(): void
    {
        $this->app->bind(
            ListTextParser::class,
            static fn (): ListTextParser => match (Config::string('services.list_parser.driver')) {
                'fake' => new SplittingListParser,
                default => new NoListParser,
            },
        );
    }

    /**
     * Defines `list-reading`: so many lists a minute and so many a day for each signed-in user.
     */
    public function boot(): void
    {
        RateLimiter::for(self::RATE_LIMITER, static function (Request $request): array {
            // The routes are behind `auth`; the address only keys a request that reaches here without a user.
            $id = $request->user()?->getAuthIdentifier();
            $user = is_int($id) ? (string) $id : 'ip:'.$request->ip();

            return [
                Limit::perMinute(Config::integer('services.list_parser.per_minute'))->by('minute:'.$user),
                Limit::perDay(Config::integer('services.list_parser.per_day'))->by('day:'.$user),
            ];
        });
    }
}
