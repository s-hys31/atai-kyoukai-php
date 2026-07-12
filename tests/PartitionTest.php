<?php

declare(strict_types=1);

namespace AtaiKyoukai\Tests;

use AtaiKyoukai\Definition\OrderedIntegerPartition;
use AtaiKyoukai\Definition\Partition;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PartitionTest extends TestCase
{
    #[Test]
    public function it_falls_back_to_the_stable_id_when_a_locale_label_is_missing(): void
    {
        $partition = new Partition('insufficient', ['ja' => 'ポイント不足']);

        self::assertSame('ポイント不足', $partition->label('ja'));
        self::assertSame('insufficient', $partition->label('en'));
    }

    #[Test]
    public function existing_string_partition_arguments_remain_supported(): void
    {
        $constraint = OrderedIntegerPartition::at('state', 100, 'lower', 'upper');

        self::assertSame('lower', $constraint->lowerPartition->id);
        self::assertSame('upper', $constraint->upperPartition->id);
    }
}
