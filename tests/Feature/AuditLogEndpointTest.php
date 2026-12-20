<?php

namespace Tests\Feature;

use Bubmap\ActivityAudit\Models\Activity;
use Tests\TestCase;
use Workbench\App\Models\Account;
use Workbench\App\Models\Post;
use Workbench\App\Models\PostImage;
use Workbench\App\Models\User;

class AuditLogEndpointTest extends TestCase
{
    public function test_guests_are_challenged_by_the_route_middleware(): void
    {
        $this->getJson('/admin/api/audit-log')->assertUnauthorized();
    }

    public function test_the_grid_requires_the_view_any_permission(): void
    {
        $user = User::factory()->withPermissions('view-activity')->create();

        $this->actingAs($user)->getJson('/admin/api/audit-log')->assertForbidden();
    }

    public function test_the_grid_lists_rows_newest_first_with_their_presented_fields(): void
    {
        $post = Post::factory()->create();
        $user = User::factory()->create(['name' => 'Ada Lovelace']);
        $this->actingAs($user);

        $post->update(['title' => 'Renamed']);

        $user->grant('view-any-activity');

        $response = $this->getJson('/admin/api/audit-log')->assertOk();

        $response->assertJsonPath('meta.total', 2);
        $response->assertJsonPath('data.0.event', 'updated');
        $response->assertJsonPath('data.0.log_name', 'post');
        $response->assertJsonPath('data.0.description', 'Post #'.$post->getKey().' updated');
        $response->assertJsonPath('data.0.causer_id', $user->getKey());
        $response->assertJsonPath('data.0.causer_name', 'Ada Lovelace');
        $response->assertJsonPath('data.0.subject_alias', 'post');
        $response->assertJsonPath('data.0.subject_label', 'Post #'.$post->getKey());
        $response->assertJsonPath('data.0.subject_id', $post->getKey());
        $response->assertJsonPath('data.0.subject_url', route('admin.posts.edit', $post->getKey()));
        $response->assertJsonPath('data.0.changes.0.attribute', 'title');
        $response->assertJsonPath('data.0.changes.0.new', 'Renamed');
        $response->assertJsonPath('data.1.event', 'created');
        $response->assertJsonPath('data.1.causer_name', 'System');
    }

    public function test_the_grid_filters_by_event_subject_causer_and_keyword(): void
    {
        $this->actingAsUserWith('view-any-activity');

        $author = User::factory()->create();
        $other = User::factory()->create();

        $this->row(['subject_type' => Post::class, 'subject_id' => 10, 'event' => 'updated', 'description' => 'Post #10 renamed', 'causer_type' => User::class, 'causer_id' => $author->getKey()]);
        $this->row(['subject_type' => PostImage::class, 'subject_id' => 11, 'event' => 'created', 'description' => 'PostImage #11 added', 'log_name' => 'post_image', 'causer_type' => User::class, 'causer_id' => $other->getKey()]);
        $this->row(['subject_type' => Post::class, 'subject_id' => 412, 'event' => 'deleted', 'description' => 'Bulk import finished']);
        $this->row(['subject_type' => Account::class, 'subject_id' => 20, 'event' => 'created', 'description' => 'File replaced', 'log_name' => 'media']);

        $this->getJson('/admin/api/audit-log?filter[event]=updated')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.description', 'Post #10 renamed');

        $this->getJson('/admin/api/audit-log?filter[subject_type]=post')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.subject_id', 412)
            ->assertJsonPath('data.1.subject_id', 10);
        $this->getJson('/admin/api/audit-log?filter[subject_type]=post_image')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.subject_id', 11);

        $this->getJson('/admin/api/audit-log?filter[causer_id]='.$author->getKey())
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.description', 'Post #10 renamed');

        $this->getJson('/admin/api/audit-log?filter[keyword]=renamed')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.description', 'Post #10 renamed');

        // A record is also found by its key.
        $this->getJson('/admin/api/audit-log?filter[keyword]=412')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.description', 'Bulk import finished');

        // And by the log it was written under.
        $this->getJson('/admin/api/audit-log?filter[keyword]=media')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.description', 'File replaced');
    }

    public function test_an_unknown_subject_alias_narrows_the_grid_to_nothing(): void
    {
        $this->actingAsUserWith('view-any-activity');
        $this->row();

        $this->getJson('/admin/api/audit-log?filter[subject_type]=ghost')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function test_the_grid_sorts_by_the_requested_column(): void
    {
        $this->actingAsUserWith('view-any-activity');
        $first = $this->row(['description' => 'First']);
        $second = $this->row(['description' => 'Second']);
        $third = $this->row(['description' => 'Third']);

        $this->getJson('/admin/api/audit-log')
            ->assertOk()
            ->assertJsonPath('data.0.id', $third->getKey())
            ->assertJsonPath('data.2.id', $first->getKey());

        $this->getJson('/admin/api/audit-log?sort=id')
            ->assertOk()
            ->assertJsonPath('data.0.id', $first->getKey())
            ->assertJsonPath('data.2.id', $third->getKey());

        $this->getJson('/admin/api/audit-log?sort=-id')
            ->assertOk()
            ->assertJsonPath('data.0.id', $third->getKey())
            ->assertJsonPath('data.2.id', $first->getKey());
    }

    public function test_the_page_size_falls_back_to_the_default_and_is_capped_at_the_maximum(): void
    {
        $this->actingAsUserWith('view-any-activity');

        config()->set('audit.per_page.default', 7);
        config()->set('audit.per_page.max', 9);

        $this->getJson('/admin/api/audit-log')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 7);

        $this->getJson('/admin/api/audit-log?per_page=0')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 7);

