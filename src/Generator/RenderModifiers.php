<?php

declare(strict_types=1);

namespace Cycle\Schema\Generator;

use Cycle\Schema\Definition\Entity;
use Cycle\Schema\Exception\SchemaException;
use Cycle\Schema\Exception\SchemaModifierException;
use Cycle\Schema\GeneratorInterface;
use Cycle\Schema\Registry;

/**
 * Renders all required schema modifiers things based on computed entities and tables.
 */
final class RenderModifiers implements GeneratorInterface
{
    #[\Override]
    public function run(Registry $registry): Registry
    {
        foreach ($registry as $entity) {
            $this->register($registry, $entity);
        }

        return $registry;
    }

    /**
     * @param Entity<*> $entity
     */
    protected function register(Registry $registry, Entity $entity): void
    {
        $role = $entity->getRole();
        assert($role !== null);
        foreach ($entity->getSchemaModifiers() as $modifier) {
            try {
                $modifier->render($registry);
            } catch (SchemaModifierException $e) {
                throw new SchemaException(
                    sprintf('Unable to render modifier `%s` for the `%s` role.', $modifier::class, $role),
                    $e->getCode(),
                    $e,
                );
            }
        }
    }
}
