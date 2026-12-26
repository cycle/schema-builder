<?php

declare(strict_types=1);

namespace Cycle\Schema\Tests\Feature\Common\Relation;

use Cycle\Database\Schema\AbstractIndex;
use Cycle\Database\Schema\AbstractTable;
use Cycle\ORM\Collection\ArrayCollectionFactory;
use Cycle\ORM\Relation;
use Cycle\ORM\Schema;
use Cycle\Schema\Compiler;
use Cycle\Schema\Definition\Relation as RelationDefinition;
use Cycle\Schema\Exception\RegistryException;
use Cycle\Schema\Exception\SchemaException;
use Cycle\Schema\Generator\GenerateRelations;
use Cycle\Schema\Generator\RenderRelations;
use Cycle\Schema\Generator\RenderTables;
use Cycle\Schema\Registry;
use Cycle\Schema\Relation\BelongsTo;
use Cycle\Schema\Relation\ManyToMany;
use Cycle\Schema\Tests\Feature\BaseTest;
use Cycle\Schema\Tests\Fixtures\Post;
use Cycle\Schema\Tests\Fixtures\Tag;
use Cycle\Schema\Tests\Fixtures\TagContext;
use Cycle\Testing\Database\Attribute\ExceptDriver;
use Cycle\Testing\Database\Driver;
use Testo\Expect;
use Testo\Test;

final class ManyToManyRelationTest extends BaseTest
{
    #[Test]
    public function testGenerate(): void
    {
        $post = Post::define();
        $tag = Tag::define();
        $tagContext = TagContext::define();

        $post->getRelations()->remove('author');

        $post->getRelations()->set('tags', new RelationDefinition());
        $post->getRelations()->get('tags')
            ->setType('manyToMany')
            ->setTarget('tag')
            ->getOptions()->set('though', 'tagContext');

        $r = new Registry($this->dbal);
        $r->register($post)->linkTable($post, 'default', 'post');
        $r->register($tag)->linkTable($tag, 'default', 'tag');
        $r->register($tagContext)->linkTable($tagContext, 'default', 'tag_context');

        (new GenerateRelations(['manyToMany' => new ManyToMany()]))->run($r);

        \Testo\Assert::instanceOf($r->getRelation($post, 'tags'), ManyToMany::class);
    }

    #[Test]
    public function testThrowAnExceptionWhenPkNotDefinedInSource(): void
    {
        Expect::exception(RegistryException::class)->withMessageContaining('Entity `post` must have defined primary key');

        $post = Post::defineWithoutPK();
        $tag = Tag::define();
        $tagContext = TagContext::define();

        $post->getRelations()->remove('author');

        $post->getRelations()->set('tags', new RelationDefinition());
        $post->getRelations()->get('tags')
            ->setType('manyToMany')
            ->setTarget('tag')
            ->getOptions()->set('though', 'tagContext');

        $r = new Registry($this->dbal);
        $r->register($post)->linkTable($post, 'default', 'post');
        $r->register($tag)->linkTable($tag, 'default', 'tag');
        $r->register($tagContext)->linkTable($tagContext, 'default', 'tag_context');

        (new GenerateRelations(['manyToMany' => new ManyToMany()]))->run($r);
    }

    #[Test]
    public function testThrowAnExceptionWhenPkNotDefinedInTarget(): void
    {
        Expect::exception(RegistryException::class)->withMessageContaining('Entity `tag` must have defined primary key');

        $post = Post::define();
        $tag = Tag::defineWithoutPK();
        $tagContext = TagContext::define();

        $post->getRelations()->remove('author');

        $post->getRelations()->set('tags', new RelationDefinition());
        $post->getRelations()->get('tags')
            ->setType('manyToMany')
            ->setTarget('tag')
            ->getOptions()->set('though', 'tagContext');

        $r = new Registry($this->dbal);
        $r->register($post)->linkTable($post, 'default', 'post');
        $r->register($tag)->linkTable($tag, 'default', 'tag');
        $r->register($tagContext)->linkTable($tagContext, 'default', 'tag_context');

        (new GenerateRelations(['manyToMany' => new ManyToMany()]))->run($r);
    }

