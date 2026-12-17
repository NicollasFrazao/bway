<?php

declare(strict_types=1);

use App\Application\ShoppingList\ListTextParser;
use App\Application\ShoppingList\UnreadableReason;
use App\Domain\Shared\InvalidIdentifier;
use App\Domain\Shared\UserId;
use App\Domain\ShoppingList\DuplicateListItem;
use App\Domain\ShoppingList\ListItem;
use App\Domain\ShoppingList\ShoppingListRepository;
use App\Infrastructure\Persistence\Eloquent\ProductRecord;
use App\Infrastructure\Persistence\Eloquent\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\Support\Domain\ScriptedListParser;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\instance;
use function Pest\Laravel\post;

/*
 * Reading a typed list (ADR 0010): off by default, and when on, nothing reaches the list until the
 * shopper confirms, nothing outside the catalogue is offered, and the text is never kept.
 */
uses(RefreshDatabase::class);

beforeEach(function (): void {
    ProductRecord::query()->forceCreate(['id' => 1, 'name' => 'Rice']);
    ProductRecord::query()->forceCreate(['id' => 2, 'name' => 'Rice flour']);
    ProductRecord::query()->forceCreate(['id' => 3, 'name' => 'Beans']);
    ProductRecord::query()->forceCreate(['id' => 4, 'name' => 'Bananas']);
});

/**
 * Turns reading a typed list on with the deterministic parser.
 */
function readingOn(): void
{
    config(['services.list_parser.driver' => 'fake']);
}

/**
 * Lists the product names on a user's list, in the order they were added.
 *
 * @return list<string>
 *
 * @throws InvalidIdentifier when an id is zero or negative.
 * @throws DuplicateListItem when a product is on the list already.
 */
function namesOnList(User $user): array
{
    return array_map(
        static fn (ListItem $item): string => $item->productName->value,
        app(ShoppingListRepository::class)->forOwner(new UserId($user->id))->items(),
    );
}

it('offers no text box and answers not found while the feature is off, as by default', function (string $uri): void {
    $shopper = User::factory()->create();

    actingAs($shopper)->get('/shopping-list')->assertOk()->assertDontSee('name="list_text"', false);
    actingAs($shopper)->post($uri, ['list_text' => 'rice', 'product_ids' => [1]])->assertNotFound();

    expect(namesOnList($shopper))->toBe([]);
})->with(['/shopping-list/item-suggestions', '/shopping-list/item-batches']);

it('sends a guest to the sign-in page', function (string $uri): void {
    readingOn();

    post($uri, ['list_text' => 'rice'])->assertRedirect('/login');
})->with(['/shopping-list/item-suggestions', '/shopping-list/item-batches']);

it('offers the text box on the list page when the feature is on', function (): void {
    readingOn();

    actingAs(User::factory()->create())->get('/shopping-list')
        ->assertOk()
        ->assertSee('name="list_text"', false)
        ->assertSee('maxlength="1000"', false);
});

it('answers the suggestions with 200, ticking the clear matches, and stores nothing', function (): void {
    readingOn();
    $shopper = User::factory()->create();
    actingAs($shopper)->post('/shopping-list/items', ['product_id' => 4]);

    $response = actingAs($shopper)->post('/shopping-list/item-suggestions', ['list_text' => "2 kg rice\nbean, caviar\nbananas"]);

    $response->assertOk()
        ->assertSessionMissing('_old_input')
        ->assertSeeInOrder(['2 kg rice', 'Rice', 'Rice flour', 'bean', 'Beans', 'caviar', 'Not found in the catalogue.', 'bananas', 'Bananas', 'on your list already'])
        ->assertSee('value="1" checked', false)
        ->assertDontSee('value="2" checked', false)
        ->assertSee('value="3" checked', false)
        ->assertDontSee('value="4"', false);
    expect(namesOnList($shopper))->toBe(['Bananas']);
});

it('offers a product under the line that names it, and says when a line\'s products are offered under another', function (): void {
    readingOn();

    actingAs(User::factory()->create())
        ->post('/shopping-list/item-suggestions', ['list_text' => "rice, rice flour\nric"])
        ->assertOk()
        ->assertSeeInOrder(['rice', 'Rice', 'rice flour', 'Rice flour', 'ric', 'Its products are offered under another line of your list.'])
        ->assertSee('value="1" checked', false)
        ->assertSee('value="2" checked', false)
        ->assertDontSee('Not found in the catalogue.');
});

