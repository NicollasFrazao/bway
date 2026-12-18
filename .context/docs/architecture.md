---
type: doc
name: architecture
description: Layers and their dependency rules, where each kind of class goes, and the composition root
category: architecture
generated: 2026-11-01
status: filled
scaffoldVersion: "2.0.0"
---

# Architecture

One Laravel 13 application on PHP 8.4 and MySQL 8.4. Laravel lives at the edges: HTTP, persistence,
queues, configuration. The rules of the problem (lists, stores, grids, routes, visit order) are plain
PHP that can be read and tested without the framework. The decision and its trade-offs are in
[ADR 0001](adr/0001-layered-architecture.md).

## Layers

```
app/
  Domain/          entities, value objects, domain services,         depends on nothing outside Domain
                   repository interfaces, domain exceptions          (PHP's own classes allowed)
  Application/     use cases (command handlers), DTOs                Domain
  Infrastructure/  Eloquent models and repositories, file storage,   Domain, Application, Laravel,
                   image reading, queued jobs, list parsers          database/ factories
  Http/            controllers, form requests, resources, views      Domain, Application, Laravel
  Console/         developer tooling (context:*,                     Domain, Application, Laravel
                   list-parser:evaluate)
  Providers/       composition root: binds ports to adapters         everything
```

### Layer rules

Checked by `composer check:architecture` (Deptrac, `deptrac.yaml`, run with `--fail-on-uncovered`):

| Rule | Why |
| --- | --- |
| `Domain` depends on nothing outside `Domain` | The A* search, the visit order and the list rules are tested in milliseconds, with hand-made grids, and cannot reach I/O or the framework by accident. |
| `Application` depends only on `Domain` | A use case talks to storage through the repository interfaces declared in `Domain`; swapping Eloquent for anything else touches `Infrastructure` and the provider only. |
| `Infrastructure` and `Http` never depend on each other | A controller reaches the database only through a use case. |
| `Console` depends on `Domain`, `Application` and Laravel only | `list-parser:evaluate` runs the use cases through their ports, as a controller does; it never reaches an adapter, so the parser it measures is the one the composition root binds ([ADR 0010](adr/0010-reading-a-typed-list-with-a-model-on-bedrock.md)). |
| Only `Providers` sees every layer | Bindings live in one place, so the wiring is readable in one file. |
| Every third-party class belongs to the `Vendor` layer | A dependency on a namespace Deptrac does not know is reported as uncovered and fails the job: a new package has to be classified before it is used. |

### Where things go

