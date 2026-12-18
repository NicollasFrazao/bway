---
type: doc
name: testing-strategy
description: Unit and feature tests with Pest, the coverage gate, and what each phase must test
category: testing
generated: 2026-11-01
status: filled
scaffoldVersion: "2.0.0"
---

# Testing strategy

Tests are written with [Pest](https://pestphp.com) 4 on PHPUnit 12. `composer test:coverage` (the
`test` CI job) runs them all with pcov and fails under **80% line coverage of `app/`**.

## Layers

| Suite | Folder | Boots Laravel | For |
| --- | --- | --- | --- |
| Unit | `tests/Unit/` | **no** | Domain and application classes, and any class that takes its collaborators by constructor |
| Feature | `tests/Feature/` | yes (`Tests\TestCase`) | Routes, Artisan commands, repositories, the wiring of the provider |

`tests/Pest.php` binds `Tests\TestCase` to `Feature` only. Keep it that way: a domain test that
needs the container is a sign the class reaches outside the domain.

## Database

Feature tests run on **MySQL 8.4**, the image of `docker-compose.yml`, because the queries and the
constraints that repeat the domain rules are MySQL's ([ADR 0005](adr/0005-persistence.md)).
`phpunit.xml` sets `DB_CONNECTION=mysql` and `DB_DATABASE=bway_testing`, a database of its own, so a
test run never wipes the app's data; the host and the credentials come from `.env` (the compose
service). MySQL creates `bway_testing` when its volume is new (`docker/mysql/initdb/`); a volume
from before B4 needs `docker compose down -v` once. In CI the `test` job runs the same image as a
service and points `DB_HOST` at it. Tests that touch the database use `RefreshDatabase`.

Cache, session and mail use array drivers. The other variables of `phpunit.xml` win over `.env`:
Laravel's environment loader never overwrites a variable that is already set. `phpunit.xml` also
sets a test-only `APP_KEY`, so the tests need no generated key; CI copies `.env.example` to `.env`
before running them, as a developer's checkout has one.

Unit tests never touch the database, so `tests/Unit/` runs without the stack.

## Conventions

- **Files mirror the code.** A test sits in the folder that mirrors its class, with the `Test.php`
  suffix: `app/Domain/Routing/` → `tests/Unit/Domain/Routing/`, `app/Application/Visit/PlanVisit.php`
  → `tests/Unit/Application/Visit/PlanVisitTest.php`, an adapter of `app/Infrastructure/Persistence/`
  → `tests/Feature/Infrastructure/Persistence/`. The use cases of one area may share a file
  (`AccountUseCasesTest.php`). Tests that go through routes are grouped by the area of the pages
  (`tests/Feature/Visit/`, `tests/Feature/Admin/`), the contracts by port in
  `tests/Feature/Contracts/`.
- One behaviour per test, named as a sentence, never after the method: `it('reports a surface edited
  by hand and a missing one')`.
- **Arrange, act, assert**: three blocks separated by a blank line when the test is longer than three
  lines, one act per test, and one reason to fail.
- No `$this->property` state in Pest closures: PHPStan cannot type it. Use a typed helper instead
  (`tests/Support/ScratchRepository.php` is the model) and the namespaced Laravel functions
  (`Pest\Laravel\get`, the `command()` helper in `tests/Pest.php`).
- Files the test writes go under the system temp directory, through a helper that deletes them after
  each test (`ScratchRepository::deleteAll()` in `tests/Pest.php`).
- **Fakes over mocks.** An in-memory adapter of a port is a class in `tests/Support/Domain/`
  (`InMemoryStoreRepository`, `InMemoryRouteCache`, `InMemoryAccountRepository`...), reused by every
  test of that port; a recording fake stands in for an outgoing call (`RecordingRouteGenerationQueue`
  keeps the stores pushed, `FixedRouteLengths` the pairs asked for, `ImmediateTransaction` runs the
  work at once, `PrefixHasher` makes readable hashes and counts the checks spent on unknown emails,
  `ScriptedListParser` answers the phrases or the failure a test scripts and keeps the texts it was
  given, `tests/Support/FixtureListParser.php` replays the phrases of the list parser fixture).
  A mock or a Laravel fake is for an interaction the test is about, not for supplying data:
  `Mockery::spy` checks that the decoy hash is made once (`FrameworkPasswordHasherTest.php`),
  `Notification::fake()` that a reset link is sent.
