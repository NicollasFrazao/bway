---
type: doc
name: development-workflow
description: Docker setup, day-to-day make targets and recipes
category: workflow
generated: 2026-11-01
status: filled
scaffoldVersion: "2.0.0"
---

# Development workflow

The rules are in [development-conventions.md](development-conventions.md); this file is the how-to.

## Requirements

- Docker with Compose v2. PHP, Composer and MySQL run in containers; the host does not need them.
- Node.js 22 on the host, for the git hooks (husky, lint-staged, commitlint), ESLint, knip and Vite.

## First run

```bash
git clone https://github.com/NicollasFrazao/bway.git && cd bway
make up          # builds the image, starts app + MySQL, waits until http://localhost:8000 answers
make install     # Composer and npm dependencies, and the git hooks
```

`make up` alone is enough to see the welcome page: on a fresh clone the app container's entrypoint
(`docker/app/entrypoint.sh`) runs `composer install`, copies `.env.example` to `.env`, generates the
app key and runs the migrations and the seeders (`migrate --seed`) before starting the server.

The seed is the demo data: the product catalogue, store 1 with its layout, assortment and mapped
floor plan, the user `test@example.com` (password `password`) with a shopping list, and the
administrator `admin@example.com` (password `password`), who may open `/admin/stores`. It runs on
every start and does nothing once store 1 exists ("Store 1 exists already; nothing seeded.").

Ports: `APP_PORT` (default 8000) for the app and `FORWARD_DB_PORT` (default 33060) for MySQL
(user `bway`, password `bway`, database `bway`). Set them in the shell to change them. The image runs
as the host user (`UID`/`GID`, default 1000), so files it writes in the bind mount stay yours.

The tests use a second database on the same server, `bway_testing`, which MySQL creates when its
volume is new (`docker/mysql/initdb/`). A volume created before B4 (#7) does not have it: run
`docker compose down -v` once, then `make up`.

A third service, `queue`, runs `php artisan queue:work`: it finds a store's routes when store
management asks for them (B7). It starts once the app is healthy.

## Day to day

| Command | What it does |
| --- | --- |
| `make up` / `make down` | Start / stop the stack (the database volume is kept; `docker compose down -v` drops it, and the next `make up` seeds again) |
| `make sh` | Shell in the app container (`php artisan ...`, `composer ...`) |
| `make test` | Pest |
| `make coverage` | Pest with the 80% coverage gate |
| `make lint` | Pint (check), PHP_CodeSniffer, ESLint |
| `make fix` | Apply Pint, PHP_CodeSniffer and Rector fixes |
| `make analyse` | PHPStan, PHPMD, magic numbers, Rector dry run |
| `make architecture` | Deptrac |
| `make unused` | composer-unused and knip |
| `make audit` | `composer audit` and `npm audit` |
| `make context` | `php artisan context:check` |
| `make gate` | All of the above, as CI runs them |

`make help` lists the targets. Each target is a thin wrapper over a Composer or npm script, listed
in [tooling.md](tooling.md).

## Recipes

### Change the context base

1. Edit the file under `.context/docs/` (the index is `.context/docs/README.md`).
2. If the index changed: `docker compose exec app php artisan context:export`.
3. Commit the source and the three surfaces together; `context:check` runs in the hook and in CI.

### Add a Composer package

1. `docker compose exec app composer require vendor/package`.
2. If `app/` uses it, add its namespace to the `Vendor` layer in `deptrac.yaml`.
3. If nothing imports it by name (a framework plugin), say why in a `composer-unused.php` filter.

### Read typed lists with Amazon Nova on Bedrock

1. In AWS, enable Nova Micro (or Lite) in a region and create credentials allowed only
   `bedrock:InvokeModel` on it (the README, "Reading typed lists with Amazon Nova on Bedrock").
2. In `.env`, never committed: `LIST_PARSER=bedrock`, `LIST_PARSER_MODEL` and `LIST_PARSER_REGION`
   (defaults `amazon.nova-micro-v1:0` and `us-east-1`), and the credentials as `AWS_ACCESS_KEY_ID`
   and `AWS_SECRET_ACCESS_KEY` (or an `AWS_PROFILE`). The SDK reads them from its default chain.
3. Without AWS, `LIST_PARSER=fake` reads lists with no network; the tests never call Bedrock.

### Measure the list parser

1. With the parser to measure configured (`LIST_PARSER` in `.env`) and the catalogue seeded:
   `docker compose exec app php artisan list-parser:evaluate`.
2. It prints one line per list of `tests/Fixtures/list-parser/lists.json` (`no miss`, or the
   products missed, the products ticked but not expected and the reason a list was unreadable), then
   the precision and recall of the products ticked in advance. `--fixture=path/to/lists.json` reads
   another fixture, absolute or relative to the repository root.
3. A poor score still exits 0; only a fixture that is missing, is not JSON, is malformed or expects a
   product the catalogue does not have exits 1.
4. A pull request that changes the prompt, the model or the matching pastes the result against
   Bedrock into its description (the README, "Measuring the parser before a change ships").

### Add a domain class (from B1 on)

1. Put it in `app/Domain/<Context>/` ([architecture.md](architecture.md), "Where things go").
2. Write its unit test in `tests/Unit/Domain/<Context>/` first; unit tests never boot Laravel.
3. `make gate`.
