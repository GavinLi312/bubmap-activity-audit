<?php

namespace Tests\Feature;

use Bubmap\ActivityAudit\Policies\ActivityPolicy;
use Bubmap\ActivityAudit\Support\ActivityModel;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;
use Workbench\App\Models\AuditEntry;
use Workbench\App\Models\Post;
use Workbench\App\Models\User;

/**
 * A host that extends the package model and points the log at its own class.
 */
class HostActivityModelTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('activitylog.activity_model', AuditEntry::class);
    }

    public function test_the_configured_model_is_the_one_resolved(): void
    {
        $this->assertSame(AuditEntry::class, ActivityModel::resolve());
        $this->assertInstanceOf(AuditEntry::class, ActivityModel::instance());
        $this->assertInstanceOf(AuditEntry::class, ActivityModel::query()->getModel());
    }

    public function test_rows_are_written_and_read_through_the_host_model(): void
    {
        Post::factory()->create();

        $row = ActivityModel::query()->sole();

        $this->assertInstanceOf(AuditEntry::class, $row);
        $this->assertSame('Created', $row->presentEvent($row->event));
    }

    public function test_the_policy_is_bound_to_the_host_model(): void
    {
        $this->assertInstanceOf(ActivityPolicy::class, Gate::getPolicyFor(AuditEntry::class));

        Post::factory()->create();

        $this->actingAs(User::factory()->withPermissions('view-any-activity')->create())
            ->getJson('/admin/api/audit-log')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->actingAs(User::factory()->create())
            ->getJson('/admin/api/audit-log')
            ->assertForbidden();
    }
}
