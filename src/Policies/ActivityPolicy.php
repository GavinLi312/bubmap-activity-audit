<?php

namespace Bubmap\ActivityAudit\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Spatie\Activitylog\Models\Activity;

/**
 * Who may read the trail.
 *
 * The permission names are config, so an app with its own permission vocabulary
 * does not have to adopt the package's.
 */
class ActivityPolicy
{
    use HandlesAuthorization;

    /**
     * The account is asked through the authorizable contract, so the package
     * does not depend on the host's user model.
     */
    public function viewAny(Authorizable $authUser): bool
    {
        return $authUser->can((string) config('audit.permissions.view_any'));
    }

    public function view(Authorizable $authUser, Activity $activity): bool
    {
        return $authUser->can((string) config('audit.permissions.view'));
    }
}
