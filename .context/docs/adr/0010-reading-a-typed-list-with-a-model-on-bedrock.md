# 0010. Reading a typed list with a model on Bedrock, behind a parser port, confirmed by the shopper

- Status: proposed
- Date: 2026-12-16
- Issue: [#86](https://github.com/NicollasFrazao/bway/issues/86) (part of [#84](https://github.com/NicollasFrazao/bway/issues/84))

## Context

A shopper adds products one at a time: search, then "Add", per product. Most people already have
their list as text (a note, a message), and typing it again product by product is the slowest part
of using bway. A language model can split free text ("2 kg rice, beans and some bananas") into the
products it names better than any rule, but it can also invent products, misread a word or fail, and
the text it reads may say more about a person than they meant to share.

The catalogue is English (`ProductName`s such as "Rice", "Beans"), and `ProductCatalog::search`
matches a name by substring, ignoring case. Every form of the HTML application is answered with a
`303` ([ADR 0009](0009-resource-routes-for-the-html-application.md)) and every action works without
JavaScript ([ADR 0007](0007-web-interface.md)).

## Decision

- **Architecture.**
  - The parser is a port of the application, `App\Application\ShoppingList\ListTextParser`: text in,
    `ItemPhrase`s out (a normalised name and the fragment it came from), or `ListTextUnreadable` with
    a reason (`timeout`, `throttled`, `refused`, `invalid_answer`, `not_configured`). The domain does
    not change: a phrase is not a product.
  - The adapters live in `app/Infrastructure/ListParsing/`. This change adds `SplittingListParser`, a
    deterministic fake for development and tests (lines, commas, semicolons; bullets and quantities
    dropped), and `NoListParser`, which reads nothing. The adapter that calls a model on Amazon
    Bedrock is the next sub-issue of #84; it maps each of its failures to one of the reasons above.
  - `ListParsingServiceProvider` binds the port by `services.list_parser.driver` (`LIST_PARSER`:
    `none`, the default, or `fake`) and defines the `list-reading` rate limiter.
- **The shopper confirms; the catalogue decides.**
  - `SuggestListItems` looks every phrase up with `ProductCatalog::search` and offers only products
    the catalogue returns: the exact name first, then names that start with the phrase, then the rest;
    at most 5 a phrase and 30 phrases a list; each product offered once, under the phrase it matches
    best (on a tie, the earlier phrase); a phrase with nothing found says so, and a phrase whose
    products are all offered under other phrases says that instead. It ticks only an exact match or the only match, never a product already on the list,
    which it marks. It stores nothing.
  - `AddChosenProducts` adds the ticked ids through `AddProductToList`, so the catalogue is checked
    again, and counts what was added, what was on the list already and what is unknown.
- **Routes.**
  - `POST /shopping-list/item-suggestions` reads the text and answers **200** with the suggestions
    page. This is a computation that stores nothing ("Actions without verbs", case 3, of
    [api-conventions.md](../api-conventions.md)), and an **exception to 303 after a form**: a redirect
    would need the suggestions, and so the text, kept in the session or the URL until the next page.
    Reloading the page sends the text again and counts against the rate limit; nothing is added.
  - `POST /shopping-list/item-batches` adds the ticked products and answers `303` back to the list
    with a status line.
  - Both answer 404 while the driver is `none`, as routes that do not exist; the list page then shows
    no text box.
- **Privacy.**
  - The text is never stored: not in the database, not in the session (`ReadListRequest` keeps
    `list_text` out of the flashed input when the form is refused), not in a log. A parser failure
    logs a warning with its reason only.
  - The model reads the text and nothing else: no user id, no name, no list.
- **Limits.**
  - At most 1,000 characters (`services.list_parser.max_length`); a longer text is refused before any
    parser sees it.
  - Per signed-in user, 5 lists a minute and 50 a day (`per_minute`, `per_day`); beyond, `429`.
- **Quantities are dropped.** A list item has no quantity (`ListItem` holds a product and its name); a
  phrase keeps the name only, and the fragment shown to the shopper keeps what they typed.
- **The catalogue is English, so phrases must be English product names.** The parser translates
  nothing and the search matches substrings; a phrase in another language finds nothing and says so.
- **On failure** the shopper is sent back to the list page with "Could not read the list. Add the
  products one by one.", and the one-by-one search keeps working.

## Alternatives considered

- **Add the products the model names directly.** One step fewer, but a misread or invented product
  would land on the list unseen; the confirmation is the whole safety of the feature.
- **Let the model choose catalogue ids.** It would need the whole catalogue in every prompt, and its
  answer could still name an id that does not exist or was not meant; matching names through
  `ProductCatalog::search` keeps the catalogue the only source of products.
- **A parser rule set only (split on commas, strip numbers).** Deterministic and free, which is why
  it is the fake, but it cannot read "rice and beans" or "some bananas for the kids".
- **303 to a suggestions page keyed in the session.** Follows post/redirect/get, at the price of
  keeping the text or its reading in the session, which the privacy rule above forbids.
- **Keep quantities.** Needs a quantity on `ListItem` and in the visit; out of scope for #84.

## Consequences

- The feature is off until a driver is configured: with `LIST_PARSER=none` the pages, the routes and
  the tests are those of before.
- A new parser is one class in `app/Infrastructure/ListParsing/` and one arm of the provider's
  `match`; it must map every failure to a `UnreadableReason` and never log the text.
- `item-suggestions` is the one form answered with 200; a later form that stores nothing and shows a
  result may follow it, and records why in the same way.
- A catalogue in another language, or translation of phrases, is a later decision.
