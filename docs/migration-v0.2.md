# v0.1からv0.2への移行

v0.2は破壊的更新です。旧`Factor`と`Constraint`を機械的に名前変更するのではなく、何を観測して境界とするかを再確認してください。

| v0.1 | v0.2 |
|---|---|
| Factor | DataElement + Binding |
| Constraint | Projection + Domain + Partitions |
| Factorごとの導出 | CoverageDimensionごとの導出 |
| inputs | concrete fixture |
| BvaMode | BoundaryPolicy |

単一整数rangeなら、`Projection::identity()`、`IntegerDomain`、`OrderedPartitions::aroundAcceptedRange()`、`Materializer::assign()`へ移します。

文字列長やcollection件数は、元データと観測値を分離して`Projection::length()`または`Projection::count()`を使います。DBの複数行は`DataElement::dataset()`で表し、条件一致件数・存在・一意性などへ射影します。

canonical v1とv2は別契約です。利用側の変換処理は`schemaVersion`で分岐してください。
