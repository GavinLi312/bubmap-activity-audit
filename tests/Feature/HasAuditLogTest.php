<?php

namespace Tests\Feature;

use Bubmap\ActivityAudit\Models\Activity;
use Tests\TestCase;
use Workbench\App\Models\Account;
use Workbench\App\Models\Post;

class HasAuditLogTest extends TestCase
{
    public function test_creating_a_record_writes_one_row_with_its_fillable_attributes(): void
    {
        $post = Post::factory()->create();

        $activity = Activity::query()->sole();

        $this->assertSame('post', $activity->log_name);
        $this->assertSame('created', $activity->event);
        $this->assertSame('Post #'.$post->getKey().' created', $activity->description);
        $this->assertSame(Post::class, $activity->subject_type);
        $this->assertSame($post->getKey(), $activity->subject_id);
        $this->assertNull($activity->causer_id);

        $changes = $activity->attribute_changes;

        $this->assertSame([
            'title' => $post->title,
            'body' => $post->body,
            'status' => 'draft',
        ], $changes->get('attributes'));
        $this->assertFalse($changes->has('old'));
    }

    public function test_updating_a_record_writes_only_the_attributes_that_moved(): void
    {
        $post = Post::factory()->create();
        $originalTitle = $post->title;

        $post->update(['title' => 'Renamed']);

        $activity = Activity::query()->latest('id')->firstOrFail();

        $this->assertSame('updated', $activity->event);
        $this->assertSame('Post #'.$post->getKey().' updated', $activity->description);
        $this->assertSame(Post::class, $activity->subject_type);
        $this->assertSame($post->getKey(), $activity->subject_id);
        $this->assertSame(['title' => 'Renamed'], $activity->attribute_changes->get('attributes'));
        $this->assertSame(['title' => $originalTitle], $activity->attribute_changes->get('old'));
    }

    public function test_a_save_that_changes_no_logged_attribute_writes_nothing(): void
    {
        $post = Post::factory()->create();

        $post->update(['title' => $post->title]);
        $post->touch();

        $this->assertSame(1, Activity::query()->count());
    }

    public function test_soft_deleting_a_record_keeps_the_values_it_had(): void
    {
        $post = Post::factory()->create();
        $values = ['title' => $post->title, 'body' => $post->body, 'status' => 'draft'];

        $post->delete();

        $activity = Activity::query()->latest('id')->firstOrFail();

        $this->assertSame('deleted', $activity->event);
        $this->assertSame('Post #'.$post->getKey().' deleted', $activity->description);
        $this->assertSame($values, $activity->attribute_changes->get('old'));
        $this->assertFalse($activity->attribute_changes->has('attributes'));
    }

    public function test_restoring_a_record_is_logged(): void
    {
        $post = Post::factory()->create();
        $post->delete();

        $post->restore();

        $activity = Activity::query()->latest('id')->firstOrFail();

        $this->assertSame('restored', $activity->event);
        $this->assertSame('Post #'.$post->getKey().' restored', $activity->description);
        $this->assertSame('post', $activity->log_name);
        $this->assertSame(Post::class, $activity->subject_type);
        $this->assertSame($post->getKey(), $activity->subject_id);
    }

    public function test_credentials_never_enter_the_trail(): void
    {
        Account::factory()->create([
            'name' => 'Ops',
            'password' => 'secret',
            'remember_token' => 'token',
        ]);

        $activity = Activity::query()->sole();

        $attributes = $activity->attribute_changes->get('attributes');

        $this->assertSame(['name' => 'Ops'], $attributes);
        $this->assertArrayNotHasKey('password', $attributes);
        $this->assertArrayNotHasKey('remember_token', $attributes);
    }

    public function test_changing_only_a_credential_writes_no_row(): void
    {
        $account = Account::factory()->create();

        $account->update(['password' => 'rotated']);

        $this->assertSame(1, Activity::query()->count());
    }

    public function test_a_model_outside_the_registry_logs_under_its_class_name(): void
    {
        $account = Account::factory()->create(['name' => 'Ops']);

        $activity = Activity::query()->sole();

        $this->assertSame('account', $activity->log_name);
        $this->assertSame('Account #'.$account->getKey().' created', $activity->description);
        $this->assertSame(Account::class, $activity->subject_type);
    }

    public function test_a_model_with_its_own_booted_hook_still_logs(): void
    {
        $account = Account::factory()->create(['name' => '  Ops  ']);

        $this->assertSame('Ops', $account->name);

        $activity = Activity::query()->sole();

        $this->assertSame('Account #'.$account->getKey().' created', $activity->description);
        $this->assertSame(['name' => 'Ops'], $activity->attribute_changes->get('attributes'));
    }
}
