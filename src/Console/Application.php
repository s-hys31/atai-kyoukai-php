<?php

declare(strict_types=1);

namespace AtaiKyoukai\Console;

use AtaiKyoukai\Definition\DefinitionProvider;
use AtaiKyoukai\Derivation\DerivationEngine;
use AtaiKyoukai\Export\CanonicalJsonExporter;
use AtaiKyoukai\Export\CoverageMatrixExporter;
use AtaiKyoukai\Export\Locale;
use AtaiKyoukai\Export\TestCaseListExporter;
use AtaiKyoukai\Export\CoverageItemListExporter;
use AtaiKyoukai\Export\CsvTestCaseExporter;
use AtaiKyoukai\Export\CoverageDiffExporter;
use AtaiKyoukai\Export\StaticHtmlExporter;
use AtaiKyoukai\Validation\DefinitionValidator;

/** @internal Use the bin/atai-kyoukai executable. */
final class Application
{
    /** @param list<string> $arguments */
    public function run(array $arguments): int
    {
        $command = $arguments[0] ?? 'help';
        $providerClass = $this->providerClass($arguments);
        if ($command === 'help' || $providerClass === null) {
            fwrite(STDOUT, "Usage: atai-kyoukai <lint|derive|matrix|coverage|cases|csv|html|diff> --provider=Fully\\Qualified\\ClassName [--locale=ja|en] [--against-provider=Class]\n");
            return $command === 'help' ? 0 : 2;
        }

        $commands = ['lint', 'derive', 'matrix', 'coverage', 'cases', 'csv', 'html', 'diff'];
        if (!in_array($command, $commands, true)) {
            fwrite(STDERR, "Unknown command: {$command}\n");
            return 2;
        }

        if (!class_exists($providerClass)) {
            fwrite(STDERR, "Provider class not found: {$providerClass}\n");
            return 2;
        }

        try {
            $provider = new $providerClass();
        } catch (\Throwable $exception) {
            fwrite(STDERR, "Cannot instantiate provider: {$exception->getMessage()}\n");
            return 2;
        }
        if (!$provider instanceof DefinitionProvider) {
            fwrite(STDERR, "Provider must implement " . DefinitionProvider::class . "\n");
            return 2;
        }

        try {
            $definition = $provider->provide();
        } catch (\InvalidArgumentException|\DomainException $exception) {
            fwrite(STDERR, "Definition error: {$exception->getMessage()}\n");
            return 1;
        }
        $diagnostics = (new DefinitionValidator())->validate($definition);
        if ($command === 'lint') {
            if ($diagnostics === []) {
                fwrite(STDOUT, "Definition is valid.\n");
                return 0;
            }
            foreach ($diagnostics as $diagnostic) {
                fwrite(STDERR, "{$diagnostic->code} {$diagnostic->path}: {$diagnostic->message}\n");
            }
            return 1;
        }

        if ($diagnostics !== []) {
            fwrite(STDERR, $diagnostics[0]->message . "\n");
            return 1;
        }

        $items = (new DerivationEngine())->derive($definition);
        try {
            $locale = Locale::fromArgument($this->option($arguments, '--locale=') ?? 'ja');
        } catch (\InvalidArgumentException $exception) {
            fwrite(STDERR, $exception->getMessage() . "\n");
            return 2;
        }
        if ($command === 'derive') {
            fwrite(STDOUT, (new CanonicalJsonExporter())->export($definition, $items));
            return 0;
        }
        if ($command === 'matrix') {
            fwrite(STDOUT, (new CoverageMatrixExporter())->export($definition, $items, $locale));
            return 0;
        }
        if ($command === 'cases') {
            fwrite(STDOUT, (new TestCaseListExporter())->export($definition, $items, $locale));
            return 0;
        }
        if ($command === 'coverage') {
            fwrite(STDOUT, (new CoverageItemListExporter())->export($definition, $items, $locale));
            return 0;
        }
        if ($command === 'csv') {
            fwrite(STDOUT, (new CsvTestCaseExporter())->export($definition, $items, $locale));
            return 0;
        }
        if ($command === 'html') {
            fwrite(STDOUT, (new StaticHtmlExporter())->export($definition, $items, $locale));
            return 0;
        }
        $againstClass = $this->option($arguments, '--against-provider=');
        if ($againstClass === null || !class_exists($againstClass)) {
            fwrite(STDERR, "diff requires --against-provider with an existing class.\n");
            return 2;
        }
        try {
            $againstProvider = new $againstClass();
        } catch (\Throwable $exception) {
            fwrite(STDERR, "Cannot instantiate against-provider: {$exception->getMessage()}\n");
            return 2;
        }
        if (!$againstProvider instanceof DefinitionProvider) {
            fwrite(STDERR, "Against provider must implement " . DefinitionProvider::class . "\n");
            return 2;
        }
        try {
            $againstDefinition = $againstProvider->provide();
        } catch (\InvalidArgumentException|\DomainException $exception) {
            fwrite(STDERR, "Against-definition error: {$exception->getMessage()}\n");
            return 1;
        }
        $againstDiagnostics = (new DefinitionValidator())->validate($againstDefinition);
        if ($againstDiagnostics !== []) {
            fwrite(STDERR, $againstDiagnostics[0]->message . "\n");
            return 1;
        }
        $againstItems = (new DerivationEngine())->derive($againstDefinition);
        fwrite(STDOUT, (new CoverageDiffExporter())->export($againstItems, $items));
        return 0;
    }

    /** @param list<string> $arguments */
    private function providerClass(array $arguments): ?string
    {
        return $this->option($arguments, '--provider=');
    }

    /** @param list<string> $arguments */
    private function option(array $arguments, string $prefix): ?string
    {
        foreach ($arguments as $argument) {
            if (str_starts_with($argument, $prefix)) {
                return substr($argument, strlen($prefix));
            }
        }
        return null;
    }
}