- A port (repository interface) is tested by a **contract**: one test file per port in
  `tests/Feature/Contracts/`, its tests run `->with()` a dataset of adapters. The in-memory adapter in
  `tests/Support/Domain/` is the reference; the Eloquent adapter joins the dataset and runs on
  MySQL. What only one adapter does (its storage format, refusing a row it did not write, a save that
  is all or nothing) is tested next to it, in `tests/Feature/Infrastructure/Persistence/`.
- **A catalogue of builders.** Test data comes from the named builders of `tests/Support/`, each with
  valid defaults, so a test states only what it is about:
  - `StoreLayout.php` builds the parts of a store for tests that care about ids and kinds, never
    overlapping; a store is written to the database through `Database\Seeders\StoreWriter`, as the
    seed does; `StoreKit.php` gives the in-memory adapters of store management and the use cases
    over them, on a U-shaped shop;
  - grids and floor plans are drawn as text: `GridDrawing.php` (`#` wall, `o` walkway, `A` and `B`
    the start and the target, routes traced back with `*`), `DrawnFloorPlan.php` and
    `TextFloorPlanDecoder.php` (pixels in the legend's colours), `PngFloorPlan.php` (real PNG files
    for the admin pages), `CornerShop.php` (a store small enough to draw), `AisleShop.php` (one
    aisle, with an assortment and lists, for the visit);
  - `tests/Support/Domain/FixedRouteLengths.php` gives route lengths from a hand-made table;
  - user rows come from `Database\Factories\UserFactory`.
- **Time is injected, never read in the domain.** No class of `app/Domain` or `app/Application`
  reads the clock today; a rule that needs the time takes a clock port declared in `Domain`, and its
  tests use a fixed clock in `tests/Support/Domain/`. Where the framework owns an expiry (a password
  reset link), the feature test moves Laravel's clock with `Pest\Laravel\travel()`
  (`PasswordResetTest.php`). No test sleeps.
- **Limits that keep the suite fast and deterministic**: a unit test touches no database, network or
  file outside the temp directory, and no random source it does not control (the one random value,
  the scratch directory's name in `ScratchRepository`, only keeps one test's files apart from
  another's); the visit planner and the pathfinder are deterministic, so their tests assert an exact
  order and exact cells.
  A property-based test, if one is added, sets its number of runs and its seed, so a failure
  reproduces; a slow test gets an explicit timeout.
- Literal numbers and strings are fine in tests: they are the readable form of a case. Tests are
  exempt from the magic-number check, not from PHPStan or PHP_CodeSniffer.

## Golden tests (v1 fixtures)

`tests/Fixtures/v1/store-1/` holds, verbatim from the `v1` tag, the floor plan of store 1
(`plantas/estabelecimento.jpg`), the grid v1 mapped from it (`mapeamentos/1.json`) and the 36 routes
v1 stored (`rotas/1-<from>-<to>.json`). `tests/Support/V1StoreOne.php` reads them, undoing v1's route
format (target first, target twice, start missing). `tests/Feature/Golden/StoreOneTest.php` maps the
JPEG with GD and asserts:

- the grid equals v1's on every cell outside row and column 477, where v1 slipped (both checked
  separately);
- each of v1's routes starts and ends at the centres of its sectors, which proves the sector ids;
- 25 routes equal v1's cell for cell; the other five are named in `V1_ROUTE_DIFFERENCES`, each with
  its own assertion (three shorter than v1's, one as short along other cells, one stored by v1 from
  an earlier plan);
- the use cases map the plan, cache a route in MySQL (`store_grids`, `routes`) and forget it on a new
  mapping.

A difference not listed there fails. [ADR 0003](adr/0003-floor-plan-mapping-and-routing.md)
records why each listed one is accepted.

