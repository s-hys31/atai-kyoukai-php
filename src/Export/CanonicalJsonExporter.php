<?php

declare(strict_types=1);

namespace AtaiKyoukai\Export;

use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Definition\BooleanFactor;
use AtaiKyoukai\Definition\CollectionFactor;
use AtaiKyoukai\Definition\DateFactor;
use AtaiKyoukai\Definition\DateTimeFactor;
use AtaiKyoukai\Definition\DecimalFactor;
use AtaiKyoukai\Definition\EnumFactor;
use AtaiKyoukai\Definition\FactorDefinition;
use AtaiKyoukai\Definition\IntegerFactor;
use AtaiKyoukai\Definition\StringFactor;
use AtaiKyoukai\Derivation\CoverageItem;
use AtaiKyoukai\Definition\MissingValue;

final class CanonicalJsonExporter
{
    /** @param list<CoverageItem> $items */
    public function export(Definition $definition, array $items): string
    {
        usort($items, static fn (CoverageItem $a, CoverageItem $b): int => $a->id <=> $b->id);
        $coverage = array_map(fn (CoverageItem $item): array => [
            'constraintId' => $item->constraintId,
            'contextId' => $item->contextId,
            'factorId' => $item->factorId,
            'id' => $item->id,
            'inputs' => (object) $item->inputs,
            'partition' => $item->partition->id,
            'position' => $item->position,
            'technique' => $item->technique->value,
            'value' => $this->value($item->value),
        ], $items);

        $contexts = [];
        foreach ($definition->contexts as $context) {
            $labels = $context->labels;
            ksort($labels);
            $contexts[] = [
                'baselines' => $definition->baselinesFor($context),
                'description' => $context->description,
                'id' => $context->id,
                'labels' => (object) $labels,
            ];
        }
        usort($contexts, static fn (array $a, array $b): int => $a['id'] <=> $b['id']);

        $factors = [];
        foreach ($definition->factors as $factor) {
            $factors[] = [
                'id' => $factor->id,
                'name' => $factor->name,
                'source' => [
                    'kind' => $factor->source->kind->value,
                    'locator' => $factor->source->locator,
                ],
                'type' => $this->factorType($factor),
            ];
        }
        usort($factors, static fn (array $a, array $b): int => $a['id'] <=> $b['id']);

        $document = [
            'bvaMode' => $definition->bvaMode->value,
            'contexts' => $contexts,
            'coverageItems' => $coverage,
            'factors' => $factors,
            'operation' => [
                'id' => $definition->operation->id,
                'method' => $definition->operation->method,
                'path' => $definition->operation->path,
            ],
            'schemaVersion' => '1',
        ];

        return json_encode($document, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
    }

    private function factorType(FactorDefinition $factor): string
    {
        return match (true) {
            $factor instanceof IntegerFactor => 'integer',
            $factor instanceof StringFactor => 'string',
            $factor instanceof DecimalFactor => 'decimal',
            $factor instanceof DateFactor => 'date',
            $factor instanceof DateTimeFactor => 'datetime',
            $factor instanceof CollectionFactor => 'collection',
            $factor instanceof EnumFactor => 'enum',
            $factor instanceof BooleanFactor => 'boolean',
            default => throw new \LogicException('Unsupported factor type: ' . $factor::class),
        };
    }

    /**
     * @param int|string|bool|list<int|string|bool>|null|MissingValue $value
     * @return int|string|bool|list<int|string|bool>|array{kind: string}|null
     */
    private function value(int|string|bool|array|null|MissingValue $value): int|string|bool|array|null
    {
        return $value instanceof MissingValue ? ['kind' => 'missing'] : $value;
    }
}
