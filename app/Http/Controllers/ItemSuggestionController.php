<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\ShoppingList\ListTextUnreadable;
use App\Application\ShoppingList\SuggestListItems;
use App\Domain\Shared\InvalidIdentifier;
use App\Domain\ShoppingList\DuplicateListItem;
use App\Http\Requests\ShoppingList\ReadListRequest;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;

/**
 * Reading a list the signed-in user typed into products of the catalogue to confirm.
 *
 * The answer is a page computed from the text, not a change: it answers 200 and stores nothing,
 * the text included (ADR 0010).
 */
final readonly class ItemSuggestionController
{
    /**
     * Takes the use case that reads the list.
     */
    public function __construct(private SuggestListItems $suggest) {}

    /**
     * Shows the products each phrase may mean, ticked where the match is clear; when the text
     * cannot be read, goes back to the list page with a message and logs why, never the text.
     *
     * @throws AuthenticationException when nobody is signed in.
     * @throws InvalidIdentifier when an id is zero or negative.
     * @throws DuplicateListItem when a product is on the list already.
     */
    public function store(ReadListRequest $request): View|RedirectResponse
    {
        try {
            $suggestions = $this->suggest->handle(SignedInUser::id($request), $request->listText());
        } catch (ListTextUnreadable $error) {
            Log::warning('A typed list could not be read.', ['reason' => $error->reason->value]);

            return redirect()->route('shopping-list')
                ->withErrors(['list_text' => __('shopping-list.reading.unreadable')]);
        }

        return view('shopping-list.suggestions', ['suggestions' => $suggestions]);
    }
}