    #[Test]
    public function testDifferentDatabases(): void
    {
        $post = Post::define();
        $tag = Tag::define();
        $tagContext = TagContext::define();

        $post->getRelations()->remove('author');

        $post->getRelations()->set('tags', new RelationDefinition());
        $post->getRelations()->get('tags')
            ->setType('manyToMany')
            ->setTarget('tag')
            ->getOptions()->set('though', 'tagContext');

        $r = new Registry($this->dbal);
        $r->register($post)->linkTable($post, 'default', 'post');
        $r->register($tag)->linkTable($tag, 'secondary', 'tag');
        $r->register($tagContext)->linkTable($tagContext, 'default', 'tag_context');

        Expect::exception(SchemaException::class);

        (new GenerateRelations(['manyToMany' => new ManyToMany()]))->run($r);
    }

    #[Test]
    public function testDifferentDatabases2(): void
    {
        $post = Post::define();
        $tag = Tag::define();
        $tagContext = TagContext::define();

        $post->getRelations()->remove('author');

        $post->getRelations()->set('tags', new RelationDefinition());
        $post->getRelations()->get('tags')
            ->setType('manyToMany')
            ->setTarget('tag')
            ->getOptions()->set('though', 'tagContext');

        $r = new Registry($this->dbal);
        $r->register($post)->linkTable($post, 'default', 'post');
        $r->register($tag)->linkTable($tag, 'default', 'tag');
        $r->register($tagContext)->linkTable($tagContext, 'secondary', 'tag_context');

        Expect::exception(SchemaException::class);

        (new GenerateRelations(['manyToMany' => new ManyToMany()]))->run($r);
    }

    #[Test]
    public function testPackSchema(): void
    {
        $post = Post::define();
        $tag = Tag::define();
        $tagContext = TagContext::define();

        $post->getRelations()->remove('author');

        $post->getRelations()->set('tags', new RelationDefinition());
        $post->getRelations()->get('tags')
            ->setType('manyToMany')
            ->setTarget('tag')
            ->getOptions()
            ->set('though', 'tagContext')
            ->set('collection', ArrayCollectionFactory::class);

        $r = new Registry($this->dbal);
        $r->register($post)->linkTable($post, 'default', 'post');
        $r->register($tag)->linkTable($tag, 'default', 'tag');
        $r->register($tagContext)->linkTable($tagContext, 'default', 'tag_context');

        (new GenerateRelations(['manyToMany' => new ManyToMany()]))->run($r);
        $schema = (new Compiler())->compile($r);

        \Testo\Assert::array($schema)->hasKeys('post')->hasKeys('tag')->hasKeys('tagContext');

        \Testo\Assert::array($schema['post'][Schema::RELATIONS])->hasKeys('tags');

        \Testo\Assert::same($schema['post'][Schema::RELATIONS]['tags'][Relation::TARGET], 'tag');
        \Testo\Assert::same($schema['post'][Schema::RELATIONS]['tags'][Relation::TYPE], Relation::MANY_TO_MANY);

        \Testo\Assert::same($schema['post'][Schema::RELATIONS]['tags'][Relation::SCHEMA][Relation::COLLECTION_TYPE], ArrayCollectionFactory::class);

        \Testo\Assert::same($schema['post'][Schema::RELATIONS]['tags'][Relation::SCHEMA][Relation::INNER_KEY], ['p_id']);

        \Testo\Assert::same($schema['post'][Schema::RELATIONS]['tags'][Relation::SCHEMA][Relation::OUTER_KEY], ['p_id']);

        \Testo\Assert::same($schema['post'][Schema::RELATIONS]['tags'][Relation::SCHEMA][Relation::THROUGH_INNER_KEY], 'post_p_id');

        \Testo\Assert::same($schema['post'][Schema::RELATIONS]['tags'][Relation::SCHEMA][Relation::THROUGH_OUTER_KEY], 'tag_p_id');

        \Testo\Assert::same($schema['post'][Schema::RELATIONS]['tags'][Relation::SCHEMA][Relation::THROUGH_ENTITY], 'tagContext');
    }

    #[Test]
    public function testRenderTables(): void
    {
        $post = Post::define();
        $tag = Tag::define();
        $tagContext = TagContext::define();

        $post->getRelations()->remove('author');

        $post->getRelations()->set('tags', new RelationDefinition());
        $post->getRelations()->get('tags')
            ->setType('manyToMany')
            ->setTarget('tag')
            ->getOptions()->set('through', 'tagContext');

        $r = new Registry($this->dbal);
        $r->register($post)->linkTable($post, 'default', 'post');
        $r->register($tag)->linkTable($tag, 'default', 'tag');
        $r->register($tagContext)->linkTable($tagContext, 'default', 'tag_context');

        (new Compiler())->compile($r, [
            new GenerateRelations(['manyToMany' => new ManyToMany()]),
            $t = new RenderTables(),
            new RenderRelations(),
        ]);

        $t->getReflector()->run();

        $table = $this->getDriver()->getSchema('tag_context');

        \Testo\Assert::true($table->hasColumn('id'));
        \Testo\Assert::true($table->hasColumn('post_p_id'));
        \Testo\Assert::true($table->hasColumn('tag_p_id'));
        \Testo\Assert::true($table->hasIndex(['post_p_id', 'tag_p_id']));
        \Testo\Assert::true($table->hasForeignKey(['post_p_id']));
        \Testo\Assert::true($table->hasForeignKey(['tag_p_id']));
    }

