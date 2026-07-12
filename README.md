# Atai Kyoukai（値境界）

Web APIや外部状態の入力制約から、境界値分析（BVA）と同値分割（EP）のテスト入力を決定論的に導出するPHP 8.4以上向けライブラリです。

入力因子を一つずつ変化させ、ほかの因子をContextの基準値へ固定します。組み合わせテストや直積生成は行いません。

## 主な機能

- integer、exact decimal、date、datetime、string lengthの2-value／3-value BVA
- string pattern、必須性、null許可、collection一意性、enum、booleanのEP
- collection件数と順序付きinteger partition
- Factorの基準値と、Contextごとの差分上書き・表示名・制約上書き
- 同じ入力で満たせるCoverage Itemを一つのTest Caseへ統合
- canonical JSON、Markdown、CSV、静的HTML
- 定義のlintとCoverage Item差分
- 日本語表示（既定）と英語表示

## 対象外

- 組み合わせテストと全因子の直積
- APIやDBへのテスト実行
- 業務上の期待結果の推測
- 会社固有形式のテストケース仕様書
- OpenAPI取り込み

会社固有の仕様書が必要な場合は、canonical JSONまたはCSVを組織側で変換してください。

## インストール

Packagistには登録せず、GitHubリポジトリからComposerで導入します。利用側の`composer.json`へVCSリポジトリを登録してください。

```json
{
  "repositories": [
    {
      "type": "vcs",
      "url": "https://github.com/s-hys31/atai-kyoukai-php"
    }
  ],
  "require-dev": {
    "atai-kyoukai/core": "^0.1"
  }
}
```

その後、次を実行します。

```bash
composer update atai-kyoukai/core
```

### AIエージェント向けスキル

このリポジトリは[Agent Package Manager（APM）](https://microsoft.github.io/apm/)向けの`atai-kyoukai`スキルも含みます。APMを導入済みのプロジェクトでは次のコマンドでインストールできます。

```bash
apm install s-hys31/atai-kyoukai-php --skill atai-kyoukai
```

Definition Providerの作成・レビュー、制約のモデリング、lint、目的に合う成果物の生成をCodex、Claude Code、GitHub Copilotなどから一貫した手順で扱うためのスキルです。PHPライブラリ本体は別途Composerで導入してください。

開発中のチェックアウトでは次を実行します。

```bash
composer install
```

## 最小例

利用アプリケーション側に`DefinitionProvider`を実装します。

```php
<?php

namespace App\Tests\Boundary;

use AtaiKyoukai\Definition\BvaMode;
use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Definition\DefinitionProvider;
use AtaiKyoukai\Definition\Factor;
use AtaiKyoukai\Definition\FactorSource;
use AtaiKyoukai\Definition\IntegerRange;
use AtaiKyoukai\Definition\Operation;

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

このrangeから3-value BVAでは`0, 1, 2, 4, 5, 6`を導出します。

Definition Providerには信頼できるPHPコードだけを指定してください。DB、HTTP、現在時刻、乱数、環境変数へアクセスせず、決定論的な設計情報を返すようにします。

## CLI

```bash
php vendor/bin/atai-kyoukai lint '--provider=App\Tests\Boundary\CreateOrderDefinition'
php vendor/bin/atai-kyoukai derive '--provider=App\Tests\Boundary\CreateOrderDefinition'
php vendor/bin/atai-kyoukai matrix '--provider=App\Tests\Boundary\CreateOrderDefinition'
php vendor/bin/atai-kyoukai cases '--provider=App\Tests\Boundary\CreateOrderDefinition'
php vendor/bin/atai-kyoukai coverage '--provider=App\Tests\Boundary\CreateOrderDefinition'
php vendor/bin/atai-kyoukai csv '--provider=App\Tests\Boundary\CreateOrderDefinition'
php vendor/bin/atai-kyoukai html '--provider=App\Tests\Boundary\CreateOrderDefinition' > report.html
php vendor/bin/atai-kyoukai diff \
  '--provider=App\Tests\Boundary\CurrentDefinition' \
  '--against-provider=App\Tests\Boundary\PreviousDefinition'
```

`--locale=en`で英語表示へ切り替えられます。localeは表示だけに影響し、stable IDと導出結果は変わりません。

### 成果物の使い分け

- `matrix`: 境界や区分の網羅状況を視覚的に確認する表
- `coverage`: 何を確認すべきかを示すCoverage Item一覧
- `cases`: 実際に投入する入力を示すTest Case一覧
- `derive`: 他システムで加工するためのcanonical JSON
- `csv`: 表計算ソフトや組織固有フォーマットへ渡すデータ
- `html`: 共有しやすい単一ファイルの閲覧用レポート
- `diff`: 2つのDefinitionから導出したCoverage Itemの追加・削除・変更

Coverage Itemは設計上の確認要求、Test Caseはそれを満たす具体的な入力です。複数のCoverage Itemが同じ入力になる場合は一つのTest Caseへ統合されます。

## 品質チェック

```bash
composer validate --strict
composer check
```

## Dev Container

`.devcontainer/devcontainer.json`を用意しています。VS CodeのDev Containersで「Reopen in Container」を選ぶか、GitHub Codespacesから開くと、PHP 8.4、Composer、Git、必要なPHP拡張を含む環境が起動します。

初回作成時に`composer install --no-interaction --prefer-dist`と`composer validate --strict`を自動実行します。環境起動後の全検査は次のコマンドです。

```bash
composer check
```

CLI実行時の不要な接続待ちを避けるため、Xdebugは既定で無効です。必要な作業でだけ`XDEBUG_MODE=debug`を指定してください。

## ドキュメント

- [平易な利用ガイド](docs/easy-guide.md)
- [canonical JSON v1](docs/canonical-json-v1.md)
- [公開APIと互換性方針](docs/public-api-policy.md)
- [アーキテクチャ](docs/architecture.md)
- [Contribution Policy](CONTRIBUTING.md)
- [セキュリティポリシー](SECURITY.md)

## 制限

- Decimalはscale 0〜12かつPHP intで安全に表現できる範囲です。
- DateTimeの最小粒度は1秒です。
- Collection要素はscalar値に限定しています。

## License

[MIT License](LICENSE)
