---
name: atai-kyoukai
description: Design deterministic boundary-value analysis (BVA) and equivalence-partitioning (EP) inputs with the Atai Kyoukai PHP package. Use when an AI agent needs to create or review a DefinitionProvider, model API or external-state factors and constraints, lint a definition, generate matrix/coverage/cases/JSON/CSV/HTML artifacts, or compare coverage between two definitions.
---

# Atai Kyoukai

Use the installed `atai-kyoukai/core` package to turn typed PHP definitions into reviewable boundary-test inputs. Keep business expectations and test execution outside this workflow.

## Workflow

1. Locate the consumer project's `composer.json`, Composer autoload rules, existing tests, and business constraints. Reuse its namespace and test layout.
2. Confirm that `atai-kyoukai/core` is installed and locate the executable. Prefer `php vendor/bin/atai-kyoukai` in a consumer project and `php bin/atai-kyoukai` only in this package's own checkout.
3. Before executing a Definition Provider, inspect its code. Do not execute untrusted providers or providers that access the network, database, clock, randomness, secrets, or environment-dependent state.
4. Create or update a class implementing `AtaiKyoukai\Definition\DefinitionProvider`. Return only deterministic design data from `provide()`.
5. Model every result-affecting input as a Factor, including request values and relevant DB, identity, clock, configuration, or external-service state. Give every Factor a valid baseline.
6. Add only constraints supported by the installed package. Read [definition-api.md](references/definition-api.md) when choosing Factor, source, constraint, or Context APIs.
7. Run `lint` before generating artifacts. Resolve every diagnostic in the definition rather than editing generated output.
8. Generate the artifact that matches the user's purpose. Read [artifacts.md](references/artifacts.md) when the choice is unclear.
9. Report the command, output path if any, and important modeling assumptions. Explain that generated invalid inputs do not imply a particular HTTP status or business outcome.

## Commands

Quote provider arguments so namespace backslashes reach PHP unchanged.

```bash
php vendor/bin/atai-kyoukai lint '--provider=App\Tests\Boundary\CreateOrderDefinition'
php vendor/bin/atai-kyoukai matrix '--provider=App\Tests\Boundary\CreateOrderDefinition'
php vendor/bin/atai-kyoukai cases '--provider=App\Tests\Boundary\CreateOrderDefinition'
php vendor/bin/atai-kyoukai coverage '--provider=App\Tests\Boundary\CreateOrderDefinition'
php vendor/bin/atai-kyoukai derive '--provider=App\Tests\Boundary\CreateOrderDefinition'
php vendor/bin/atai-kyoukai csv '--provider=App\Tests\Boundary\CreateOrderDefinition'
php vendor/bin/atai-kyoukai html '--provider=App\Tests\Boundary\CreateOrderDefinition' > report.html
php vendor/bin/atai-kyoukai diff \
  '--provider=App\Tests\Boundary\CurrentDefinition' \
  '--against-provider=App\Tests\Boundary\PreviousDefinition'
```

Add `--locale=en` only when English presentation is requested. Locale does not alter stable IDs or derived values.

## Guardrails

- Do not derive a Cartesian product or claim pairwise/combinatorial coverage. Atai Kyoukai varies one Factor while holding the others at Context baselines.
- Do not invent expected responses, status codes, DB effects, or company-specific test-specification columns. Ask the user to supply business expectations or transform canonical JSON/CSV downstream.
- Do not infer constraints from OpenAPI. OpenAPI import is not currently supported; author a typed PHP Definition from confirmed requirements.
- Do not hand-edit generated matrix, coverage, case, JSON, CSV, or HTML output to conceal a definition problem.
- Do not overwrite an existing report without confirming that the path is disposable.
- Treat canonical JSON stable IDs as integration contracts and human-readable labels as presentation.
