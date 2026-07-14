# Changelog

このプロジェクトの利用者に影響する変更を記録します。形式は[Keep a Changelog](https://keepachangelog.com/ja/1.1.0/)を参考にし、Semantic Versioningに従います。

## [Unreleased]

## [0.3.0] - 2026-07-14

### Added

- Add declarative primary key, UNIQUE, NOT NULL, foreign key, and CHECK constraints for database dataset fixtures.
- Record infeasible derived candidates with deterministic IDs and constraint violation details.
- Add canonical JSON v3 with database constraints and exclusions.
- Refresh the bundled Atai Kyoukai skill for the v0.3 API, exclusion workflow, and canonical JSON v3 artifacts.

### Changed

- Change `DerivationEngine::derive()` to return `DerivationResult`; exporters now consume that result.
- Make lint fail when every candidate for an applicable dimension and context is excluded.

## [0.2.0] - 2026-07-14

- Replace Factor/Constraint modeling with DataElement, Projection, Domain, Partition, CoverageDimension, and Materializer.
- Implement strict ordered-partition 2-value and 3-value boundary analysis with provenance.
- Add declarative structured-data fixtures, filtered dataset relations, linear relations, and optional human-authored expectations.
- Add canonical JSON v2 while retaining v1 documentation and schema as historical contracts.
- Update Japanese matrix, Coverage Item, Test Case, CSV, and HTML artifacts for the v0.2 model.

## [0.1.0] - 2026-07-13

### Added

- PHP Definition Providerによる入力制約とContextの定義
- 境界値分析と同値分割の決定論的な導出
- canonical JSON、Markdown、CSV、静的HTMLの出力
- Context・FactorメタデータとBVA／EP技法を含むcanonical JSON v1 schema
- 日本語・英語の表示切り替え
- 定義のlintとCoverage Item差分
- PHP 8.4とComposerを含むDev Container開発環境

[Unreleased]: https://github.com/s-hys31/atai-kyoukai-php/compare/v0.3.0...HEAD
[0.3.0]: https://github.com/s-hys31/atai-kyoukai-php/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/s-hys31/atai-kyoukai-php/releases/tag/v0.2.0
[0.1.0]: https://github.com/s-hys31/atai-kyoukai-php/releases/tag/v0.1.0
