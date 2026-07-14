# アーキテクチャ

```text
DataElement ─▶ Projection ─▶ Domain + Partitions ─▶ CoverageDimension
                                                        │
                                                        ▼
Context baseline ─▶ Materializer ─▶ Coverage Item ─▶ Test Case ─▶ Exporters
```

`Projection`が「何の境界を調べるか」を、`Domain`が順序・最小単位・端を、`Partition`が同じ扱いとなる区分を定義します。DerivationはProjectionの元データがHTTPかDBかを区別しません。

Materializerは対象Projection値を実現するFixtureを作ります。生成後にProjectionを再評価し、狙った値にならないDefinitionはlintで不成立とします。外部I/Oは一切行いません。

Coverage Dimensionごとに独立して値を動かすEach Choice方式です。Test Case BuilderはFixtureが完全一致する項目だけを統合し、直積を作りません。

Expectationは人が業務仕様から任意に定義します。構造化されたobservable/matcher/expectedと、説明・仕様参照を保持できますが、Derivationは期待結果を推測しません。

OpenAPI importerや会社固有Exporterはコアの上流・下流adapterとして追加できます。コアのDefinitionとcanonical形式へ外部形式の型を漏らさない方針です。
