<?php

declare(strict_types=1);

namespace AtaiKyoukai\Tests;

use AtaiKyoukai\Definition\Binding;
use AtaiKyoukai\Definition\DatabaseConstraint;
use AtaiKyoukai\Definition\DataElement;
use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Definition\Operand;
use AtaiKyoukai\Definition\Operation;
use AtaiKyoukai\Definition\Predicate;
use AtaiKyoukai\Derivation\DatabaseConstraintEvaluator;
use AtaiKyoukai\Validation\DefinitionValidator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DatabaseConstraintTest extends TestCase
{
    #[Test]
    public function evaluates_primary_unique_not_null_foreign_key_and_check_constraints(): void
    {
        $definition = Definition::for(new Operation('constraints', 'POST', '/constraints'))
            ->withElement(DataElement::dataset('parents', '親', Binding::database('parents'), []))
            ->withElement(DataElement::dataset('children', '子', Binding::database('children'), []))
            ->withDatabaseConstraint(DatabaseConstraint::primaryKey('parents-pk', 'parents', ['id']))
            ->withDatabaseConstraint(DatabaseConstraint::notNull('children-name-nn', 'children', ['name']))
            ->withDatabaseConstraint(DatabaseConstraint::unique('children-code-uq', 'children', ['code']))
            ->withDatabaseConstraint(DatabaseConstraint::foreignKey('children-parent-fk', 'children', ['parent_id'], 'parents', ['id']))
            ->withDatabaseConstraint(DatabaseConstraint::check('children-age-check', 'children', Predicate::greaterThanOrEqual(Operand::field('age'), Operand::literal(0))));
        $fixture = [
            'parents' => [['id' => 1], ['id' => 1]],
            'children' => [
                ['name' => null, 'code' => 'x', 'parent_id' => 2, 'age' => -1],
                ['name' => 'ok', 'code' => 'x', 'parent_id' => null, 'age' => 1],
            ],
        ];
        $violations = (new DatabaseConstraintEvaluator())->violations($definition, $fixture);
        self::assertEqualsCanonicalizing(['children-age-check', 'children-code-uq', 'children-name-nn', 'children-parent-fk', 'parents-pk'], array_values(array_unique(array_column($violations, 'constraintId'))));
    }

    #[Test]
    public function unique_nulls_are_distinct_by_default(): void
    {
        $definition = Definition::for(new Operation('constraints', 'POST', '/constraints'))
            ->withElement(DataElement::dataset('rows', '行', Binding::database('rows'), []))
            ->withDatabaseConstraint(DatabaseConstraint::unique('rows-uq', 'rows', ['code']));
        self::assertSame([], (new DatabaseConstraintEvaluator())->violations($definition, ['rows' => [['code' => null], ['code' => null]]]));
    }

    #[Test]
    public function validator_rejects_constraints_on_request_datasets(): void
    {
        $definition = Definition::for(new Operation('constraints', 'POST', '/constraints'))
            ->withElement(DataElement::dataset('rows', '行', Binding::requestBody('/rows'), []))
            ->withDatabaseConstraint(DatabaseConstraint::primaryKey('rows-pk', 'rows', ['id']));
        self::assertContains('database_constraint.element_type', array_column((new DefinitionValidator())->validate($definition), 'code'));
    }
}
