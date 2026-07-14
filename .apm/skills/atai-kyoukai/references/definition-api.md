# Definition API v0.3

Read installed source if signatures differ. Use stable ASCII IDs and localized labels.

## Skeleton

```php
$domain = IntegerDomain::between(0, 10);

return Definition::for(new Operation('create-order', 'POST', '/orders'))
    ->withElement(DataElement::integer(
        'quantity', '注文数', Binding::requestBody('/quantity'), 3,
    ))
    ->withDimension(new CoverageDimension(
        'quantity-range',
        '注文数の受付範囲',
        Projection::identity('quantity'),
        $domain,
        AnalysisTechnique::BoundaryValueAnalysis,
        OrderedPartitions::aroundAcceptedRange($domain, 1, 5),
        Materializer::assign('quantity'),
    ))
    ->withContext(Context::named('standard-member'));
```

`DerivationEngine::derive()` returns a result object:

```php
$result = (new DerivationEngine())->derive($definition);
$items = $result->coverageItems;
$excluded = $result->exclusions;
```

Pass `DerivationResult` directly to exporters. Do not pass `$items` as in v0.2.

## Model selection

| Raw data | Projection | Typical technique/materializer |
|---|---|---|
| integer | `identity` | BVA / `assign` |
| string | `length` | BVA / `stringLength` |
| list | `count` | BVA / `listCount` |
| dataset | `filteredCount` | BVA / `filteredCount` |
| dataset | `exists` | EP / explicit `examples` |
| list | `unique` | EP / explicit `examples` |
| optional element | `present` or `nonNull` | EP / explicit `examples` |
| string | `matchesPattern` | EP / explicit `examples` |
| integer relation | `add` / `subtract` | BVA / `solveLinear` |

Use `IntegerDomain`, `DecimalDomain`, `DateDomain`, or `DateTimeDomain` for ordered values. Use `FiniteDomain` with `EquivalencePartition` and explicit `Representative`s for classification. Never use float for exact decimal values.

`OrderedPartitions::aroundAcceptedRange()` safely creates below/accepted/above partitions inside a bounded or unbounded Domain. For custom ordered partitions, cover the Domain exactly once without gaps or overlaps.

## Bindings and Fixtures

Use request Binding factories for HTTP inputs. Use database, identity, clock, config, external, or custom for preconditions. A Binding locator tells a test harness where to apply a value; it performs no I/O.

A Context baseline must be inside every applicable Domain and Partition. A Materializer must reproduce each target when its Projection is re-evaluated; `lint` checks this.

For dataset filtering, define a typed `Predicate`, a matching `RecordTemplate`, and optional distractor templates. Include distractors when they are important to proving the filter rather than only the row count.

## Database Fixture constraints

Declare constraints only on `DataType::Dataset` elements using `Binding::database()`:

```php
$definition = $definition
    ->withDatabaseConstraint(DatabaseConstraint::primaryKey(
        'customers-pk', 'customers', ['id'],
    ))
    ->withDatabaseConstraint(DatabaseConstraint::unique(
        'customers-email-uq', 'customers', ['tenant_id', 'email'],
    ))
    ->withDatabaseConstraint(DatabaseConstraint::notNull(
        'customers-name-nn', 'customers', ['name'],
    ))
    ->withDatabaseConstraint(DatabaseConstraint::foreignKey(
        'orders-customer-fk', 'orders', ['customer_id'], 'customers', ['id'],
    ))
    ->withDatabaseConstraint(DatabaseConstraint::check(
        'orders-quantity-check',
        'orders',
        Predicate::greaterThan(Operand::field('quantity'), Operand::literal(0)),
    ));
```

- Primary and UNIQUE keys support multiple fields.
- UNIQUE treats NULL values as distinct by default; pass `nullsDistinct: false` when required.
- Foreign keys use MATCH SIMPLE behavior: a child key containing NULL is not checked.
- A foreign key must reference a declared primary or UNIQUE key with the same field list.
- CHECK uses deterministic Fixture predicate semantics, not database-specific SQL three-valued logic.
- A Context baseline violation makes the Definition invalid. A derived violation becomes an `ExcludedCoverageItem` and never becomes a Test Case.
- If every candidate for an applicable Dimension×Context is excluded, `lint` fails with `dimension.no_feasible_candidate`.

## Expectations

Attach `ExpectationRule`s to partition IDs only when a human supplies the expected business outcome. Use `Observable`, `ExpectationMatcher`, expected value, optional prose, and a specification reference. Leave expectations empty when requirements are unknown.