it('adds the confirmed products and counts those on the list and those outside the catalogue', function (): void {
    readingOn();
    $shopper = User::factory()->create();
    actingAs($shopper)->post('/shopping-list/items', ['product_id' => 3]);

    actingAs($shopper)->post('/shopping-list/item-batches', ['product_ids' => [1, 3, 99]])
        ->assertStatus(303)
        ->assertRedirect('/shopping-list')
        ->assertSessionHas('status', 'Added: 1. On your list already: 1. Not in the catalogue: 1.');

    expect(namesOnList($shopper))->toBe(['Beans', 'Rice']);
});

it('adds nothing when nothing was ticked, and refuses ids that are not positive', function (): void {
    readingOn();
    $shopper = User::factory()->create();

    actingAs($shopper)->post('/shopping-list/item-batches')
        ->assertStatus(303)
        ->assertSessionHas('status', 'Added: 0. On your list already: 0. Not in the catalogue: 0.');
    actingAs($shopper)->post('/shopping-list/item-batches', ['product_ids' => [0, 'rice']])
        ->assertStatus(303)
        ->assertRedirect('/shopping-list')
        ->assertSessionHasErrors(['product_ids.0', 'product_ids.1']);

    expect(namesOnList($shopper))->toBe([]);
});

it('goes back to a working list page with the fallback message when the parser fails, logging only why', function (UnreadableReason $reason): void {
    readingOn();
    instance(ListTextParser::class, ScriptedListParser::failing($reason));
    $log = Log::spy();
    $shopper = User::factory()->create();

    actingAs($shopper)->post('/shopping-list/item-suggestions', ['list_text' => 'secret rice'])
        ->assertStatus(303)
        ->assertRedirect('/shopping-list')
        ->assertSessionHasErrors(['list_text' => 'Could not read the list. Add the products one by one.'])
        ->assertSessionMissing('_old_input');

    actingAs($shopper)->followingRedirects()->post('/shopping-list/item-suggestions', ['list_text' => 'secret rice'])
        ->assertOk()
        ->assertSee('Could not read the list. Add the products one by one.')
        ->assertDontSee('secret rice');
    $log->shouldHaveReceived('warning')->with('A typed list could not be read.', ['reason' => $reason->value])->twice();
    expect(namesOnList($shopper))->toBe([]);
})->with(UnreadableReason::cases());

it('refuses a text over 1,000 characters without reading it or flashing it to the session', function (): void {
    readingOn();
    $parser = ScriptedListParser::reading('rice');
    instance(ListTextParser::class, $parser);

    actingAs(User::factory()->create())->from('/shopping-list')
        ->post('/shopping-list/item-suggestions', ['list_text' => str_repeat('r', 1001), 'other' => 'kept'])
        ->assertStatus(303)
        ->assertRedirect('/shopping-list')
        ->assertSessionHasErrors('list_text')
        ->assertSessionHasInput('other', 'kept')
        ->assertSessionMissing('_old_input.list_text');

    expect($parser->texts)->toBe([]);
});

it('reads a text of exactly 1,000 characters', function (): void {
    readingOn();
    $parser = ScriptedListParser::reading('rice');
    instance(ListTextParser::class, $parser);

    actingAs(User::factory()->create())
        ->post('/shopping-list/item-suggestions', ['list_text' => str_repeat('r', 1000)])
        ->assertOk();

    expect($parser->texts)->toHaveCount(1);
});

it('limits each shopper to five lists a minute, answering 429 beyond', function (): void {
    readingOn();
    [$ana, $bia] = [User::factory()->create(), User::factory()->create()];

    foreach (range(1, 5) as $attempt) {
        actingAs($ana)->post('/shopping-list/item-suggestions', ['list_text' => "rice {$attempt}"])->assertOk();
    }

    actingAs($ana)->post('/shopping-list/item-suggestions', ['list_text' => 'rice'])->assertTooManyRequests();
    actingAs($bia)->post('/shopping-list/item-suggestions', ['list_text' => 'rice'])->assertOk();
});

it('limits each shopper to the lists of a day', function (): void {
    readingOn();
    config(['services.list_parser.per_minute' => 100, 'services.list_parser.per_day' => 2]);
    $ana = User::factory()->create();

    actingAs($ana)->post('/shopping-list/item-suggestions', ['list_text' => 'rice'])->assertOk();
    actingAs($ana)->post('/shopping-list/item-suggestions', ['list_text' => 'rice'])->assertOk();

    actingAs($ana)->post('/shopping-list/item-suggestions', ['list_text' => 'rice'])->assertTooManyRequests();
});