`tests/Feature/Golden/StoreOneVisitTest.php` plans a visit of store 1 (sector 2 as the entrance) for
a sample list that needs the five other sectors and has one product the store does not sell. It
asserts that every route the visit takes is as long as v1 stored it, that nearest neighbour gives
v1's order (3, 6, 5, 10, 11: 1,259 steps), and that the `PlanVisit` use case, with the production
binding of 2-opt over nearest neighbour, gives 3, 5, 6, 10, 11 (1,193 steps), the shortest of the
120 orders, with the items grouped by sector and the unsold product reported.
[ADR 0004](adr/0004-visit-planning.md) records why.

## The list parser fixture

`tests/Fixtures/list-parser/lists.json` holds 32 typed lists in Portuguese, written against the
seeded catalogue: typos, brand names, plurals, quantities, one item a line and comma- or
semicolon-separated, and products the catalogue does not have. Each entry has its `text`, the
`expected` catalogue names (an item outside the catalogue expects nothing) and the `phrases` an ideal
parser answers. `php artisan list-parser:evaluate` measures the configured parser against it; the
owner runs that against Bedrock by hand ([ADR 0010](adr/0010-reading-a-typed-list-with-a-model-on-bedrock.md)).

CI never calls a model. `tests/Support/FixtureListParser.php` replays each entry's `phrases`, and:

- `tests/Feature/ShoppingList/ListParserFixtureTest.php` runs every entry through `SuggestListItems`
  and `AddChosenProducts` on the seeded catalogue: every expected product is suggested and ticked,
  nothing else is ticked, a phrase outside the catalogue gets no candidate, and the ticked products
  end up on the list. It tests the matching, not the model: a change to the ranking or the ticking
  that loses a product of the fixture fails here.
- `tests/Feature/Console/EvaluateListParserCommandTest.php` runs the command on the replay (100%
  precision and recall), on a scripted parser that misses and over-ticks, on a parser that fails, and
  on every kind of fixture it refuses.

A list added to the fixture names only products of `ProductCatalogSeeder`, by their exact name, and
gives the phrases an ideal parser would answer; the feature test then checks it.

## What each phase must test

