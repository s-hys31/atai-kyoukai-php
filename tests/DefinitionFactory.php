<?php

declare(strict_types=1);

namespace AtaiKyoukai\Tests;

use AtaiKyoukai\Definition\BvaMode;
use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Definition\FactorDefinition;
use AtaiKyoukai\Definition\Operation;

final class DefinitionFactory
{
    public static function single(FactorDefinition $factor): Definition
    {
        return Definition::for(new Operation('example-' . $factor->id, 'POST', '/example'), BvaMode::ThreeValue)
            ->withContext('default', [$factor->id => $factor->baseline])
            ->withFactor($factor);
    }
}
