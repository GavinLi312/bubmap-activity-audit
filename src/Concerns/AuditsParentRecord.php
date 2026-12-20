<?php

namespace Bubmap\ActivityAudit\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Spatie\Activitylog\Models\Activity;

/**
 * Writes a child record's rows against the record it belongs to.
 *
 * An address, a schedule row or a publication state is curated inside another
 * record's page, so it has no timeline of its own to appear on: the admin who
 * changed it was looking at the parent. The row is associated with the parent,
 * while the diff still names the fields of the child that changed.
 *
 * The log calls this immediately before it saves the row, at which point the
 * subject is still the child.
 */
trait AuditsParentRecord
{
    /**
     * The record whose timeline should carry this row.
     */
    abstract public function auditParent(): ?Model;

    /**
     * Resolve the owner from the row's own columns.
     *
     * The owner is not loaded when a row is written, and the application this
     * runs in forbids lazy loading, so it is read deliberately rather than
     * through the relation property. A removed owner resolves to null, and the
     * row is then left as written.
     */
    protected function auditParentOf(string $typeColumn, string $idColumn): ?Model
    {
        $type = $this->getAttribute($typeColumn);
        $id = $this->getAttribute($idColumn);

        if (! is_string($type) || $type === '' || $id === null) {
            return null;
        }

        /** @var class-string<Model> $class */
        $class = Relation::getMorphedModel($type) ?? $type;

        return $class::query()->find($id);
    }

    public function beforeActivityLogged(Model $activity, string $event): void
    {
        $parent = $this->auditParent();

        if ($parent === null) {
            return;
        }

        /** @var Activity $activity */
        $activity->subject()->associate($parent);
    }
}