        $this->getJson('/admin/api/audit-log?per_page=not-a-number')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 7);

        $this->getJson('/admin/api/audit-log?per_page=3')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 3);

        $this->getJson('/admin/api/audit-log?per_page=500')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 9);
    }

    public function test_a_causer_keeps_their_name_after_the_account_is_soft_deleted(): void
    {
        $causer = User::factory()->create(['name' => 'Grace Hopper']);
        $this->row([
            'causer_type' => User::class,
            'causer_id' => $causer->getKey(),
        ]);

        $causer->delete();

        $this->actingAsUserWith('view-any-activity');

        $this->getJson('/admin/api/audit-log')
            ->assertOk()
            ->assertJsonPath('data.0.causer_id', $causer->getKey())
            ->assertJsonPath('data.0.causer_name', 'Grace Hopper');
    }

    public function test_a_records_timeline_requires_the_trail_permission(): void
    {
        $post = Post::factory()->createQuietly();

        $this->actingAsUserWith('view-any-activity');

        $this->getJson('/admin/api/audit-log/subject/post/'.$post->getKey())
            ->assertForbidden();
    }

    public function test_an_unknown_alias_is_not_found(): void
    {
        $this->actingAsUserWith('view-activity');

        $this->getJson('/admin/api/audit-log/subject/ghost/1')
            ->assertNotFound();
    }

    public function test_a_non_numeric_record_id_is_not_found(): void
    {
        $this->actingAsUserWith('view-activity');

        $this->getJson('/admin/api/audit-log/subject/post/not-a-number')
            ->assertNotFound();
    }

    public function test_a_records_timeline_lists_only_that_records_rows_newest_first(): void
    {
        $post = Post::factory()->createQuietly();
        $other = Post::factory()->createQuietly();

        $created = $this->row(['subject_type' => Post::class, 'subject_id' => $post->getKey(), 'event' => 'created', 'description' => 'Post #'.$post->getKey().' created']);
        $updated = $this->row(['subject_type' => Post::class, 'subject_id' => $post->getKey(), 'event' => 'updated', 'description' => 'Post #'.$post->getKey().' updated']);
        $this->row(['subject_type' => Post::class, 'subject_id' => $other->getKey(), 'description' => 'Something else']);

        $this->actingAsUserWith('view-post', 'view-activity');

        $response = $this->getJson('/admin/api/audit-log/subject/post/'.$post->getKey())
            ->assertOk();

        $response->assertJsonPath('meta.total', 2);
        $response->assertJsonPath('data.0.id', $updated->getKey());
        $response->assertJsonPath('data.1.id', $created->getKey());
    }

    public function test_a_records_timeline_asks_the_records_own_policy(): void
    {
        $post = Post::factory()->createQuietly();
        $this->row(['subject_type' => Post::class, 'subject_id' => $post->getKey()]);

        $user = $this->actingAsUserWith('view-activity');

        // Holding the trail permission is not enough to read a record the
        // account may not open.
        $this->getJson('/admin/api/audit-log/subject/post/'.$post->getKey())
            ->assertForbidden();

        $user->grant('view-post');

        $this->getJson('/admin/api/audit-log/subject/post/'.$post->getKey())
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_a_records_timeline_still_reads_rows_of_a_record_that_is_gone(): void
    {
        $this->row(['subject_type' => Post::class, 'subject_id' => 999]);

        $this->actingAsUserWith('view-activity');

        $this->getJson('/admin/api/audit-log/subject/post/999')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_a_records_timeline_carries_the_rows_of_its_child_records(): void
    {
        $post = Post::factory()->create();
        PostImage::factory()->forPost($post)->create();

        $this->actingAsUserWith('view-activity', 'view-post');

        $response = $this->getJson('/admin/api/audit-log/subject/post/'.$post->getKey())
            ->assertOk();

        $response->assertJsonPath('meta.total', 2);
        $response->assertJsonPath('data.0.log_name', 'post_image');
        $response->assertJsonPath('data.1.log_name', 'post');
    }

    private function actingAsUserWith(string ...$permissions): User
    {
        $user = User::factory()->withPermissions(...$permissions)->create();

        $this->actingAs($user);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function row(array $attributes = []): Activity
    {
        return Activity::create(array_merge([
            'log_name' => 'post',
            'description' => 'Post #1 updated',
            'event' => 'updated',
            'subject_type' => Post::class,
            'subject_id' => 1,
        ], $attributes));
    }
}
