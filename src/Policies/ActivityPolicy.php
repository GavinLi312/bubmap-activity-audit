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

    /**
     * The permission half of the read right.
     *
     * Which record a viewer may open is the host's question, so the trail
     * endpoint asks the record's own policy as well; this ability is what
     * lets the trail be read at all. A row is not filtered per account,
     * because the log names everyone's changes.
     */
    public function view(Authorizable $authUser, Activity $activity): bool
    {
        return $authUser->can((string) config('audit.permissions.view'));
    }
}
