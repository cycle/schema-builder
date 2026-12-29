<?php

declare(strict_types=1);

namespace Cycle\Schema\Relation\Morphed;

use Cycle\ORM\Relation;
use Cycle\Schema\Definition\Entity;
use Cycle\Schema\Exception\RelationException;
use Cycle\Schema\InversableInterface;
use Cycle\Schema\Registry;
use Cycle\Schema\Relation\RelationSchema;
use Cycle\Schema\Relation\Traits\FieldTrait;
use Cycle\Schema\Relation\Traits\MorphTrait;
use Cycle\Schema\RelationInterface;

final class BelongsToMorphed extends RelationSchema implements InversableInterface
{
    use FieldTrait;
    use MorphTrait;

    // internal relation type
    protected const RELATION_TYPE = Relation::BELONGS_TO_MORPHED;

    // relation schema options
    protected const RELATION_SCHEMA = [
        // save with parent
        Relation::CASCADE => true,

        // do not pre-load relation by default
        Relation::LOAD => Relation::LOAD_PROMISE,

        // nullable by default
        Relation::NULLABLE => true,

        // default field name for inner key
        Relation::OUTER_KEY => '{target:primaryKey}',

        // link to parent entity primary key by default
        Relation::INNER_KEY => '{relation}_{outerKey}',

        // link to parent entity primary key by default
        Relation::MORPH_KEY => '{relation}_role',

        // rendering options
        RelationSchema::INDEX_CREATE => true,
        RelationSchema::MORPH_KEY_LENGTH => 32,
    ];

    #[\Override]
    public function compute(Registry $registry): void
    {
        // compute local key
        $this->options = $this->options->withContext([
            'source:primaryKey' => $this->getPrimaryColumns($registry->getEntity($this->source)),
        ]);

        $source = $registry->getEntity($this->source);

        [$outerKeys, $outerFields] = $this->findOuterKey($registry, $this->target);

        // register primary key reference
        $this->options = $this->options->withContext([
            'target:primaryKey' => $outerKeys,
        ]);

        /** @var list<non-empty-string> $innerKeys */
        $innerKeys = (array) $this->options->get(Relation::INNER_KEY);
        $outerKeys = array_combine($outerKeys, $innerKeys);
        /** @var bool $nullable */
        $nullable = $this->options->get(Relation::NULLABLE);

        // create target outer field
        foreach ($outerKeys as $key => $morphKey) {
            $outerField = $outerFields->get($key);

            $this->ensureField(
                $source,
                $morphKey,
                $outerField,
                $nullable,
            );
        }

        /** @var list<non-empty-string> $morphKeys */
        $morphKeys = (array) $this->options->get(Relation::MORPH_KEY);
        /** @var int $morphKeyLength */
        $morphKeyLength = $this->options->get(RelationSchema::MORPH_KEY_LENGTH);
        foreach ($morphKeys as $key) {
            $this->ensureMorphField(
                $source,
                $key,
                $morphKeyLength,
                $nullable,
            );
        }
    }

    #[\Override]
    public function render(Registry $registry): void
    {
        $source = $registry->getEntity($this->source);
        $innerFields = $this->getFields($source, Relation::INNER_KEY);
        $morphFields = $this->getFields($source, Relation::MORPH_KEY);

        $this->mergeIndex($registry, $source, $innerFields, $morphFields);
    }

    /**
     *
     * @return Entity<*>[]
     */
    #[\Override]
    public function inverseTargets(Registry $registry): array
    {
        return iterator_to_array($this->findTargets($registry, $this->target));
    }

    /**
     *
     * @throws RelationException
     *
     */
    #[\Override]
    public function inverseRelation(RelationInterface $relation, string $into, ?int $load = null): RelationInterface
    {
        if (!$relation instanceof MorphedHasOne && !$relation instanceof MorphedHasMany) {
            throw new RelationException(
                'BelongsToMorphed relation can only be inversed into MorphedHasOne or MorphedHasMany',
            );
        }

        return $relation->withContext(
            $into,
            $this->target,
            $this->source,
            $this->options->withOptions([
                Relation::LOAD => $load,
                Relation::INNER_KEY => $this->options->get(Relation::OUTER_KEY),
                Relation::OUTER_KEY => $this->options->get(Relation::INNER_KEY),
            ]),
        );
    }
}
