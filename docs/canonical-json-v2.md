# canonical JSON v2

canonical JSON v2は、Definitionから導出済みの設計をCI、差分、外部変換へ渡す機械可読成果物です。正式な契約は[`schema/canonical-v2.schema.json`](../schema/canonical-v2.schema.json)です。

- `elements`: データ型とrequest/database等のBinding
- `contexts`: 実効baseline
- `dimensions`: Projection、Domain、Partition、分析技法
- `coverageItems`: 対象値、所属区分、境界根拠、具体的Fixture、人が定義したExpectation
- `testCases`: 同一Fixtureを統合した実行候補

v2では`value`はProjectionの観測値、`fixture`はその値を実現する全DataElementです。これにより、たとえば観測値が「ID 38のDB行数=1」、Fixtureが「ID 37, 38, 39の行」と別々に表現されます。

objectキー、配列順、stable IDは決定論的です。runtimeはv2だけを生成します。v1 schemaは過去の成果物を読むために残しており、v2へ暗黙変換しません。
