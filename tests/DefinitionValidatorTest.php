<?php

declare(strict_types=1);

namespace AtaiKyoukai\Tests;

use AtaiKyoukai\Definition\OrderedPartition;
use AtaiKyoukai\Validation\DefinitionValidator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DefinitionValidatorTest extends TestCase
{
    #[Test]
    public function reports_a_gap_between_ordered_partitions(): void
    {
        $definition = DefinitionFactory::partitions([OrderedPartition::closed('low', 0, 4), OrderedPartition::closed('high', 6, 10)]);
        self::assertContains('partition.coverage', array_column((new DefinitionValidator())->validate($definition), 'code'));
    }

    #[Test]
    public function reports_an_overlap_between_ordered_partitions(): void
    {
        $definition = DefinitionFactory::partitions([OrderedPartition::closed('low', 0, 5), OrderedPartition::closed('high', 5, 10)]);
        self::assertContains('partition.coverage', array_column((new DefinitionValidator())->validate($definition), 'code'));
    }
}
