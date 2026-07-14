# Atai Kyoukai（値境界）

Web APIや外部状態を含むテスト条件から、境界値分析（BVA）と同値分割（EP）のCoverage Itemと具体的なFixtureを決定論的に作るPHP 8.4以上向けライブラリです。

## v0.2の考え方

境界は「HTTPパラメーターの値」に限りません。次の順で、観測したい性質を明示します。

`DataElement → Projection → Domain → Partition → CoverageDimension → Materializer`

- `DataElement`: リクエスト、DB行、時刻、設定など、結果へ影響するデータ
- `Projection`: 文字数、件数、条件一致件数、存在、一意性、線形式など、データから観測する値
- `Domain`: 観測値が取り得る範囲と離散的な隣接関係
- `Partition`: 同じ扱いになる区分。BVAでは順序付き区分を使う
- `Materializer`: 観測値を実現する具体的なFixtureを宣言的に生成する方法

たとえば「DBの複数行からID 38だけを取得する」は、DBを直接操作する機能ではありません。顧客行のdatasetを入力要素とし、`id = 38`の`filteredCount`をProjectionとして定義します。生成FixtureにはID 37と39の妨害行も残せるため、フィルタ条件を具体的に確認できます。

## 主な機能

- ISTQB CTFL v4の2-value／3-value BVAに沿った、順序付き区分の境界導出
- integer、exact decimal、date、datetimeの明示的Domain
- identity、string length、list count、filtered count、exists、unique、presence、pattern、整数線形式のProjection
- request、database、identity、clock、config、externalなどのBinding
- 宣言的Fixture生成と、主キー・UNIQUE・NOT NULL・外部キー・CHECKによるDB Fixture成立性の検査。DB、HTTP、時計へのI/Oは行わない
- 人が指定したExpectationの保持。期待結果は推測しない
- Coverage matrix、Coverage Item一覧、Test Case一覧、canonical JSON v2、CSV、静的HTML、diff
- 日本語表示（既定）と英語表示

各Coverage Dimensionを独立に変化させるEach Choice方式であり、直積・pairwise・組み合わせ網羅は行いません。同一FixtureになるCoverage Itemだけを一つのTest Caseへ統合します。

## 対象外

- APIやDBへのテスト実行
- 業務上の期待結果の推測
- 会社固有形式のテスト仕様書
- OpenAPI取り込み

OpenAPI連携を将来追加する場合も、OpenAPI固有型をコアへ入れず、`Definition`を組み立てる上流adapterとして接続します。

## インストール

Packagistには登録せずGitHubをComposer VCS repositoryとして使います。

```json
{
  "repositories": [
    { "type": "vcs", "url": "https://github.com/s-hys31/atai-kyoukai-php" }
  ],
  "require-dev": { "atai-kyoukai/core": "^0.2" }
}
```

```bash
composer update atai-kyoukai/core
```

## 最小例

```php
<?php

namespace App\Tests\Boundary;

use AtaiKyoukai\Definition\AnalysisTechnique;
use AtaiKyoukai\Definition\Binding;
use AtaiKyoukai\Definition\Context;
use AtaiKyoukai\Definition\CoverageDimension;
use AtaiKyoukai\Definition\DataElement;
use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Definition\DefinitionProvider;
use AtaiKyoukai\Definition\IntegerDomain;
use AtaiKyoukai\Definition\Materializer;
use AtaiKyoukai\Definition\Operation;
use AtaiKyoukai\Definition\OrderedPartitions;
use AtaiKyoukai\Definition\Projection;

final class CreateOrderDefinition implements DefinitionProvider
{
    public function provide(): Definition
    {
        $domain = IntegerDomain::between(0, 10);

        return Definition::for(new Operation('create-order', 'POST', '/orders'))
            ->withElement(DataElement::integer('quantity', '注文数', Binding::requestBody('/quantity'), 3))
            ->withDimension(new CoverageDimension(
                'quantity-range',
                '注文数の受付範囲',
                Projection::identity('quantity'),
                $domain,
                AnalysisTechnique::BoundaryValueAnalysis,
                OrderedPartitions::aroundAcceptedRange($domain, 1, 5),
                Materializer::assign('quantity'),
            ))
            ->withContext(Context::named('standard-member', labels: ['ja' => '通常会員']));
    }
}
```

3-value BVAでは、Domainと各Partitionの境界、およびその直前・直後を重複排除して導出します。Domainは「隣の値」が何かを決めるため、省略できません。

実行可能な構造化データ例は[`src/Examples/AllFactorsDefinition.php`](src/Examples/AllFactorsDefinition.php)にあります。

## CLI

```bash
php vendor/bin/atai-kyoukai lint '--provider=App\Tests\Boundary\CreateOrderDefinition'
php vendor/bin/atai-kyoukai matrix '--provider=App\Tests\Boundary\CreateOrderDefinition'
php vendor/bin/atai-kyoukai coverage '--provider=App\Tests\Boundary\CreateOrderDefinition'
php vendor/bin/atai-kyoukai cases '--provider=App\Tests\Boundary\CreateOrderDefinition'
php vendor/bin/atai-kyoukai derive '--provider=App\Tests\Boundary\CreateOrderDefinition'
php vendor/bin/atai-kyoukai csv '--provider=App\Tests\Boundary\CreateOrderDefinition'
php vendor/bin/atai-kyoukai html '--provider=App\Tests\Boundary\CreateOrderDefinition' > report.html
php vendor/bin/atai-kyoukai diff \
  '--provider=App\Tests\Boundary\CurrentDefinition' \
  '--against-provider=App\Tests\Boundary\PreviousDefinition'
```

`matrix`は網羅状況、`coverage`は確認要求、`cases`は投入する具体的Fixtureを見る成果物です。`--locale=en`は表示だけを切り替え、stable IDや導出結果へ影響しません。

Definition Providerには信頼できるコードだけを指定し、I/O、現在時刻、乱数、環境変数に依存しないデータを返してください。

### DB制約

DBの事前Fixtureに制約がある場合はDefinitionへ宣言します。制約違反候補はテストケースから除外され、`lint`、matrix、coverage、canonical JSONで理由を確認できます。

```php
use AtaiKyoukai\Definition\DatabaseConstraint;

$definition = $definition
    ->withDatabaseConstraint(DatabaseConstraint::primaryKey('customers-pk', 'customers', ['id']))
    ->withDatabaseConstraint(DatabaseConstraint::notNull('customers-name-nn', 'customers', ['name']));
```

一部候補の除外は有効な定義として扱い、ある分析軸とContextの全候補が除外された場合は`lint`を失敗させます。

## 品質チェック

```bash
composer validate --strict
composer check
```

## ドキュメント

- [平易な利用ガイド](docs/easy-guide.md)
- [canonical JSON v2](docs/canonical-json-v2.md)
- [canonical JSON v3](docs/canonical-json-v3.md)
- [v0.2からv0.3への移行](docs/migration-v0.3.md)
- [v0.1からv0.2への移行](docs/migration-v0.2.md)
- [公開APIと互換性方針](docs/public-api-policy.md)
- [アーキテクチャ](docs/architecture.md)
- [canonical JSON v1（履歴資料）](docs/canonical-json-v1.md)

## License

[MIT License](LICENSE)
