<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

enum AnalysisTechnique: string
{
    case BoundaryValueAnalysis = 'BVA';
    case EquivalencePartitioning = 'EP';
}