| Kind of class | Folder | Example (planned) |
| --- | --- | --- |
| Entity, aggregate root | `app/Domain/<Context>/` | `ShoppingList`, `Store`, `Sector` |
| Value object (immutable, `final readonly`) | `app/Domain/<Context>/` | `GridCoordinate`, `Route`, `ProductName` |
| Domain service | `app/Domain/<Context>/` | `AStarPathfinder`, `VisitPlanner` |
| Repository interface (port) | `app/Domain/<Context>/` | `ShoppingListRepository`, `StoreRepository` |
| Domain exception | `app/Domain/<Context>/` | `DuplicateListItem`, `StoreWithoutEntrance` |
| Use case and its input/output DTOs | `app/Application/<Context>/` | `AddProductToList`, `PlanVisit` |
| Application-side adapter of a domain port | `app/Application/<Context>/` | `RouteLengthsBetweenSectors`, behind `RouteLengths` |
| Port of an outside service a use case calls, with its values and error | `app/Application/<Context>/` | `ListTextParser`, `ItemPhrase`, `ListTextUnreadable` |
| Repository implementation (Eloquent adapter of a port) | `app/Infrastructure/Persistence/` | `EloquentShoppingListRepository` |
| Eloquent model, named `*Record` (the framework's `User` aside: the guard and the password broker read it) | `app/Infrastructure/Persistence/Eloquent/` | `StoreRecord`, `SectorRecord` |
| Floor-plan image decoder | `app/Infrastructure/FloorPlan/` | `GdFloorPlanDecoder`, behind the `FloorPlanDecoder` port |
| List parser (adapter of `ListTextParser`) | `app/Infrastructure/ListParsing/` | `BedrockNovaListParser`, `SplittingListParser`, `NoListParser` |
| Controller, form request, resource | `app/Http/` | `ShoppingListController`, `SessionController` |
| Binding of an interface to its implementation | `app/Providers/` (`AccountServiceProvider`, `AppServiceProvider`, `ListParsingServiceProvider`, `PersistenceServiceProvider`, `StoreManagementServiceProvider`, `VisitServiceProvider`) | |

`<Context>` is a folder per part of the domain, created when its first class arrives: `Shared`
(identifiers, `Name`, the `DomainError` base), `Account`, `Catalog`, `ShoppingList`, `Store`, `Grid`,
`FloorPlan`, `Routing` and `Visit`. A context may use `Shared` and the contexts it builds on
(`ShoppingList` uses `Catalog`; `Store` uses `Grid` and, for its assortment, `Catalog`; `FloorPlan`
uses `Grid`; `Routing` uses `Grid` and `Store`; `Visit` uses `ShoppingList`, `Store` and `Routing`);
`Grid` and `Account` use only `Shared`. The choices behind the model are in
[ADR 0002](adr/0002-domain-model.md), for mapping and routing in
[ADR 0003](adr/0003-floor-plan-mapping-and-routing.md), for the visit in
[ADR 0004](adr/0004-visit-planning.md), for persistence in
[ADR 0005](adr/0005-persistence.md), for accounts in
[ADR 0006](adr/0006-accounts-and-authorisation.md), and for reading a typed list in
[ADR 0010](adr/0010-reading-a-typed-list-with-a-model-on-bedrock.md).

### Design rules inside the layers

- Constructor injection only; no service location (`app()`, facades) outside `Http`,
  `Infrastructure` and `Providers`.
- Composition over inheritance. Classes are `final` unless they are designed for extension; value
  objects are `final readonly`.
- Variation points are interfaces in `Domain` with one implementation each until a second one is
  needed (for example `Heuristic`, `VisitOrderingStrategy`).
- Domain errors are dedicated exception classes extending `App\Domain\Shared\DomainError`, named
  for what went wrong, created by named constructors (`DuplicateListItem::forProduct($id)`).

## What exists today

- `app/Domain/` — the domain model of B1 (#4): `Catalog` (`Product`, `ProductName`, the
  `ProductCatalog` port), `ShoppingList` (the `ShoppingList` aggregate, `ListItem`, the
  `ShoppingListRepository` port), `Store` (the `Store` aggregate, `Sector`, `SectorKind`, `Partition`,
  the `StoreRepository` port), `Grid` (`GridCoordinate`, `GridArea`) and `Shared`. B2 (#5) added
  `Grid` (the `Grid` value object and `CellKind`), `FloorPlan` (`FloorPlanMapper`, the
  `ColorClassifier` strategy and its `LegendColorClassifier`, the `FloorPlanDecoder` port),
  `Routing` (`Route`, the `Pathfinder` interface and `AStarPathfinder` with its `Heuristic`, the
  `RouteCache` port) and, in `Store`, the `StoreGridRepository` port and the layout checks. B3 (#6)
  added, in `Store`, the `Assortment` of a store (one
  `SectorProduct` per product, `ProductInSeveralSectors`) and its `AssortmentRepository` port, and
  the `Visit` context: `VisitPlanner`, the `VisitOrderingStrategy` interface with
  `NearestNeighbourOrdering` and `TwoOptOrdering`, the `RouteLengths` port, `DistanceTable`,
  `VisitPlan` and `VisitStop`.
- `app/Application/` — the use cases of B2: `FloorPlan\MapFloorPlan` (map a store's plan, keep the
  grid, forget the store's routes) and `Routing\FindRouteBetweenSectors` (centre to centre, cached
  per ordered pair); and of B3: `Visit\PlanVisit` (the visit of a store for a user's list) and
  `Routing\RouteLengthsBetweenSectors`, the adapter of the `RouteLengths` port that measures through
  `FindRouteBetweenSectors`. B7 (#10) added `Store\CreateStore`, `EditSectors`, `EditPartitions`
  (through `LayoutWriter`), `EditAssortment`, `ShowStoreLayout`, `ShowStoreGrid`,
  `FloorPlan\StoreGridWriter`, and `Routing\GenerateStoreRoutes` and `TrackRouteGeneration`
  ([ADR 0008](adr/0008-store-management.md)). B6 (#9) added `Visit\MapVisit` (the visit with each walk kept to its
  corners, for the map) and `ShoppingList\AcquireItem`; the visit pages call them. B5 (#8) added
  `Account\RegisterAccount`, `SignIn`, `ResetPassword` and `AuthoriseStoreManagement`;
  `ShoppingList\ShowShoppingList`, `AddProductToList`, `RemoveProductFromList`, `ClearShoppingList`
  and `SearchProducts`; and `Store\ListStores`. #86 added, in `ShoppingList`, the `ListTextParser`
  port with `ItemPhrase`, `ListTextUnreadable` and its `UnreadableReason`; `SuggestListItems` (the
  catalogue's products for each phrase of a typed list, as `PhraseSuggestions` of
  `ProductCandidate`s, storing nothing) and `AddChosenProducts` (the products the shopper ticked,
  through `AddProductToList`, counted in `ChosenProductsAdded`)
  ([ADR 0010](adr/0010-reading-a-typed-list-with-a-model-on-bedrock.md)).
- `app/Infrastructure/FloorPlan/` — `GdFloorPlanDecoder` and `GdFloorPlanImage` (GD).
- `app/Infrastructure/ListParsing/` — #86: `SplittingListParser` (`LIST_PARSER=fake`, deterministic,
  for development and tests) and `NoListParser` (`none`, the default: reads nothing). #87:
  `BedrockNovaListParser` (`bedrock`), one Converse request to Amazon Nova with a forced
  `record_items` tool, through `aws/aws-sdk-php`; the provider builds its client from
  `services.list_parser.bedrock`.
- `app/Infrastructure/Persistence/` — B4 (#7): the Eloquent adapters of the six repository ports
  (`EloquentProductCatalog`, `EloquentShoppingListRepository`, `EloquentStoreRepository`,
  `EloquentAssortmentRepository`, `EloquentStoreGridRepository`, `EloquentRouteCache`), and in
  `Eloquent/` the `*Record` models they map from. Grids and routes are rows (`store_grids`, `routes`),
  not files. `StoreRepository` only reads: the seeders write stores through
  `Database\Seeders\StoreWriter` until store creation (B7, #10).
  [ADR 0005](adr/0005-persistence.md) has the schema and its constraints.
- `app/Domain/Account/` — B5 (#8): `Account` (`UserId`, `Name`, `Credentials`, `Role`), the values a
  person types (`EmailAddress`, `PlainPassword`, `HashedPassword`), the `AccountRepository` and
  `PasswordHasher` ports, and their errors.
- `app/Infrastructure/Persistence/Eloquent/User.php` — the framework's user model, moved out of
  `app/Models` so Eloquent stays in Infrastructure; `EloquentAccountRepository` (with `AccountRows`)
  maps it to the domain's account, and `Infrastructure/Account/FrameworkPasswordHasher` hashes with
  bcrypt.
- `app/Http/` — B5 (#8): sign-up, sign-in and out, password recovery (`Controllers/Account/`), the
  signed-in user's own list (`ShoppingListController`, `ShoppingListItemController`, the owner from
  `SignedInUser`), and the store list for administrators (`Controllers/Admin/StoreController`); one
  form request per form. #86 added reading a typed list (`ItemSuggestionController`,
  `ItemBatchController`, `ReadListRequest`, `AddChosenProductsRequest`), hidden by the
  `ListReadingEnabled` middleware unless `LIST_PARSER` is one of its `DRIVERS`, the drivers bound to
  a parser that reads.
- `app/Console/` — `ContextSurfaces` and the two `context:*` commands; #88 added
  `list-parser:evaluate` (`EvaluateListParserCommand`) with `ListParserEvaluation/`: the fixture
  reader (`EvaluationFixture`, `FixtureList`, `FixtureUnreadable`), `ListParserEvaluator`, which
  runs `SuggestListItems` on the bound parser over `NoShoppingLists` (always empty, so nothing counts
  as on a list already), and `ListOutcome` and `EvaluationScore` (see [tooling.md](tooling.md)).
- `app/Providers/` — the composition root. `AccountServiceProvider` binds the account ports and
  defines the `manage-stores` gate; `AppServiceProvider` binds the floor-plan and routing
  ports (`ColorClassifier`, `FloorPlanDecoder`, `Heuristic`, `Pathfinder`);
  `ListParsingServiceProvider` binds `ListTextParser` by `services.list_parser.driver` and defines
  the `list-reading` rate limiter (per user, `per_minute` and `per_day`);
  `PersistenceServiceProvider` binds the six repository ports to their Eloquent adapters;
  `VisitServiceProvider` binds `RouteLengths` and the `VisitOrderingStrategy` (2-opt over nearest
  neighbour). Separate providers keep each within PHPMD's coupling limit.
- `database/seeders/` — the demo data: the catalogue, store 1 with its layout, assortment and mapped
  floor plan, a demo user with a list and a demo administrator.
- `routes/web.php` — the home page; the guest pages (sign-up, sign-in, recovery); the list, store
  choice, visit and map routes behind `auth`, none of which takes a user id; `admin/` behind
  `can:manage-stores`. `/up` is Laravel's health route, used by the container's health check.
- `app/Http/Middleware/SeeOtherAfterForm` — first in the `web` group: the `302` that answers a
  `POST`, `PUT`, `PATCH` or `DELETE` becomes `303 See Other` (post/redirect/get).

### Route map

Every route follows the HTML routes of [api-conventions.md](api-conventions.md): a resource in the
path, Laravel's resource actions, no verb or extension, and a `303` after every form. The
exceptions are the authentication routes ([ADR 0009](adr/0009-resource-routes-for-the-html-application.md))
and `item-suggestions`, which answers 200 ([ADR 0010](adr/0010-reading-a-typed-list-with-a-model-on-bedrock.md)).

| Method and path | Name | Controller | Who |
| --- | --- | --- | --- |
| `GET /` | `home` | the `home` view | anyone |
| `GET`, `POST /register` | `register` | `Account\RegistrationController` | guests |
| `GET`, `POST /login` | `login` | `Account\SessionController` | guests |
| `GET /forgot-password`, `POST /forgot-password` | `password.request`, `password.email` | `Account\PasswordResetLinkController` | guests |
| `GET /reset-password/{token}`, `POST /reset-password` | `password.reset`, `password.update` | `Account\NewPasswordController` | guests |
| `POST /logout` | `logout` | `Account\SessionController` | signed in |
| `GET /shopping-list` | `shopping-list` | `ShoppingListController::show` | signed in |
| `POST /shopping-list/items` | `shopping-list.items.store` | `ShoppingListItemController::store` | signed in |
| `DELETE /shopping-list/items` | `shopping-list.items.clear` | `ShoppingListController::clear` | signed in |
| `DELETE /shopping-list/items/{product}` | `shopping-list.items.destroy` | `ShoppingListItemController::destroy` | signed in |
| `POST /shopping-list/item-suggestions` (`200`, `throttle:list-reading`; 404 while `LIST_PARSER=none`) | `shopping-list.item-suggestions.store` | `ItemSuggestionController::store` | signed in |
| `POST /shopping-list/item-batches` (404 while `LIST_PARSER=none`) | `shopping-list.item-batches.store` | `ItemBatchController::store` | signed in |
| `GET /stores` | `stores` | `StoreSelectionController` | signed in |
| `GET /stores/{store}/visit` | `visit` | `VisitController` | signed in |
| `PUT /stores/{store}/visit/acquired-items/{product}` | `visit.acquired-items.update` | `AcquiredItemController::update` | signed in |
| `GET /stores/{store}/map` | `visit.map` | `VisitMapController` | signed in |
| `GET /admin/stores` | `admin.stores` | `Admin\StoreController::index` | administrators |
| `GET /admin/stores/create`, `POST /admin/stores` | `admin.stores.create`, `admin.stores.store` | `Admin\NewStoreController` | administrators |
| `GET /admin/stores/{store}` | `admin.stores.show` | `Admin\StoreController::show` | administrators |
| `GET /admin/stores/{store}/grid` (`image/png`) | `admin.stores.grid` | `Admin\StoreGridController` | administrators |
| `PUT /admin/stores/{store}/floor-plan` (multipart) | `admin.stores.floor-plan.update` | `Admin\FloorPlanController` | administrators |
| `POST /admin/stores/{store}/sectors`, `PUT`, `DELETE …/sectors/{sector}` | `admin.stores.sectors.store`, `.update`, `.destroy` | `Admin\SectorController` | administrators |
| `POST /admin/stores/{store}/partitions`, `DELETE …/partitions/{partition}` | `admin.stores.partitions.store`, `.destroy` | `Admin\PartitionController` | administrators |
| `GET`, `PUT /admin/stores/{store}/assortment` | `admin.stores.assortment` | `Admin\AssortmentController` | administrators |
| `POST /admin/stores/{store}/routes` | `admin.stores.routes` | `Admin\RouteGenerationController` | administrators |

## Runtime

- `docker compose up`: the `app` service (FrankenPHP: Caddy and PHP 8.4 in one process, serving
  `public/` on port 8000) and `mysql` (MySQL 8.4). The app's entrypoint installs Composer
  dependencies on a fresh clone, creates `.env`, generates the key and runs the migrations and the
  seeders (`migrate --seed`, which seeds nothing once store 1 exists).
- Sessions, cache and queue use the database drivers (Laravel's defaults); tests use the
  `bway_testing` database on the same MySQL and array drivers (`phpunit.xml`).
