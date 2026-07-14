# canonical JSON v1（履歴資料）

> v0.2 runtimeはv2だけを生成します。この文書とschemaはv0.1成果物を解釈するために残しています。

canonical JSONは、人が直接保守するDefinitionではなく、再現性確認、CI成果物、差分、外部変換のための安定した導出結果です。正式な機械可読契約は[`schema/canonical-v1.schema.json`](../schema/canonical-v1.schema.json)です。

## トップレベル

- `schemaVersion`: 文字列`"1"`
- `operation`: `id`、大文字の`method`、`/`から始まる`path`
- `bvaMode`: `2-value`または`3-value`
- `contexts`: ID、locale別表示名、説明、実効基準値
- `factors`: ID、表示名、型、入力元の種別とlocator
- `coverageItems`: stable ID順のCoverage Item配列

## Coverage Item

- `id`: `operation:context:factor:constraint:position`形式のstable ID
- `contextId`、`factorId`、`constraintId`: Definition上のID
- `position`: `lower:-1`、`ep:valid`などの導出位置
- `technique`: `BVA`または`EP`
- `partition`: 言語非依存の所属区分ID
- `value`: 対象Factorへ設定する値
- `inputs`: ほかのFactorを基準値へ固定した入力一式

業務上の期待結果は含めません。

## 値の表現

- integer、boolean、string、null: 対応するJSON値
- Decimal: 桁数を保存した文字列
- date、datetime: ISO 8601文字列
- collection: scalar値のJSON配列
- missing: `value`を`{"kind":"missing"}`とし、対象Factorを`inputs`から除く

objectのキー順とCoverage Item順を決定論的に固定します。Exporterのgolden testに加え、生成結果をDraft 2020-12 schemaへ実際に通す契約テストを実行します。
