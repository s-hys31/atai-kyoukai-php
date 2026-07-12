# 公開API・互換性方針

最終更新: 2026-07-13

## 公開API

- `AtaiKyoukai\Definition`: Definition Providerを書くための型
- `AtaiKyoukai\Validation\DefinitionValidator`と`Diagnostic`: 定義の事前検証
- `AtaiKyoukai\Derivation\DerivationEngine`、`CoverageItem`、`CoverageTechnique`、`TestCase`、`TestCaseBuilder`: 導出結果のプログラム利用
- `AtaiKyoukai\Export`: 各Exporterと`Locale`
- `bin/atai-kyoukai`: CLI

`AtaiKyoukai\Derivation\Constraint`、Export内部の並び順・値整形helper、Console実装は内部APIです。

## v0.1の契約

- Factorの`baseline`を既定値とし、Contextの`baselines`は差分上書きとする。
- IDはASCII英数字で始まり、ASCII英数字、`.`、`_`、`-`だけを使用する。
- Coverage Itemのstable IDは`operation:context:factor:constraint:position`とする。
- localeは表示名だけを変え、stable IDとcanonical値を変えない。
- canonical JSONの破壊的変更時は`schemaVersion`を更新する。
- 業務上の期待結果と会社固有のテスト仕様書は公開APIに含めない。

`0.x`期間中は、必要な破壊的変更をminor versionで行う場合があります。`1.0.0`以降の破壊的変更はmajor versionで行い、deprecated APIには少なくとも1 minorの移行期間を設けます。

## 将来のImporter

OpenAPI等のImporterはDefinitionを構築する上流adapterとします。OpenAPI固有型をDerivationEngineやExporterへ持ち込まず、必要性が確認されるまでinterfaceやparser依存を先行実装しません。
