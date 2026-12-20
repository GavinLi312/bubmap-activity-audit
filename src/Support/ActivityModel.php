<?php

namespace Bubmap\ActivityAudit\Support;

use Bubmap\ActivityAudit\Models\Activity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The activity model the host configured.
 *
 * The host extends the package model to add whatever its admin grid needs, so
 * nothing inside the package may name its own model directly.
 */
final class ActivityModel
{
    /**
     * @return class-string
     */
    public static function resolve(): string
    {
        $configured = config('activitylog.activity_model');

        return is_string($configured) && $configured !== '' ? $configured : Activity::class;
    }

    public static function query(): Builder
    {
        return self::resolve()::query();
    }

    /**
     * An unsaved instance of the configured model.
     *
     * Authorization asks what kind of record a row is, not which row, so the
     * check needs an instance without reading the log for one.
     */
    public static function instance(): Model
    {
        $class = self::resolve();

        /** @var Model $model */
        $model = new $class;

        return $model;
    }
}
