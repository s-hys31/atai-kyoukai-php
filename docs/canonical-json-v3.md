# canonical JSON v3

canonical JSON v3は、DB制約を考慮した導出結果をCI、差分、外部変換へ渡す機械可読成果物です。正式な契約は[`schema/canonical-v3.schema.json`](../schema/canonical-v3.schema.json)です。

v2の内容に加えて次を保持します。

- `databaseConstraints`: Definitionへ宣言した主キー、UNIQUE、NOT NULL、外部キー、CHECK
- `exclusions`: DB制約によりテストケース化しなかった候補と違反理由

`coverageItems`と`testCases`には成立するFixtureだけが入ります。除外候補にも生成予定だったstable IDを保持するため、制約変更による成立・除外の遷移を追跡できます。

runtimeはv3だけを生成します。v1とv2のschema・文書は過去の成果物を読むために残し、暗黙変換しません。
