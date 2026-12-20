<?php

namespace Tests\Feature;

use Bubmap\ActivityAudit\Models\Activity;
use Tests\TestCase;
use Workbench\App\Models\Post;
use Workbench\App\Models\PostImage;

class AuditsParentRecordTest extends TestCase
{
    public function test_a_childs_row_lands_on_its_parents_timeline(): void
    {
        $post = Post::factory()->create();

        $image = PostImage::factory()->forPost($post)->create();

        $activity = Activity::query()->latest('id')->firstOrFail();

        $this->assertSame(Post::class, $activity->subject_type);
        $this->assertSame($post->getKey(), $activity->subject_id);
        $this->assertSame('post_image', $activity->log_name);
        $this->assertSame('PostImage #'.$image->getKey().' created', $activity->description);
        $this->assertSame([
            'post_type' => Post::class,
            'post_id' => $post->getKey(),
            'path' => $image->path,
        ], $activity->attribute_changes->get('attributes'));

        $timeline = Activity::query()
            ->where('subject_type', Post::class)
            ->where('subject_id', $post->getKey())
            ->orderBy('id')
            ->pluck('log_name')
            ->all();

        $this->assertSame(['post', 'post_image'], $timeline);
    }

    public function test_the_owner_falls_back_to_the_relation_when_the_columns_are_empty(): void
    {
        $post = Post::factory()->create();

        PostImage::factory()->create(['post_type' => null, 'post_id' => $post->getKey()]);

        $activity = Activity::query()->latest('id')->firstOrFail();

        $this->assertSame(Post::class, $activity->subject_type);
        $this->assertSame($post->getKey(), $activity->subject_id);
    }

    public function test_updating_a_child_writes_against_the_parent(): void
    {
        $post = Post::factory()->create();
        $image = PostImage::factory()->forPost($post)->create(['path' => 'images/old.jpg']);

        $image->update(['path' => 'images/new.jpg']);

        $activity = Activity::query()->latest('id')->firstOrFail();

        $this->assertSame('updated', $activity->event);
        $this->assertSame(Post::class, $activity->subject_type);
        $this->assertSame($post->getKey(), $activity->subject_id);
        $this->assertSame(['path' => 'images/new.jpg'], $activity->attribute_changes->get('attributes'));
        $this->assertSame(['path' => 'images/old.jpg'], $activity->attribute_changes->get('old'));
    }

    public function test_deleting_a_child_writes_against_the_parent(): void
    {
        $post = Post::factory()->create();
        $image = PostImage::factory()->forPost($post)->create();

        $image->delete();

        $activity = Activity::query()->latest('id')->firstOrFail();

        $this->assertSame('deleted', $activity->event);
        $this->assertSame(Post::class, $activity->subject_type);
        $this->assertSame($post->getKey(), $activity->subject_id);
    }

    public function test_a_child_without_an_owner_keeps_its_own_subject(): void
    {
        $image = PostImage::factory()->create();

        $activity = Activity::query()->latest('id')->firstOrFail();

        $this->assertSame(PostImage::class, $activity->subject_type);
        $this->assertSame($image->getKey(), $activity->subject_id);
    }

    public function test_a_child_whose_owner_is_gone_keeps_its_own_subject(): void
    {
        $post = Post::factory()->create();
        $post->delete();

        $image = PostImage::factory()->forPost($post)->create();

        $activity = Activity::query()->latest('id')->firstOrFail();

        $this->assertSame(PostImage::class, $activity->subject_type);
        $this->assertSame($image->getKey(), $activity->subject_id);
    }
}
