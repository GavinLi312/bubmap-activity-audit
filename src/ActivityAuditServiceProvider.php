<?php

namespace Bubmap\ActivityAudit;

use Bubmap\ActivityAudit\Policies\ActivityPolicy;
use Bubmap\ActivityAudit\Support\ActivityModel;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class ActivityAuditServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/audit.php', 'audit');

        // The registry memoizes the definitions it derives from config, so it is
        // resolved once per request rather than once per activity row.
        $this->app->singleton(AuditSubjectRegistry::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'activity-audit');

        $this->publishes([
            __DIR__.'/../config/audit.php' => config_path('audit.php'),
        ], 'activity-audit-config');

        // The host extends the package model to add whatever its own grid needs,
        // so the policy is bound to the model the log actually resolves to.
        Gate::policy(ActivityModel::resolve(), ActivityPolicy::class);
    }
}
