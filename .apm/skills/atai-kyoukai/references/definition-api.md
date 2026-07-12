# Definition API

Read the installed source when constructor details differ from this package version. Prefer named arguments in new definitions so reviews expose meaning.

## Definition skeleton

```php
final class CreateOrderDefinition implements DefinitionProvider
{
    public function provide(): Definition
    {
        return Definition::for(
            operation: new Operation('create-order', 'POST', '/orders'),
            bvaMode: BvaMode::ThreeValue,
        )
            ->withContext('standard-member')
            ->withFactor(Factor::integer(
                id: 'quantity',
                name: '注文数',
                source: FactorSource::requestBody('/quantity'),
                baseline: 3,
                constraints: [new IntegerRange('quantity-range', 1, 5)],
            ));
    }
}
```

Use stable ASCII kebab-case IDs for operations, contexts, factors, constraints, and partitions. Use localized display names for people.

## Factor and constraint selection

| Input kind | Factor factory | Typical constraints |
|---|---|---|
| Integer | `Factor::integer` | `IntegerRange`, `OrderedIntegerPartition`, `Required`, `Nullable` |
| Exact decimal | `Factor::decimal` | `DecimalRange`, `Required`, `Nullable` |
| Date | `Factor::date` | `DateRange`, `Required`, `Nullable` |
| Date-time | `Factor::dateTime` | `DateTimeRange`, `Required`, `Nullable` |
| String | `Factor::string` | `StringLength`, `StringPattern`, `Required`, `Nullable` |
| Collection | `Factor::collection` | `CollectionSize`, `UniqueItems`, `Required`, `Nullable` |
| Finite scalar set | `Factor::enum` | `EnumValues`, `Required`, `Nullable` |
| PHP backed enum | `Factor::backedEnum` | Allowed enum cases plus an invalid example |
| Boolean | `Factor::boolean` | `BooleanValues`, `Required`, `Nullable` |

Never use float for exact decimal constraints. Construct bounds and steps with `Decimal` and use string baselines.

For pattern, enum, collection uniqueness, and other non-numeric partitions, supply explicit valid and invalid examples. The library derives from declared examples; it does not synthesize arbitrary domain values.

## Factor sources

Use `FactorSource::requestBody`, `requestQuery`, `requestPath`, `requestHeader`, or `requestCookie` for HTTP inputs. Use `database`, `identity`, `clock`, `config`, or `external` for preconditions outside the request. Use `custom` only when an existing source kind cannot express the input.

Source locators describe where a test harness must apply an input; they do not perform I/O.

## Baselines and contexts

A baseline must satisfy the ordinary valid path and every applicable constraint. The engine varies one target Factor and fixes all other Factors to their active Context baselines.

Use Contexts for named business preconditions such as membership category. Override only values or complete constraint sets that genuinely differ. Do not duplicate entire definitions to express small contextual differences.

Choose `BvaMode::TwoValue` or `BvaMode::ThreeValue` from the confirmed test policy. Do not silently choose a mode solely to reduce case count.
