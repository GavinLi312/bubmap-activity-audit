<?php

namespace Bubmap\ActivityAudit\Models;

use Illuminate\Database\Eloquent\Relations\MorphTo;
use Spatie\Activitylog\Models\Activity as BaseActivity;

/**
 * An audit row.
 *
 * The vendor model is extended so the causer survives the account being
 * soft-deleted: an admin removed from the panel still owns what they did.
 */
class Activity extends BaseActivity
{
    public function causer(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }
}
