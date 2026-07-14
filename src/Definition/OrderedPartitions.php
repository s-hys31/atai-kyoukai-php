<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final class OrderedPartitions
{
    /** @return non-empty-list<OrderedPartition> */
    public static function aroundAcceptedRange(Domain $domain, mixed $minimum, mixed $maximum): array
    {
        if (!$domain->ordered() || !$domain->contains($minimum) || !$domain->contains($maximum) || $domain->compare($minimum, $maximum) > 0) {
            throw new \InvalidArgumentException('Accepted range must be ordered and inside the domain.');
        }
        $partitions = [];
        $before = $domain->predecessor($minimum);
        if ($before !== null) { $partitions[] = new OrderedPartition('below', $domain->minimum(), $before, ['ja' => '下限未満', 'en' => 'Below range']); }
        $partitions[] = new OrderedPartition('accepted', $minimum, $maximum, ['ja' => '受付範囲', 'en' => 'Accepted range']);
        $after = $domain->successor($maximum);
        if ($after !== null) { $partitions[] = new OrderedPartition('above', $after, $domain->maximum(), ['ja' => '上限超過', 'en' => 'Above range']); }
        return $partitions;
    }
}
