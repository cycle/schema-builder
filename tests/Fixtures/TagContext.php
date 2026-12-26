<?php

declare(strict_types=1);

namespace Cycle\Schema\Tests\Fixtures;

use Cycle\Schema\Definition\Entity;
use Cycle\Schema\Definition\Field;

class TagContext
{
    public static function define(): Entity
    {
        $entity = new Entity();
        $entity->setRole('tagContext');
        $entity->setClass(self::class);

        $entity->getFields()->set(
            'p_id',
            (new Field())->setType('bigPrimary')->setColumn('id')->setPrimary(true),
        );

        return $entity;
    }

    /**
     * A pivot whose primary key is the pair of links, `post_id` first unless `$tagFirst`.
     */
    public static function defineKeyedByLinks(bool $tagFirst = false): Entity
    {
        $entity = new Entity();
        $entity->setRole('tagContext');
        $entity->setClass(self::class);

        $fields = [
            'post_id' => (new Field())->setType('integer')->setColumn('post_id')->setPrimary(true),
            'tag_id' => (new Field())->setType('bigInteger')->setColumn('tag_id')->setPrimary(true),
        ];
        $tagFirst and $fields = \array_reverse($fields);
        foreach ($fields as $name => $field) {
            $entity->getFields()->set($name, $field);
        }

        return $entity;
    }
}
