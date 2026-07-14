# v0.2からv0.3への移行

## deriveの戻り値

`DerivationEngine::derive()`はCoverage Itemの配列ではなく`DerivationResult`を返します。

```php
$result = (new DerivationEngine())->derive($definition);
$items = $result->coverageItems;
$excluded = $result->exclusions;
```

Exporterには配列ではなく`DerivationResult`を渡してください。

## DB制約

DBの事前Fixtureへ適用する制約はDefinitionへ明示します。

```php
$definition = $definition
    ->withDatabaseConstraint(DatabaseConstraint::primaryKey('customers-pk', 'customers', ['id']))
    ->withDatabaseConstraint(DatabaseConstraint::unique('customers-email-uq', 'customers', ['email']));
```

制約は`Binding::database()`を持つdatasetだけへ宣言できます。DB制約違反を試すリクエスト入力には適用されません。

canonical JSONのruntime出力はv3です。利用側は`schemaVersion`で分岐してください。
