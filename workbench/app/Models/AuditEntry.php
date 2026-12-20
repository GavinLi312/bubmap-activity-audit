<?php

namespace Workbench\App\Models;

use Bubmap\ActivityAudit\Models\Activity;

/**
 * The activity model a host application extends the package model into.
 */
class AuditEntry extends Activity
{
    public function presentEvent(string $event): string
    {
        return ucfirst($event);
    }
}
