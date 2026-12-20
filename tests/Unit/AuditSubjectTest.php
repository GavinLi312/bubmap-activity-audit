<?php

namespace Tests\Unit;

use Bubmap\ActivityAudit\AuditSubject;
use Tests\TestCase;
use Workbench\App\Models\Post;

class AuditSubjectTest extends TestCase
{
    public function test_it_reads_its_label_through_the_translator(): void
    {
        $subject = new AuditSubject('post', Post::class, 'workbench::models.post', 'admin.posts.edit');

        $this->assertSame('Post', $subject->label());
    }

    public function test_it_builds_the_edit_url_from_the_model_or_its_key(): void
    {
        $subject = new AuditSubject('post', Post::class, 'workbench::models.post', 'admin.posts.edit');
        $post = new Post;
        $post->setAttribute($post->getKeyName(), 7);

        $this->assertSame(route('admin.posts.edit', 7), $subject->editUrl(7));
        $this->assertSame(route('admin.posts.edit', 7), $subject->editUrl('7'));
        $this->assertSame(route('admin.posts.edit', 7), $subject->editUrl($post));
    }

    public function test_a_subject_without_an_edit_route_offers_no_url(): void
    {
        $subject = new AuditSubject('post', Post::class, 'workbench::models.post', null);

        $this->assertNull($subject->editUrl(7));
    }
}