| Phase | Tests |
| --- | --- |
| B1 domain | Every invariant: no duplicate product in a list, acquiring removes an item, exactly one entrance per store; every domain exception |
| B2 routing | Golden tests against the mapping and routes of store 1 committed in `v1` (see above); unreachable target, start equals target, walls and partitions block movement; the contracts of `StoreGridRepository` and `RouteCache` against their in-memory and filesystem adapters |
| B3 visit | Deterministic order on small hand-made grids (`tests/Support/AisleShop.php`, where nearest neighbour is not the shortest) and hand-made distance tables; products not sold in the store are reported; the golden visit of store 1 (see above); the contract of `AssortmentRepository` |
| B4 persistence | Each repository against MySQL, by contract (`tests/Feature/Contracts/`); every constraint that repeats a domain rule refuses its row and the cascades delete a store's data (`tests/Feature/Database/SchemaTest.php`); the seed is idempotent and the demo user plans, shops and plans again the visit of store 1 (`SeedersTest.php`) |
| B5 accounts | Every account rule in unit tests on in-memory adapters (`InMemoryAccountRepository`, `PrefixHasher`); the contract of `AccountRepository`; sign-up, sign-in (the same answer for a wrong password and an unknown email, five failures a minute), sign-out and password reset end to end (`tests/Feature/Accounts/`); other users' ids sent every way v1 accepted them change only the session's list, v1's URLs answer 404, and a form without its token gets 419 (`tests/Feature/ShoppingList/OwnListTest.php`); store management forbidden to a shopper (`tests/Feature/Admin/`) |
| B6 web interface | The main flow on the seeded store 1 (`tests/Feature/Visit/`): the store choice, the visit in walking order with the unsold item, ticking an item off and the plan without it, the map with one walk highlighted and one polyline per walk, a store not mapped, ids that are not positive; `MapVisit` on drawn shops, a bending walk kept to its corners |
| B7 store management | The admin flow over HTTP with real PNG plans (`tests/Support/PngFloorPlan.php`, `tests/Feature/Admin/StoreLayoutTest.php`): a store created from its plan, every refused plan and entrance writing nothing, sectors and partitions added, moved and removed, an overlap and the entrance's removal refused, the assortment, the queued route generation with the unreachable sectors listed, a new plan forgetting the routes; the use cases on in-memory adapters (`tests/Support/StoreKit.php`); the repository contracts for `add`, `save`, `next*Id`, the assortment's `save` and the cache's unreachable pairs |
| Typed list (#86) | `SuggestListItems` and `AddChosenProducts` on in-memory adapters with `ScriptedListParser` (`tests/Unit/Application/ShoppingList/ListReadingUseCasesTest.php`): the exact match ranked first and ticked, the only match ticked, several matches not ticked, no match, each product and phrase once with each product under the phrase it matches best, a phrase whose products are all offered elsewhere told from one with none, products on the list marked, the 5 and 30 limits, every failure reason let through, nothing stored; the parsers (`tests/Feature/Infrastructure/ListParsing/`); over HTTP (`tests/Feature/ShoppingList/TypedListTest.php`): 404 and no text box with `LIST_PARSER=none`, the suggestions answered 200 storing nothing, the batch adding only catalogue products with its counts, every failure ending on the list page with the fallback message and a warning holding the reason only, a text over 1,000 characters refused without reaching the parser or the session, `429` past the per-minute and the per-day limits; #87: `BedrockNovaListParser` against the AWS SDK's `MockHandler`, with no network and no credentials (`tests/Feature/Infrastructure/ListParsing/BedrockNovaListParserTest.php`): one Converse request carrying the model id, the prompt, the forced `record_items` tool with its schema, `maxTokens` and temperature 0; a tool answer read into phrases; a timeout, throttling, a refusal or another stop reason, a missing or malformed tool input, an empty list and missing access each mapped to their reason without the text in the message; the `bedrock` binding in the composition root |
| Parser evaluation (#88) | The fixture replayed by `FixtureListParser` through the matching and the confirmation on the seeded catalogue (`tests/Feature/ShoppingList/ListParserFixtureTest.php`); `list-parser:evaluate` printing the misses of each list, precision and recall, a list the parser cannot read, a relative `--fixture`, and failing only on a fixture that is missing, not JSON, malformed or expecting a product the catalogue does not have (`tests/Feature/Console/EvaluateListParserCommandTest.php`) |
| Routes (#68) | Each route of [ADR 0009](adr/0009-resource-routes-for-the-html-application.md) under its new path and name, the paths it left answering 404 (405 where only the method changed), a `303` after every successful form and a `302` kept for a `GET` (`tests/Feature/Http/ResourceRoutesTest.php` and the `assertStatus(303)` of each flow), and acquiring the same item twice leaving it acquired once (`tests/Feature/Visit/VisitTest.php`) |

## Today

737 tests (datasets counted one per case): the welcome page and the health route, the route map and
the `303` after every form, the `context:*`
commands and their classes, `list-parser:evaluate` and the fixture of the list parser replayed on the
seeded catalogue (#88), the user model (password hashing, hidden attributes), the accounts and
the list and store pages of B5 (sign-up, sign-in, rate limits, password reset, a user's own list,
the `manage-stores` gate, CSRF), reading a typed list (#86: the suggestions, the confirmed batch, the
parser failures, the length and rate limits, the parsers, and #87's Bedrock adapter on the SDK's
`MockHandler`), the domain in
`tests/Unit/Domain/` — every invariant of the shopping list and the store (layout overlap and fit,
the assortment included), the value objects, the legend, the mapper, the A* search on drawn grids,
the visit planner and both ordering strategies, every domain exception — the B2 and B3 use cases in
`tests/Unit/Application/`, the GD decoder, the contracts of the seven repository ports against their
in-memory and Eloquent adapters, the adapters' own cases, the schema constraints, the seeders, the
composition root, and the golden tests of store 1 (mapping, routes and visit). They cover 99.8% of the
lines of `app/`; the line left is the guard against a password broker that hands over a user without
an integer id.
