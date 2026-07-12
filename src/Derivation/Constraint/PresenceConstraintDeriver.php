<?php

declare(strict_types=1);

namespace AtaiKyoukai\Derivation\Constraint;

use AtaiKyoukai\Definition\MissingValue;
use AtaiKyoukai\Definition\Nullable;
use AtaiKyoukai\Definition\Partition;
use AtaiKyoukai\Definition\Required;

/** @internal */
final class PresenceConstraintDeriver
{
    /**
     * @param int|string|bool|list<int|string|bool> $baseline
     * @return list<DerivedPoint>
     */
    public function required(Required $required, int|string|bool|array $baseline): array
    {
        $missing = $required->required
            ? new Partition('missing-required', ['ja' => '必須項目不足', 'en' => 'Required value missing'])
            : new Partition('missing-optional', ['ja' => '任意項目なし', 'en' => 'Optional value missing']);
        return [
            new DerivedPoint('ep:present', $baseline, new Partition('present', ['ja' => '項目あり', 'en' => 'Present'])),
            new DerivedPoint('ep:missing', MissingValue::value(), $missing),
        ];
    }

    /**
     * @param int|string|bool|list<int|string|bool> $baseline
     * @return list<DerivedPoint>
     */
    public function nullable(Nullable $nullable, int|string|bool|array $baseline): array
    {
        $nullPartition = $nullable->allowed
            ? new Partition('null-allowed', ['ja' => 'null許可', 'en' => 'Null allowed'])
            : new Partition('null-forbidden', ['ja' => 'null不許可', 'en' => 'Null forbidden']);
        return [
            new DerivedPoint('ep:non-null', $baseline, new Partition('non-null', ['ja' => 'null以外', 'en' => 'Non-null'])),
            new DerivedPoint('ep:null', null, $nullPartition),
        ];
    }
}
