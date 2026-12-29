<?php

declare(strict_types=1);

namespace Cycle\Schema\Tests\Feature\Common\Generator;

use Cycle\Schema\Generator\GenerateRelations;
use Cycle\Schema\Generator\RenderRelations;
use Cycle\Schema\Generator\RenderTables;
use Cycle\Schema\Registry;
use Cycle\Schema\Tests\Feature\BaseTest;
use Cycle\Schema\Tests\Fixtures\Plain;
use Cycle\Schema\Tests\Fixtures\User;
use Testo\Assert;
use Testo\Data\DataProvider;
use Testo\Test;

final class RenderRelationsTest extends BaseTest
{
    public function fkActionDataProvider(): array
    {
        return [
            'Default' => [false, false, 'CASCADE', 'CASCADE'],
            'Only fkAction' => ['SET NULL', false, 'SET NULL', 'SET NULL'],
            'Only onDelete' => [false, 'SET NULL', 'CASCADE', 'SET NULL'],
            'Both' => ['NO ACTION', 'SET NULL', 'NO ACTION', 'SET NULL'],
        ];
    }

    #[Test]
    #[DataProvider('fkActionDataProvider')]
    public function testFkActionAndFkOnDelete(
        null|false|string $fkActionOption,
        null|false|string $onDeleteOption,
        string $onUpdateExpected,
        string $onDeleteExpected,
    ): void {
        $plain = Plain::define();
        $user = User::define();

        $options = $user->getRelations()->get('plain')->getOptions();
        $options->set('nullable', true);

        if ($fkActionOption !== false) {
            $options->set('fkAction', $fkActionOption);
        }
        if ($onDeleteOption !== false) {
            $options->set('fkOnDelete', $onDeleteOption);
        }

        $r = new Registry($this->dbal);
        $r->register($plain)->linkTable($plain, 'default', 'plain');
        $r->register($user)->linkTable($user, 'default', 'user');

        (new GenerateRelations())->run($r);
        (new RenderTables())->run($r);
        (new RenderRelations())->run($r);

        $table = $r->getTableSchema($plain);

        $fks = $table->getForeignKeys();
        Assert::count($fks, 1);
        $fk = reset($fks);
        Assert::same($fk->getUpdateRule(), $this->driver->pick(oracle: 'NO ACTION', default: $onUpdateExpected)); // Oracle has no ON UPDATE
        Assert::same($fk->getDeleteRule(), $onDeleteExpected);
    }
}
