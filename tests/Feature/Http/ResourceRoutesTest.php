<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\User;
use Database\Seeders\DemoAdministratorSeeder;
use Database\Seeders\DemoShopperSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\seed;

/*
 * The routes follow the HTML routes of .context/docs/api-conventions.md: resources named in the
 * path, no verb or extension in it, and the paths they replaced answer not found (ADR 0009).
 */
uses(RefreshDatabase::class);

/**
 * Finds the seeded user with the given email: the demo shopper or the demo administrator.
 */
function seededUser(string $email): User
{
    seed();

    return User::query()->where('email', $email)->sole();
}

it('names each route after its new path', function (string $name, string $method, string $uri): void {
    $route = Route::getRoutes()->getByName($name) ?? throw new LogicException("No route is named {$name}.");

    expect($route->uri())->toBe($uri)
        ->and($route->methods())->toContain($method);
})->with([
    'the list' => ['shopping-list', 'GET', 'shopping-list'],
    'clearing the list' => ['shopping-list.items.clear', 'DELETE', 'shopping-list/items'],
    'adding an item' => ['shopping-list.items.store', 'POST', 'shopping-list/items'],
    'removing an item' => ['shopping-list.items.destroy', 'DELETE', 'shopping-list/items/{product}'],
    'acquiring an item' => ['visit.acquired-items.update', 'PUT', 'stores/{store}/visit/acquired-items/{product}'],
    'the grid' => ['admin.stores.grid', 'GET', 'admin/stores/{store}/grid'],
    'the floor plan' => ['admin.stores.floor-plan.update', 'PUT', 'admin/stores/{store}/floor-plan'],
]);

it('answers each new path', function (string $method, string $uri, int $status): void {
    actingAs(seededUser(DemoShopperSeeder::EMAIL))->call($method, $uri)->assertStatus($status);
})->with([
    'the list' => ['GET', '/shopping-list', 200],
    'adding an item' => ['POST', '/shopping-list/items', 303],
    'removing an item' => ['DELETE', '/shopping-list/items/999', 404],
    'acquiring an item' => ['PUT', '/stores/1/visit/acquired-items/999', 303],
    'clearing the list' => ['DELETE', '/shopping-list/items', 303],
]);

it('answers the grid as a PNG at a path without an extension', function (): void {
    actingAs(seededUser(DemoAdministratorSeeder::EMAIL))->get('/admin/stores/1/grid')
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png');
});

it('answers not found for the paths the routes left', function (string $method, string $uri): void {
    actingAs(seededUser(DemoAdministratorSeeder::EMAIL))->call($method, $uri)->assertNotFound();
})->with([
    'the list' => ['GET', '/list'],
    'clearing the list' => ['DELETE', '/list'],
    'adding an item' => ['POST', '/list/items'],
    'removing an item' => ['DELETE', '/list/items/1'],
    'acquiring an item' => ['POST', '/stores/1/visit/items/1'],
    'the grid' => ['GET', '/admin/stores/1/grid.png'],
]);

it('refuses the methods the routes left at the paths they kept', function (string $method, string $uri): void {
    actingAs(seededUser(DemoAdministratorSeeder::EMAIL))->call($method, $uri)->assertMethodNotAllowed();
})->with([
    'the floor plan by POST' => ['POST', '/admin/stores/1/floor-plan'],
    'acquiring an item by POST' => ['POST', '/stores/1/visit/acquired-items/1'],
]);

it('answers a form with 303 See Other, and leaves the redirects of a GET as they are', function (): void {
    post('/shopping-list/items', ['product_id' => 1])->assertStatus(303)->assertRedirect('/login');
    get('/shopping-list')->assertStatus(302)->assertRedirect('/login');
    actingAs(seededUser(DemoShopperSeeder::EMAIL))->from('/shopping-list')
        ->post('/shopping-list/items', ['product_id' => 0])
        ->assertStatus(303)
        ->assertRedirect('/shopping-list');
});
