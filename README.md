# bway

Shopping-list app that turns a user's list into a supermarket visit ordered by sector, using routes
computed with A* over a mapped floor plan.

> **v2 is being rewritten** on this branch in Laravel 13 with a layered architecture; the plan and
> its phases are in [#2](https://github.com/NicollasFrazao/bway/issues/2). The 2020 version is
> frozen as [`v1`](#v1-the-2020-final-project).

## Status

Phases B0 to B7: a Laravel 13 (PHP 8.4) skeleton on Docker with the full quality gate in CI; the
domain — shopping list, stores and their sectors, floor-plan mapping, A* routing and visit
planning — as plain PHP with its use cases, tested without the framework; and its storage in MySQL
8.4, seeded on first run with the catalogue, store 1, a demo user (`test@example.com`, password
`password`) and a demo administrator (`admin@example.com`, password `password`); and accounts:
sign-up, sign-in with a rate limit, password recovery, each user's own list and store management for
administrators only; and the pages: choose a store, follow the visit sector by sector ticking items
off, and the route drawn on the store's layout as SVG; and store management for administrators:
a store created from its floor plan, its layout and assortment, its routes found on a queue.
Reading a typed list into products to confirm is behind `LIST_PARSER` (off by default; `fake` for
local development; `bedrock` for Amazon Nova on Bedrock), see
[ADR 0010](.context/docs/adr/0010-reading-a-typed-list-with-a-model-on-bedrock.md).

### Reading typed lists with Amazon Nova on Bedrock

In AWS, the owner:

1. picks a region that serves Amazon Nova (for example `us-east-1`) and, in the Bedrock console,
   makes sure the account can invoke Nova Micro (or Lite) there;
2. creates an IAM user or role for the app whose only permission is `bedrock:InvokeModel` on that
   model (`arn:aws:bedrock:<region>::foundation-model/amazon.nova-micro-v1:0`, plus the inference
   profile if the region needs one);
3. leaves Bedrock's model invocation logging off, so the lists are not stored in the account.

Then, in the app's `.env` (never committed), sets the driver and the credentials, which the AWS SDK
reads from its default chain (these variables, a profile, or the role of the machine):

```dotenv
LIST_PARSER=bedrock
LIST_PARSER_MODEL=amazon.nova-micro-v1:0   # or amazon.nova-lite-v1:0, or an inference profile id
LIST_PARSER_REGION=us-east-1
AWS_ACCESS_KEY_ID=...
AWS_SECRET_ACCESS_KEY=...
```

A call costs about $0.00013 with Nova Micro; ADR 0010 has the estimate.

#### Measuring the parser before a change ships

`php artisan list-parser:evaluate` runs the 32 Portuguese lists of
`tests/Fixtures/list-parser/lists.json` through the configured parser and the matching against the
seeded catalogue, and prints the misses of each list and the precision and recall of the products
ticked in advance. A pull request that changes the prompt, the model or the matching runs it
against Bedrock and pastes the result into its description:

```bash
docker compose exec app php artisan list-parser:evaluate    # with LIST_PARSER=bedrock in .env
```

It costs one Bedrock call a list, about $0.005 for the whole fixture with Nova Micro. CI runs the
same fixture with each list's ideal answer replayed, so it checks the matching, never the model.

## Running locally

Requirements: Docker with Compose v2; Node.js 22 for the git hooks and the JavaScript checks.

```bash
make up        # app on http://localhost:8000 and MySQL 8.4; installs dependencies, migrates and seeds on first run
make install   # Composer and npm dependencies and the git hooks
make gate      # every check CI runs
```

`make help` lists the other targets (`test`, `coverage`, `lint`, `analyse`, `sh`, `down`...).

## Architecture

`app/` is split into `Domain` (no framework), `Application` (use cases), `Infrastructure` (Eloquent,
storage) and `Http`, with the dependency rules enforced by Deptrac in CI. See
[ADR 0001](.context/docs/adr/0001-layered-architecture.md) and
[`.context/docs/architecture.md`](.context/docs/architecture.md).

## Quality gate

Every check is its own CI job and a required status check: Pint, PHP_CodeSniffer (doc comments and
readability), PHPStan at max (Larastan, strict rules, cognitive complexity ≤ 15, dead code), PHPMD,
magic numbers, Rector (dry run), Deptrac, composer-unused, Pest with 80% coverage, `composer audit`,
ESLint (with the Sonar rules), knip, `npm audit`, a Docker smoke test, the context surfaces check,
commitlint and CodeQL. Details in [`.context/docs/tooling.md`](.context/docs/tooling.md).

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). The knowledge base for people and coding agents starts at
[`.context/docs/README.md`](.context/docs/README.md).

## v1: the 2020 final project

bway was the final project (TCC) of the Computer Engineering degree at Universidade Santa Cecília,
2020, by Lucas Henrique dos Santos, Marcus Vinicius Alves Rodrigues dos Santos, Nícollas Frazão and
Pedro Marcos Gonçalves de Araujo Diegues Pinto. The code was written by Nícollas Frazão; the paper
([`docs/paper/`](docs/paper/), in Portuguese) is the team's.

v1 was a Laravel 7 app with AngularJS screens and a Python/Flask service that mapped the floor plan
and ran the A* search. It is kept exactly as submitted:

- tag [`v1`](https://github.com/NicollasFrazao/bway/tree/v1) — its README describes what it does,
  how to run it and its known limitations;
- branch [`legacy/v1`](https://github.com/NicollasFrazao/bway/tree/legacy/v1), the same commit.

## License

The code is under the [MIT License](LICENSE). The paper in [`docs/paper/`](docs/paper/) is the
team's work and is not covered by it.
