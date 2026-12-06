# 0009. Resource routes for the HTML application

- Status: accepted
- Date: 2026-12-06
- Issue: [#68](https://github.com/NicollasFrazao/bway/issues/68)

## Context

The .context template now carries normative REST conventions,
[api-conventions.md](../api-conventions.md), that every repository with HTTP routes follows. bway
renders HTML and has no JSON API, so the section that applies is "HTML routes": the same resource
naming as an API, Laravel's resource actions, no verb or extension in a path, and post/redirect/get.

Six routes did not follow it:

- `GET /list` named a short form of the resource, not the resource;
- `DELETE /list` cleared the list, but it removes the items: the list, one per user, stays;
- `POST /list/items` and `DELETE /list/items/{product}` belonged to the same misnamed resource;
- `POST /stores/{store}/visit/items/{product}` acquired an item, an idempotent change at a URL the
  client already knows, sent as a `POST` to a path that did not say what it changed;
- `GET /admin/stores/{store}/grid.png` put the format in the path;
- `POST /admin/stores/{store}/floor-plan` replaced the floor plan at a known URL with a `POST`.

Every form was answered with Laravel's default `302 Found`.

## Decision

- **Routes** (the full map is in [architecture.md](../architecture.md), "Route map"):

  | Before | After |
  | --- | --- |
  | `GET /list` | `GET /shopping-list` (`shopping-list`) |
  | `DELETE /list` | `DELETE /shopping-list/items` (`shopping-list.items.clear`) |
  | `POST /list/items` | `POST /shopping-list/items` (`shopping-list.items.store`) |
  | `DELETE /list/items/{product}` | `DELETE /shopping-list/items/{product}` (`shopping-list.items.destroy`) |
  | `POST /stores/{store}/visit/items/{product}` | `PUT /stores/{store}/visit/acquired-items/{product}` (`visit.acquired-items.update`) |
  | `GET /admin/stores/{store}/grid.png` | `GET /admin/stores/{store}/grid`, answering `image/png` (`admin.stores.grid`) |
  | `POST /admin/stores/{store}/floor-plan` | `PUT /admin/stores/{store}/floor-plan`, multipart through `@method('PUT')` (`admin.stores.floor-plan.update`) |

  The old paths answer 404; where the path stayed and only the method changed (the floor plan), the
  old method answers 405. No redirect from the old paths: they were never published outside the
  application's own pages.
- **Acquiring is idempotent.** `AcquiredItemController::update` treats a product already off the list
  as the state the `PUT` asks for: it goes back to the visit with "That item is off your list
  already." instead of a 404. The domain is unchanged: `ShoppingList::acquire()` still refuses a
  product that is not on the list (`ProductNotInList`, [ADR 0002](0002-domain-model.md)); the HTTP edge
  decides what that means for a `PUT`.
- **303 after every form.** `App\Http\Middleware\SeeOtherAfterForm`, first in the `web` group, turns
  the `302` that answers a `POST`, `PUT`, `PATCH` or `DELETE` into `303 See Other`. Controllers keep
  Laravel's plain `redirect()`; the framework's own redirects after a form (a validation error going
  back, a guest sent to sign in) are `303` too. A redirect that answers a `GET` stays `302`.
- **The exception: the authentication routes keep Laravel's names.** `/register`, `/login`,
  `/logout`, `/forgot-password` and `/reset-password` are the paths and route names (`login`,
  `password.request`, `password.email`, `password.reset`, `password.update`) of Laravel's
  authentication scaffolding. `/logout` and `/forgot-password` read as actions rather than resources;
  they stay.

## Alternatives considered

- **Resource names for the authentication routes too** (`POST /session`, `DELETE /session`,
  `POST /password-reset-links`). The framework's middleware, password broker and notifications build
  links to the route names above, and every Laravel developer expects them; renaming them buys
  nothing a user sees and costs every upgrade.
- **303 in each controller** (`redirect()->route(..., status: 303)`). Sixteen call sites, each one a
  place to forget it, and the `Response` import it needs pushed three controllers past PHPMD's
  coupling limit. The framework's own redirects would still be `302`.
- **Keep acquiring as `POST` to a collection of acquisitions.** There is no acquisition record:
  acquiring takes the item off the list, so `POST` would create nothing, and a resent form would
  fail with a 404.
- **Redirect the old paths to the new ones.** The pages are the only clients and all moved in the
  same change; a redirect would keep paths alive that the conventions forbid.

## Consequences

- A new route names its resource in the path and uses Laravel's resource actions; a new form needs
  nothing to answer `303`. A route outside [api-conventions.md](../api-conventions.md) needs a record
  like this one.
- Reloading the page a form lands on never sends the form again, and a double tap on "Got it" ends on
  the visit instead of a 404.
- The JSON sections of api-conventions.md (versioning, problem details, OpenAPI) apply the day bway
  has a JSON API; today there is none.
