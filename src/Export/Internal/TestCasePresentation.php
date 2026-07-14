<?php

declare(strict_types=1);

namespace AtaiKyoukai\Export\Internal;

use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Definition\Expectation;
use AtaiKyoukai\Derivation\CoverageItem;
use AtaiKyoukai\Derivation\TestCase;
use AtaiKyoukai\Export\Locale;
use AtaiKyoukai\Export\ValueFormatter;

/** @internal */
final class TestCasePresentation
{
    /** @return array{string, string} */
    public function splitFixture(Definition $definition, TestCase $case, Locale $locale): array
    {
        $requests = []; $preconditions = []; $formatter = new ValueFormatter();
        foreach ($definition->elements as $element) {
            $name = $locale === Locale::Japanese ? $element->name : $element->id;
            $value = array_key_exists($element->id, $case->fixture) ? $formatter->format($case->fixture[$element->id], $locale) : ($locale === Locale::Japanese ? '項目なし' : 'Missing');
            $entry = $name . '=' . $value;
            if (str_starts_with($element->binding->kind->value, 'request.')) { $requests[] = $entry; }
            else { $preconditions[] = $entry; }
        }
        return [$requests === [] ? '—' : implode(', ', $requests), $preconditions === [] ? '—' : implode(', ', $preconditions)];
    }

    public function reason(CoverageItem $item, Locale $locale): string
    {
        if ($item->origins === []) { return ($locale === Locale::Japanese ? '同値区分: ' : 'Partition: ') . $item->partitionId; }
        $reasons = [];
        foreach ($item->origins as $origin) {
            $relative = $locale === Locale::Japanese
                ? ['before' => '直前', 'on' => '境界値', 'after' => '直後'][$origin->relativePosition]
                : ['before' => 'before', 'on' => 'boundary', 'after' => 'after'][$origin->relativePosition];
            $side = $locale === Locale::Japanese ? ($origin->side === 'minimum' ? '最小' : '最大') : $origin->side;
            $reasons[] = "{$origin->partitionId}:{$side}:{$relative}";
        }
        return implode(' / ', array_unique($reasons));
    }

    /** @param list<Expectation> $expectations */
    public function expectations(array $expectations, Locale $locale): string
    {
        if ($expectations === []) { return '—'; }
        $formatter = new ValueFormatter();
        return implode(' / ', array_map(static fn (Expectation $expectation): string =>
            $expectation->id . ':' . $expectation->observable->kind . ':' . $expectation->observable->locator . ' ' . $expectation->matcher->value
            . ($expectation->matcher->value === 'absent' ? '' : ' ' . $formatter->format($expectation->expected, $locale))
            . ($expectation->description === null ? '' : ' (' . $expectation->description . ')'), $expectations));
    }
}