    #[Test]
    public function testRenderTablesWithoutLinkColumns(): void
    {
        $post = Post::define();
        $tag = Tag::define();
        $tagContext = TagContext::define();

        $post->getRelations()->remove('author');

        $post->getRelations()->set('tags', new RelationDefinition());
        $post->getRelations()->get('tags')
            ->setType('manyToMany')
            ->setTarget('tag')
            ->getOptions()
            ->set('through', 'tagContext')
            ->set('innerKey', [])
            ->set('outerKey', [])
            ->set('throughInnerKey', [])
            ->set('throughOuterKey', [])
            ->set('fkCreate', false);

        $r = new Registry($this->dbal);
        $r->register($post)->linkTable($post, 'default', 'post');
        $r->register($tag)->linkTable($tag, 'default', 'tag');
        $r->register($tagContext)->linkTable($tagContext, 'default', 'tag_context');

        (new Compiler())->compile($r, [
            new GenerateRelations(['manyToMany' => new ManyToMany()]),
            new RenderTables(),
            new RenderRelations(),
        ]);

        // No index over an empty column list.
        \Testo\Assert::same($r->getTableSchema($tagContext)->getIndexes(), []);
    }

    #[Test]
    public function testRenderTablesWithPivotKeyedByLinks(): void
    {
        $r = $this->renderPivotKeyedByLinks(tagFirst: false);

        // The primary key already makes the pair unique.
        \Testo\Assert::false($r->getTableSchema($r->getEntity('tagContext'))->hasIndex(['post_id', 'tag_id']));

        $table = $this->getDriver()->getSchema('tag_context');
        \Testo\Assert::same($table->getPrimaryKeys(), ['post_id', 'tag_id']);
        \Testo\Assert::true($table->hasForeignKey(['post_id']));
        \Testo\Assert::true($table->hasForeignKey(['tag_id']));
    }

    #[Test]
    public function testRenderTablesWithPivotKeyedByLinksInReverseOrder(): void
    {
        $r = $this->renderPivotKeyedByLinks(tagFirst: true);

        // Lookups by `post_id` keep an index; the primary key already makes the pair unique.
        $table = $this->getDriver()->getSchema('tag_context');
        \Testo\Assert::same($table->getPrimaryKeys(), ['tag_id', 'post_id']);
        $this->assertNonUniqueIndex($r->getTableSchema($r->getEntity('tagContext')), ['post_id', 'tag_id']);
        $this->assertNonUniqueIndex($table, ['post_id', 'tag_id']);
    }

    #[Test]
    public function testRenderTablesWithPivotKeyedByLinksForBothDirections(): void
    {
        $r = $this->renderPivotKeyedByLinks(tagFirst: false, inverse: true);

        $declared = $r->getTableSchema($r->getEntity('tagContext'));
        \Testo\Assert::false($declared->hasIndex(['post_id', 'tag_id']));
        $this->assertNonUniqueIndex($declared, ['tag_id', 'post_id']);
        $this->assertNonUniqueIndex($this->getDriver()->getSchema('tag_context'), ['tag_id', 'post_id']);
    }

