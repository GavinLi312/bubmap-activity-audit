<?php

namespace Tests;

use Bubmap\ActivityAudit\Models\Activity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchestra\Testbench\Concerns\WithWorkbench;
use Orchestra\Testbench\TestCase as Orchestra;
use Workbench\App\Models\Post;
use Workbench\App\Models\PostImage;

/**
 * The package's test bench.
 *
 * The workbench app in `workbench/` supplies the host: its providers, routes,
 * translations and migrations are declared in `testbench.yaml`, and the curated
 * models below stand in for the host's own registry.
 */
abstract class TestCase extends Orchestra
{
    use RefreshDatabase;
    use WithWorkbench;

    protected function defineEnvironment($app): void
    {
        // A host that logs through the package model, so rows carry the
        // soft-delete-aware causer relation.
        $app['config']->set('activitylog.activity_model', Activity::class);

        $app['config']->set('audit.subjects', [
            'post' => [
                'model' => Post::class,
                'label' => 'workbench::models.post',
                'edit_route' => 'admin.posts.edit',
            ],
            'post_image' => [
                'model' => PostImage::class,
                'label' => 'workbench::models.post_image',
            ],
        ]);
    }
}
