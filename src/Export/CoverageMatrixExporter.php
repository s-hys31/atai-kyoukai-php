<?php

declare(strict_types=1);

namespace AtaiKyoukai\Export;

use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Definition\FactorDefinition;
use AtaiKyoukai\Derivation\CoverageItem;
use AtaiKyoukai\Derivation\CoverageTechnique;
use AtaiKyoukai\Export\Internal\MarkdownTableCell;

final class CoverageMatrixExporter
{
    /** @param list<CoverageItem> $items */
    public function export(Definition $definition, array $items, Locale $locale = Locale::Japanese): string
    {
        $items = (new CoverageItemOrder())->sort($definition, $items);
        $formatter = new ValueFormatter();
        $labels = $this->labels($locale);
        $output = "| {$labels['context']} | {$labels['factor']} | {$labels['constraint']} | {$labels['source']} | {$labels['lowerBefore']} | {$labels['lower']} | {$labels['lowerAfter']} | {$labels['baseline']} | {$labels['upperBefore']} | {$labels['upper']} | {$labels['upperAfter']} | {$labels['validExample']} | {$labels['invalidExample']} |\n";
        $output .= "|---|---|---|---|---|---|---|---|---|---|---|---|---|\n";

        /** @var array<string, array<string, CoverageItem>> $groups */
        $groups = [];
        foreach ($items as $item) {
            $groups[$item->contextId . ':' . $item->factorId . ':' . $item->constraintId][$item->position] = $item;
        }

        foreach ($groups as $positions) {
            $first = reset($positions);
            if (!$first instanceof CoverageItem) {
                continue;
            }
            $factor = $definition->factors[$first->factorId];
            $baseline = $definition->baselinesFor($definition->contexts[$first->contextId])[$first->factorId];
            $isSingleBoundary = isset($positions['boundary:0']);
            $isEquivalencePartition = $first->technique === CoverageTechnique::EquivalencePartitioning;
            $values = $isEquivalencePartition
                ? ['—', '—', '—', $formatter->format($baseline, $locale), '—', '—', '—', $this->epValues($positions, false, $locale), $this->epValues($positions, true, $locale)]
                : ($isSingleBoundary
                ? [
                    $this->value($positions, 'boundary:-1', $locale),
                    $this->value($positions, 'boundary:0', $locale),
                    $this->value($positions, 'boundary:+1', $locale),
                    $formatter->format($baseline, $locale),
                    '—', '—', '—',
                    '—', '—',
                ]
                : [
                    $this->value($positions, 'lower:-1', $locale),
                    $this->value($positions, 'lower:0', $locale),
                    $this->value($positions, 'lower:+1', $locale),
                    $formatter->format($baseline, $locale),
                    $this->value($positions, 'upper:-1', $locale),
                    $this->value($positions, 'upper:0', $locale),
                    $this->value($positions, 'upper:+1', $locale),
                    '—', '—',
                ]);

            $factorName = $locale === Locale::Japanese ? $factor->name : $factor->id;
            $source = $this->source($factor, $locale);
            $contextName = $definition->contexts[$first->contextId]->label($locale->value);
            $cells = [$contextName, $factorName, $first->constraintId, $source, ...$values];
            $output .= '| ' . implode(' | ', array_map(MarkdownTableCell::escape(...), $cells)) . " |\n";
        }
        return $output;
    }

    /** @param array<string, CoverageItem> $positions */
    private function value(array $positions, string $position, Locale $locale): string
    {
        return isset($positions[$position]) ? (new ValueFormatter())->format($positions[$position]->value, $locale) : '—';
    }

    /** @param array<string, CoverageItem> $positions */
    private function epValues(array $positions, bool $invalid, Locale $locale): string
    {
        $values = [];
        foreach ($positions as $item) {
            $isInvalid = in_array($item->partition->id, ['invalid', 'missing-required', 'null-forbidden'], true);
            if ($isInvalid === $invalid) {
                $values[] = (new ValueFormatter())->format($item->value, $locale);
            }
        }
        return $values === [] ? '—' : implode(' / ', $values);
    }

    private function source(FactorDefinition $factor, Locale $locale): string
    {
        if ($locale === Locale::English) {
            return $factor->source->kind->value . ':' . $factor->source->locator;
        }
        $kind = str_starts_with($factor->source->kind->value, 'request.') ? 'リクエスト' : match ($factor->source->kind->value) {
            'database' => 'DB事前状態',
            'clock' => '時刻',
            'identity' => '認証主体',
            'config' => '設定',
            'external' => '外部サービス',
            default => 'その他',
        };
        return $kind . ':' . $factor->source->locator;
    }

    /** @return array<string, string> */
    private function labels(Locale $locale): array
    {
        return $locale === Locale::Japanese
            ? ['context' => '前提', 'factor' => '入力因子', 'constraint' => '制約', 'source' => '入力元', 'lowerBefore' => '下限直前', 'lower' => '下限', 'lowerAfter' => '下限直後', 'baseline' => '基準値', 'upperBefore' => '上限直前', 'upper' => '上限', 'upperAfter' => '上限直後', 'validExample' => '有効代表値', 'invalidExample' => '無効代表値']
            : ['context' => 'Context', 'factor' => 'Factor', 'constraint' => 'Constraint', 'source' => 'Source', 'lowerBefore' => 'Before lower', 'lower' => 'Lower', 'lowerAfter' => 'After lower', 'baseline' => 'Baseline', 'upperBefore' => 'Before upper', 'upper' => 'Upper', 'upperAfter' => 'After upper', 'validExample' => 'Valid example', 'invalidExample' => 'Invalid example'];
    }
}
