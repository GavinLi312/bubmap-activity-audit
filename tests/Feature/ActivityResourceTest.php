<?php

namespace Tests\Feature;

use Bubmap\ActivityAudit\Http\Resources\ActivityResource;
use Bubmap\ActivityAudit\Models\Activity;
use Tests\TestCase;
use Workbench\App\Models\Account;
use Workbench\App\Models\Post;
use Workbench\App\Models\PostImage;
use Workbench\App\Models\User;

class ActivityResourceTest extends TestCase
{
    public function test_it_presents_a_row_with_its_causer_subject_and_changes(): void
    {
        $post = Post::factory()->createQuietly(['title' => 'Original']);
        $user = User::factory()->create(['name' => 'Ada Lovelace']);
        $this->actingAs($user);

        $post->update(['title' => 'Renamed']);

        $activity = Activity::query()->sole();

        $row = $this->present($activity);

        $this->assertSame($activity->getKey(), $row['id']);
        $this->assertSame('post', $row['log_name']);
        $this->assertSame('updated', $row['event']);
        $this->assertSame('Post #'.$post->getKey().' updated', $row['description']);
        $this->assertSame($user->getKey(), $row['causer_id']);
        $this->assertSame('Ada Lovelace', $row['causer_name']);
        $this->assertSame('post', $row['subject_alias']);
        $this->assertSame('Post #'.$post->getKey(), $row['subject_label']);
        $this->assertSame($post->getKey(), $row['subject_id']);
        $this->assertSame(route('admin.posts.edit', $post->getKey()), $row['subject_url']);
        $this->assertSame([
            ['attribute' => 'title', 'old' => 'Original', 'new' => 'Renamed'],
        ], $row['changes']);
        $this->assertNotNull($row['created_at']);
    }

    public function test_a_row_without_a_causer_names_the_system(): void
    {
        $post = Post::factory()->createQuietly();

        $activity = $this->row([
            'description' => 'Post #'.$post->getKey().' updated',
            'event' => 'updated',
            'subject_type' => Post::class,
            'subject_id' => $post->getKey(),
        ]);

        $row = $this->present($activity);

        $this->assertNull($row['causer_id']);
        $this->assertSame('System', $row['causer_name']);
    }

    public function test_a_row_without_a_subject_is_the_systems_own(): void
    {
        $activity = $this->row([
            'log_name' => 'panel',
            'description' => 'Nightly cleanup',
            'event' => null,
            'subject_type' => null,
            'subject_id' => null,
        ]);

        $row = $this->present($activity);

        $this->assertSame('', $row['subject_alias']);
        $this->assertSame('System', $row['subject_label']);
        $this->assertNull($row['subject_id']);
        $this->assertNull($row['subject_url']);
        $this->assertSame([], $row['changes']);
    }

    public function test_a_row_whose_record_is_gone_has_no_way_in(): void
    {
        $post = Post::factory()->createQuietly();
        $key = $post->getKey();

        $activity = $this->row([
            'description' => 'Post #'.$key.' updated',
            'event' => 'updated',
            'subject_type' => Post::class,
            'subject_id' => $key,
        ]);

        $post->forceDelete();

        $row = $this->present($activity->fresh());

        $this->assertSame('post', $row['subject_alias']);
        $this->assertSame('Post #'.$key, $row['subject_label']);
        $this->assertNull($row['subject_url']);
    }

    public function test_a_soft_deleted_record_has_no_way_in_even_when_it_is_loaded(): void
    {
        config()->set('activitylog.include_soft_deleted_subjects', true);

        $post = Post::factory()->createQuietly();
        $key = $post->getKey();

        $activity = $this->row([
            'description' => 'Post #'.$key.' updated',
            'event' => 'updated',
            'subject_type' => Post::class,
            'subject_id' => $key,
        ]);

        $post->deleteQuietly();

        $row = $this->present($activity->fresh());

        $this->assertSame('post', $row['subject_alias']);
        $this->assertSame('Post #'.$key, $row['subject_label']);
        $this->assertNull($row['subject_url']);
    }

    public function test_a_subject_without_a_page_offers_no_way_in(): void
    {
        $image = PostImage::factory()->createQuietly();

        $activity = $this->row([
            'log_name' => 'post_image',
            'description' => 'PostImage #'.$image->getKey().' updated',
            'event' => 'updated',
            'subject_type' => PostImage::class,
            'subject_id' => $image->getKey(),
        ]);

        $row = $this->present($activity);

        $this->assertSame('post_image', $row['subject_alias']);
        $this->assertSame('Image #'.$image->getKey(), $row['subject_label']);
        $this->assertNull($row['subject_url']);
    }

    public function test_a_record_outside_the_registry_reads_by_its_class_name(): void
    {
        $account = Account::factory()->createQuietly();

        $activity = $this->row([
            'log_name' => 'account',
            'description' => 'Account #'.$account->getKey().' updated',
            'event' => 'updated',
            'subject_type' => Account::class,
            'subject_id' => $account->getKey(),
        ]);

        $row = $this->present($activity);

        $this->assertSame(Account::class, $row['subject_alias']);
        $this->assertSame('Account #'.$account->getKey(), $row['subject_label']);
        $this->assertNull($row['subject_url']);
    }

    public function test_legacy_rows_read_their_changes_from_properties(): void
    {
        $activity = $this->row([
            'description' => 'Post #1 updated',
            'event' => 'updated',
            'subject_type' => Post::class,
            'subject_id' => 1,
            'attribute_changes' => null,
            'properties' => [
                'old' => ['title' => 'Before'],
                'attributes' => ['title' => 'After', 'status' => 'published'],
            ],
        ]);

        $row = $this->present($activity);

        $this->assertSame([
            ['attribute' => 'title', 'old' => 'Before', 'new' => 'After'],
            ['attribute' => 'status', 'old' => null, 'new' => 'published'],
        ], $row['changes']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function row(array $attributes): Activity
    {
        return Activity::create(array_merge([
            'log_name' => 'post',
            'description' => 'Post #1 updated',
            'event' => 'updated',
            'subject_type' => Post::class,
            'subject_id' => 1,
        ], $attributes));
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Activity $activity): array
    {
        return ActivityResource::make($activity)->resolve(request());
    }
}
