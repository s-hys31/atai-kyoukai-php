---
name: atai-kyoukai
description: Design deterministic boundary-value analysis (BVA) and equivalence-partitioning (EP) coverage with Atai Kyoukai PHP v0.3. Use when creating or reviewing a DefinitionProvider, modeling request or structured external-state data, declaring database fixture constraints, investigating excluded infeasible candidates, consuming DerivationResult, linting a definition, generating matrix/coverage/cases/canonical JSON v3/CSV/HTML artifacts, or comparing coverage and exclusions.
---

# Atai Kyoukai

Use the installed `atai-kyoukai/core` package to turn typed PHP definitions into reviewable Coverage Items and concrete Fixtures.

## Workflow

1. Inspect `composer.json`, autoloading, tests, and confirmed business rules.
2. Confirm the installed package version and executable. Use `php vendor/bin/atai-kyoukai` in a consumer and `php bin/atai-kyoukai` in this package.
3. Inspect a provider before executing it. Reject network, database, clock, randomness, secret, or environment access.
4. Model result-affecting raw data as `DataElement` plus `Binding`, including relevant DB datasets, identity, clock, configuration, or external state.
5. Define what is observed with a `Projection`; then declare its `Domain`, exhaustive non-overlapping `Partition`s, and BVA or EP technique. Read [definition-api.md](references/definition-api.md).
6. Add a declarative `Materializer` that creates a Fixture for every coverage value. Never perform external I/O.
7. For database-bound datasets, declare applicable primary key, UNIQUE, NOT NULL, foreign key, and CHECK constraints. Do not apply these constraints to request data that intentionally attempts a violating operation.
8. Add only expectations supplied by a human from a business specification. Do not infer outcomes.
9. Run `lint`. Treat baseline violations and a Dimension×Context with no feasible candidate as errors; review partial exclusions rather than editing generated output.
10. Select an artifact using [artifacts.md](references/artifacts.md), then report the command, modeling assumptions, feasible item count, and exclusion count.

## Commands

Quote provider arguments so namespace backslashes reach PHP unchanged.

```bash
php vendor/bin/atai-kyoukai lint '--provider=App\Tests\Boundary\CreateOrderDefinition'
php vendor/bin/atai-kyoukai matrix '--provider=App\Tests\Boundary\CreateOrderDefinition'
php vendor/bin/atai-kyoukai coverage '--provider=App\Tests\Boundary\CreateOrderDefinition'
php vendor/bin/atai-kyoukai cases '--provider=App\Tests\Boundary\CreateOrderDefinition'
php vendor/bin/atai-kyoukai derive '--provider=App\Tests\Boundary\CreateOrderDefinition'
php vendor/bin/atai-kyoukai csv '--provider=App\Tests\Boundary\CreateOrderDefinition'
php vendor/bin/atai-kyoukai html '--provider=App\Tests\Boundary\CreateOrderDefinition' > report.html
php vendor/bin/atai-kyoukai diff \
  '--provider=App\Tests\Boundary\CurrentDefinition' \
  '--against-provider=App\Tests\Boundary\PreviousDefinition'
```

Use `--locale=en` only for English presentation. Locale must not change stable IDs or derived values.

## Guardrails

- Treat an external dataset as raw data, not as an ordered scalar. Project it to count, filtered count, existence, uniqueness, or another explicit property before choosing BVA or EP.
- Use BVA only for an ordered Domain with meaningful predecessor and successor values. Use EP for classifications without meaningful adjacency.
- Do not derive a Cartesian product or claim pairwise coverage. Dimensions are varied independently; identical Fixtures may be merged.
- Do not invent HTTP statuses, responses, DB effects, or company-specific specification columns.
- Do not infer a complete Definition from OpenAPI. OpenAPI import is not implemented.
- Do not hand-edit generated output to hide a Definition problem.
- Do not silently discard exclusions. Preserve their candidate IDs and constraint violations for review.
- Treat canonical JSON v3 stable IDs as integration contracts and labels as presentation. Keep v1 and v2 as historical read-only contracts.
