<?php

declare(strict_types=1);

namespace AtaiKyoukai\Derivation;

enum CoverageTechnique: string
{
    case BoundaryValueAnalysis = 'BVA';
    case EquivalencePartitioning = 'EP';
}
