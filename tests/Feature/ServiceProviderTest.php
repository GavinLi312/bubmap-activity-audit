<?php

namespace Tests\Feature;

use Bubmap\ActivityAudit\ActivityAuditServiceProvider;
use Bubmap\ActivityAudit\AuditSubjectRegistry;
use Bubmap\ActivityAudit\Models\Activity;
use Bubmap\ActivityAudit\Policies\ActivityPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use Tests\TestCase;

class ServiceProviderTest extends TestCase
{
    public function test_the_package_configuration_defaults_are_merged(): void
    {
        $this->assertSame(['web', 'auth'], config('audit.middleware'));
        $this->assertSame('admin/api', config('audit.path'));
        $this->assertSame('admin.api.', config('audit.name_prefix'));
        $this->assertSame(20, config('audit.per_page.default'));
        $this->assertSame(100, config('audit.per_page.max'));
        $this->assertSame('view-any-activity', config('audit.permissions.view_any'));
        $this->assertSame('view-activity', config('audit.permissions.view'));
    }

    public function test_the_package_translations_are_loaded(): void
    {
        $this->assertSame('System', __('activity-audit::values.system'));
        $this->assertSame(
            'Post #1 updated',
            __('activity-audit::descriptions.updated', ['subject' => 'Post #1']),
        );
    }

    public function test_the_endpoints_are_mounted_under_the_configured_defaults(): void
    {
        $index = Route::getRoutes()->getByName('admin.api.audit-log.index');
        $subject = Route::getRoutes()->getByName('admin.api.audit-log.subject');

        $this->assertNotNull($index);
        $this->assertNotNull($subject);
        $this->assertSame('admin/api/audit-log', $index->uri());
        $this->assertSame('admin/api/audit-log/subject/{subject}/{id}', $subject->uri());
        $this->assertContains('GET', $index->methods());
        $this->assertContains('web', $index->gatherMiddleware());
        $this->assertContains('auth', $index->gatherMiddleware());
    }

    public function test_the_config_and_migrations_are_publishable(): void
    {
        $config = ServiceProvider::pathsToPublish(ActivityAuditServiceProvider::class, 'activity-audit-config');
        $this->assertCount(1, $config);
        $this->assertSame(realpath(__DIR__.'/../../config/audit.php'), realpath(array_key_first($config)));
        $this->assertSame(config_path('audit.php'), $config[array_key_first($config)]);

        $migrations = ServiceProvider::pathsToPublish(ActivityAuditServiceProvider::class, 'activity-audit-migrations');
        $this->assertCount(1, $migrations);
        $this->assertSame(realpath(__DIR__.'/../../database/migrations'), realpath(array_key_first($migrations)));
        $this->assertSame(database_path('migrations'), $migrations[array_key_first($migrations)]);
    }

    public function test_the_policy_is_bound_to_the_resolved_activity_model(): void
    {
        $this->assertInstanceOf(ActivityPolicy::class, Gate::getPolicyFor(Activity::class));
        $this->assertSame(app(AuditSubjectRegistry::class), app(AuditSubjectRegistry::class));
    }

    #[DefineEnvironment('mountAuditLogOnCustomPath')]
    public function test_mounting_follows_the_configured_path_name_and_middleware(): void
    {
        $this->assertSame('http://localhost/panel/trail/audit-log', route('panel.audit-log.index'));

        $route = Route::getRoutes()->getByName('panel.audit-log.index');

        $this->assertNotNull($route);
        $this->assertSame('panel/trail/audit-log', $route->uri());
        $this->assertContains('api', $route->gatherMiddleware());
        $this->assertNotContains('auth', $route->gatherMiddleware());

        // Without the auth middleware a guest still meets the policy.
        $this->getJson('/panel/trail/audit-log')->assertForbidden();
    }

    protected function mountAuditLogOnCustomPath($app): void
    {
        $this->defineEnvironment($app);

        $app['config']->set('audit.path', 'panel/trail');
        $app['config']->set('audit.name_prefix', 'panel.');
        $app['config']->set('audit.middleware', ['api']);
    }
}
