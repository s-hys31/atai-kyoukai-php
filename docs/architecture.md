# アーキテクチャ

Atai Kyoukaiは、定義、検証、導出、表示を一方向に流す構成です。

```text
Definition Provider
        │
        ▼
Definition ──▶ Validation
        │
        ▼
Constraint Derivers ──▶ Coverage Items ──▶ Test Cases
                                               │
                                               ▼
                                  JSON / Markdown / CSV / HTML
```

## 責務

- `Definition`: Operation、Context、Factor、Constraintからなる利用者向けの型付きAPI
- `Validation`: 導出前に定義の矛盾や不足を検出
- `Derivation`: 制約種別ごとの規則を機能単位に配置し、Coverage Itemを生成
- `TestCaseBuilder`: 同一Contextで入力が完全に一致するCoverage Itemだけを統合
- `Export`: 導出結果を変更せず、用途別の表現へ変換
- `Console`: Providerの読み込みと各処理の調停

Definitionとcanonical JSONのstable IDは言語非依存です。日本語・英語の切り替えはExport層だけで行います。

## 拡張境界

OpenAPIなど外部形式を将来取り込む場合は、導出コアを変更せずDefinitionを生成する上流adapterとして追加します。会社固有のテスト仕様書が必要な場合は、canonical JSONを入力とする外部変換、または独立したExporterとして実装します。

## 内部構造

制約の導出規則は`src/Derivation/Constraint`にコロケートしています。`DerivationEngine`は制約の振り分け、入力の組み立て、stable IDの付与だけを担当します。内部クラスには`@internal`を付け、公開APIの互換性対象から除外しています。
