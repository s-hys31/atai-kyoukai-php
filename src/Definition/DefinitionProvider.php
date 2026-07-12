<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

interface DefinitionProvider
{
    public function provide(): Definition;
}
