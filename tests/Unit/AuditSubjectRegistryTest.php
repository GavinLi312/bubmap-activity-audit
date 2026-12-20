<?php

namespace Tests\Unit;

use Bubmap\ActivityAudit\AuditSubjectRegistry;
use Tests\TestCase;
use Workbench\App\Models\Account;
use Workbench\App\Models\Post;
use Workbench\App\Models\PostImage;

class AuditSubjectRegistryTest extends TestCase
{
    public function test_it_reads_the_configured_subjects_by_alias(): void
    {
        $subjects = $this->registry()->all();

        $this->assertSame(['post', 'post_image'], array_keys($subjects));
        $this->assertSame('post', $subjects['post']->alias);
        $this->assertSame(Post::class, $subjects['post']->modelClass);
        $this->assertSame('workbench::models.post', $subjects['post']->labelKey);
        $this->assertSame('admin.posts.edit', $subjects['post']->editRoute);
        $this->assertSame(PostImage::class, $subjects['post_image']->modelClass);
        $this->assertNull($subjects['post_image']->editRoute);
    }

    public function test_find_returns_null_for_an_unknown_alias(): void
    {
        $registry = $this->registry();

        $this->assertSame('post', $registry->find('post')?->alias);
        $this->assertNull($registry->find('ghost'));
    }

    public function test_it_maps_between_a_model_class_and_its_alias(): void
    {
        $registry = $this->registry();

        $this->assertSame('post', $registry->forSubjectType(Post::class)?->alias);
        $this->assertNull($registry->forSubjectType(Account::class));

        $this->assertSame('post', $registry->aliasFor(Post::class));
        $this->assertSame('post', $registry->aliasFor(new Post));
        $this->assertNull($registry->aliasFor(Account::class));

        $this->assertSame(Post::class, $registry->classFor('post'));
        $this->assertNull($registry->classFor('ghost'));
    }

    public function test_refresh_drops_the_memoized_definitions(): void
    {
        $registry = $this->registry();

        $this->assertArrayNotHasKey('account', $registry->all());

        config()->set('audit.subjects.account', [
            'model' => Account::class,
            'label' => 'workbench::models.account',
        ]);

        $this->assertArrayNotHasKey('account', $registry->all());

        $registry->refresh();

        $this->assertSame('account', $registry->find('account')?->alias);
        $this->assertSame(Account::class, $registry->classFor('account'));
    }

    private function registry(): AuditSubjectRegistry
    {
        return app(AuditSubjectRegistry::class);
    }
}