    /**
     * Unique indexes shouldn't be duplicated. Second unique index should be converted into not unique index
     */
    #[Test]
    public function testDuplicatedUniqueIndexes(): void
    {
        $tag = Tag::define();
        $post = Post::define();
        $tagContext = TagContext::define();

        $post->getRelations()->remove('author');

        $post->getRelations()->set('tags', new RelationDefinition());
        $post->getRelations()->get('tags')
            ->setType('manyToMany')
            ->setTarget('tag')
            ->getOptions()
            ->set('through', 'tagContext')
            ->set('indexCreate', true);

        $tag->getRelations()->set('posts', new RelationDefinition());
        $tag->getRelations()->get('posts')
            ->setType('manyToMany')
            ->setTarget('post')
            ->getOptions()
            ->set('through', 'tagContext')
            ->set('indexCreate', true);

        $r = new Registry($this->dbal);
        $r->register($post)->linkTable($post, 'default', 'post');
        $r->register($tag)->linkTable($tag, 'default', 'tag');
        $r->register($tagContext)->linkTable($tagContext, 'default', 'tag_context');

        (new Compiler())->compile($r, [
            new GenerateRelations(['manyToMany' => new ManyToMany()]),
            $t = new RenderTables(),
            new RenderRelations(),
        ]);

        $t->getReflector()->run();

        $table = $this->getDriver()->getSchema('tag_context');
        assert($table instanceof AbstractTable);

        $uniques = array_filter($table->getIndexes(), static fn(AbstractIndex $index): bool => $index->isUnique());

        \Testo\Assert::true($table->hasColumn('id'));
        \Testo\Assert::true($table->hasColumn('post_p_id'));
        \Testo\Assert::true($table->hasColumn('tag_p_id'));
        \Testo\Assert::true($table->hasIndex(['post_p_id', 'tag_p_id']));
        \Testo\Assert::true($table->hasIndex(['tag_p_id', 'post_p_id']));
        \Testo\Assert::true($table->hasForeignKey(['post_p_id']));
        \Testo\Assert::true($table->hasForeignKey(['tag_p_id']));
        // Unique indexes shouldn't be duplicated
        \Testo\Assert::count($uniques, 1);
        \Testo\Assert::count($table->getIndexes(), 4);
    }

    #[Test]
    public function testInverseInvalidType(): void
    {
        $post = Post::define();
        $tag = Tag::define();
        $tagContext = TagContext::define();

        $post->getRelations()->remove('author');

        $post->getRelations()->set('tags', new RelationDefinition());
        $post->getRelations()->get('tags')
            ->setType('manyToMany')
            ->setTarget('tag')
            ->setInverse('posts', 'belongsTo')
            ->getOptions()->set('though', 'tagContext');

        $r = new Registry($this->dbal);
        $r->register($post)->linkTable($post, 'default', 'post');
        $r->register($tag)->linkTable($tag, 'default', 'tag');
        $r->register($tagContext)->linkTable($tagContext, 'default', 'tag_context');

        Expect::exception(SchemaException::class);

        (new GenerateRelations([
            'manyToMany' => new ManyToMany(),
            'belongsTo' => new BelongsTo(),
        ]))->run($r);
    }

    #[Test]
    public function testInverse(): void
    {
        $post = Post::define();
        $tag = Tag::define();
        $tagContext = TagContext::define();

        $post->getRelations()->remove('author');

        $post->getRelations()->set('tags', new RelationDefinition());
        $post->getRelations()->get('tags')
            ->setType('manyToMany')
            ->setTarget('tag')
            ->setInverse('posts', 'manyToMany')
            ->getOptions()->set('though', 'tagContext');

        $r = new Registry($this->dbal);
        $r->register($post)->linkTable($post, 'default', 'post');
        $r->register($tag)->linkTable($tag, 'default', 'tag');
        $r->register($tagContext)->linkTable($tagContext, 'default', 'tag_context');

        (new GenerateRelations([
            'manyToMany' => new ManyToMany(),
        ]))->run($r);

        $schema = (new Compiler())->compile($r);

        \Testo\Assert::array($schema)->hasKeys('post')->hasKeys('tag')->hasKeys('tagContext');

        \Testo\Assert::array($schema['tag'][Schema::RELATIONS])->hasKeys('posts');

        \Testo\Assert::same($schema['tag'][Schema::RELATIONS]['posts'][Relation::TARGET], 'post');
        \Testo\Assert::same($schema['tag'][Schema::RELATIONS]['posts'][Relation::TYPE], Relation::MANY_TO_MANY);

        \Testo\Assert::same($schema['tag'][Schema::RELATIONS]['posts'][Relation::SCHEMA][Relation::INNER_KEY], ['p_id']);

        \Testo\Assert::same($schema['tag'][Schema::RELATIONS]['posts'][Relation::SCHEMA][Relation::OUTER_KEY], ['p_id']);

        \Testo\Assert::same($schema['tag'][Schema::RELATIONS]['posts'][Relation::SCHEMA][Relation::THROUGH_INNER_KEY], 'tag_p_id');

        \Testo\Assert::same($schema['tag'][Schema::RELATIONS]['posts'][Relation::SCHEMA][Relation::THROUGH_OUTER_KEY], 'post_p_id');

        \Testo\Assert::same($schema['tag'][Schema::RELATIONS]['posts'][Relation::SCHEMA][Relation::THROUGH_ENTITY], 'tagContext');
    }

