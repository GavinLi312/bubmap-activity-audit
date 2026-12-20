<?php

namespace Tests\Unit;

use Bubmap\ActivityAudit\Models\Activity;
use Bubmap\ActivityAudit\Support\ActivityModel;
use Tests\TestCase;
use Workbench\App\Models\AuditEntry;
use Workbench\App\Models\User;

class ActivityModelTest extends TestCase
{
    public function test_it_falls_back_to_the_package_model_when_none_is_configured(): void
    {
        config()->set('activitylog.activity_model', null);

        $this->assertSame(Activity::class, ActivityModel::resolve());
        $this->assertInstanceOf(Activity::class, ActivityModel::instance());
        $this->assertInstanceOf(Activity::class, ActivityModel::query()->getModel());
    }

    public function test_an_empty_configuration_falls_back_as_well(): void
    {
        config()->set('activitylog.activity_model', '');

        $this->assertSame(Activity::class, ActivityModel::resolve());
    }

    public function test_a_configured_host_model_is_resolved(): void
    {
        config()->set('activitylog.activity_model', AuditEntry::class);

        $this->assertSame(AuditEntry::class, ActivityModel::resolve());
        $this->assertInstanceOf(AuditEntry::class, ActivityModel::instance());
        $this->assertInstanceOf(AuditEntry::class, ActivityModel::query()->getModel());
    }

    public function test_a_soft_deleted_causer_is_still_resolved(): void
    {
        $causer = User::factory()->create(['name' => 'Grace Hopper']);

        $row = Activity::create([
            'log_name' => 'post',
            'description' => 'Post #1 updated',
            'event' => 'updated',
            'causer_type' => User::class,
            'causer_id' => $causer->getKey(),
        ]);

        $causer->delete();

        $this->assertSame('Grace Hopper', $row->fresh()->causer?->name);
    }
}
