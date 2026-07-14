<?php

declare(strict_types=1);

namespace AtaiKyoukai\Export;

use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Derivation\DerivationResult;

final class StaticHtmlExporter
{
    public function export(Definition $definition, DerivationResult $result, Locale $locale = Locale::Japanese): string
    {
        $title = $locale === Locale::Japanese ? '境界値テスト設計レポート' : 'Boundary Test Design Report';
        $matrixTitle = $locale === Locale::Japanese ? '境界値網羅マトリクス' : 'Boundary Coverage Matrix';
        $casesTitle = $locale === Locale::Japanese ? 'テストケース一覧' : 'Test Cases';
        $coverageTitle = $locale === Locale::Japanese ? 'Coverage Item一覧' : 'Coverage Items';
        $matrix = (new CoverageMatrixExporter())->export($definition, $result, $locale);
        $cases = (new TestCaseListExporter())->export($definition, $result, $locale);
        $coverage = (new CoverageItemListExporter())->export($definition, $result, $locale);
        return '<!doctype html><html lang="' . $locale->value . '"><head><meta charset="utf-8"><title>' . $this->escape($title)
            . '</title><style>body{font-family:system-ui,sans-serif;margin:2rem;color:#1f2937}table{border-collapse:collapse;min-width:100%;margin-bottom:2rem}th,td{border:1px solid #cbd5e1;padding:.45rem;white-space:nowrap}th{background:#e2e8f0;position:sticky;top:0}.table-wrap{overflow:auto}.meta{color:#475569}h1,h2{color:#0f172a}</style></head><body><h1>'
            . $this->escape($title) . '</h1><p class="meta">' . $this->escape($definition->operation->method . ' ' . $definition->operation->path)
            . '</p><h2>' . $this->escape($matrixTitle) . '</h2><div class="table-wrap">' . $this->table($matrix)
            . '</div><h2>' . $this->escape($casesTitle) . '</h2><div class="table-wrap">' . $this->table($cases)
            . '</div><h2>' . $this->escape($coverageTitle) . '</h2><div class="table-wrap">' . $this->table($coverage) . '</div></body></html>';
    }

    private function table(string $markdown): string
    {
        $html = ''; $rowIndex = 0; $open = false;
        foreach (explode("\n", trim($markdown)) as $line) {
            if (!str_starts_with($line, '|')) {
                if ($open) { $html .= '</tbody></table>'; $open = false; }
                continue;
            }
            if (!$open) { $html .= '<table><thead>'; $rowIndex = 0; $open = true; }
            if ($rowIndex === 1) { $html .= '</thead><tbody>'; $rowIndex++; continue; }
            $cells = array_map('trim', explode('|', trim($line, '|')));
            $tag = $rowIndex === 0 ? 'th' : 'td';
            $html .= '<tr>' . implode('', array_map(fn (string $cell): string => "<{$tag}>" . $this->tableCell($cell) . "</{$tag}>", $cells)) . '</tr>';
            $rowIndex++;
        }
        return $html . ($open ? '</tbody></table>' : '');
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function tableCell(string $value): string
    {
        return str_replace('&amp;#124;', '&#124;', $this->escape($value));
    }
}