    #[Test]
    public function testRenderWithIndex(): void
    {
        $post = Post::define();
        $tag = Tag::define();
        $tagContext = TagContext::define();

        $post->getRelations()->remove('author');

        $post->getRelations()->set('tags', new RelationDefinition());
        $post->getRelations()->get('tags')
            ->setType('manyToMany')
            ->setTarget('tag')
            ->getOptions()->set('through', 'tagContext');

        $r = new Registry($this->dbal);
        $r->register($post)->linkTable($post, 'default', 'post');
        $r->register($tag)->linkTable($tag, 'default', 'tag');
        $r->register($tagContext)->linkTable($tagContext, 'default', 'tag_context');

        (new Compiler())->compile($r, [
            new GenerateRelations(['manyToMany' => new ManyToMany()]),
            $t = new RenderTables(),
            new RenderRelations(),
        ]);

        $t->getReflector()->run();

        $table = $this->getDriver()->getSchema('tag_context');
        \Testo\Assert::true($table->hasIndex(['tag_p_id']));
        \Testo\Assert::true($table->hasIndex(['post_p_id']));
    }

    #[Test]
    #[ExceptDriver(Driver::MySQL, Driver::MariaDB)]
    public function testRenderWithoutIndex(): void
    {
        $post = Post::define();
        $tag = Tag::define();
        $tagContext = TagContext::define();

        $post->getRelations()->remove('author');

        $post->getRelations()->set('tags', new RelationDefinition());
        $post->getRelations()->get('tags')
            ->setType('manyToMany')
            ->setTarget('tag')
            ->getOptions()
            ->set('through', 'tagContext')
            ->set('indexCreate', false);

        $r = new Registry($this->dbal);
        $r->register($post)->linkTable($post, 'default', 'post');
        $r->register($tag)->linkTable($tag, 'default', 'tag');
        $r->register($tagContext)->linkTable($tagContext, 'default', 'tag_context');

        (new Compiler())->compile($r, [
            new GenerateRelations(['manyToMany' => new ManyToMany()]),
            $t = new RenderTables(),
            new RenderRelations(),
        ]);

        $t->getReflector()->run();

        $table = $this->getDriver()->getSchema('tag_context');
        \Testo\Assert::false($table->hasIndex(['tag_p_id']));
        \Testo\Assert::false($table->hasIndex(['post_p_id']));
    }

    /**
     * @param list<non-empty-string> $columns
     */
    private function assertNonUniqueIndex(AbstractTable $table, array $columns): void
    {
        $indexes = \array_values(\array_filter(
            $table->getIndexes(),
            static fn(AbstractIndex $index): bool => $index->getColumns() === $columns,
        ));
        \Testo\Assert::count($indexes, 1);
        \Testo\Assert::false($indexes[0]->isUnique());
    }

    /**
     * @param bool $inverse Declare the inverse relation from the tag too.
     */
    private function renderPivotKeyedByLinks(bool $tagFirst, bool $inverse = false): Registry
    {
        $post = Post::define();
        $tag = Tag::define();
        $tagContext = TagContext::defineKeyedByLinks($tagFirst);

        $post->getRelations()->remove('author');

        $relations = [[$post, 'tags', 'tag', 'post_id', 'tag_id']];
        $inverse and $relations[] = [$tag, 'posts', 'post', 'tag_id', 'post_id'];
        foreach ($relations as [$source, $name, $target, $innerKey, $outerKey]) {
            $source->getRelations()->set($name, new RelationDefinition());
            $source->getRelations()->get($name)
                ->setType('manyToMany')
                ->setTarget($target)
                ->getOptions()
                ->set('through', 'tagContext')
                ->set('throughInnerKey', $innerKey)
                ->set('throughOuterKey', $outerKey);
        }

        $r = new Registry($this->dbal);
        $r->register($post)->linkTable($post, 'default', 'post');
        $r->register($tag)->linkTable($tag, 'default', 'tag');
        $r->register($tagContext)->linkTable($tagContext, 'default', 'tag_context');

        (new Compiler())->compile($r, [
            new GenerateRelations(['manyToMany' => new ManyToMany()]),
            $t = new RenderTables(),
            new RenderRelations(),
        ]);

        $t->getReflector()->run();

        return $r;
    }
}
