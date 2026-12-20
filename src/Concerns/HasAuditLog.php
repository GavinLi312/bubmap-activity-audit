<?php

namespace Bubmap\ActivityAudit\Concerns;

use Bubmap\ActivityAudit\AuditSubjectRegistry;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Writes an audit row for every change to a curated record.
 *
 * The trait logs the model's fillable attributes, and only when one of them
 * actually changed, so a save that touches nothing leaves nothing behind. The
 * log name is the model's audit alias, which is what the facets group by.
 *
 * The package boots through `bootLogsActivity()`, so a model that defines its
 * own `booted()` (re-slugging on rename, for instance) keeps working.
 */
trait HasAuditLog
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName($this->auditLogName())
            ->logOnly($this->auditLoggedAttributes())
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(
                fn (string $eventName): string => $this->auditDescriptionFor($eventName),
            );
    }

    /**
     * The alias the row is written under.
     *
     * A model outside the registry still logs, under a name derived from its
     * class, so a missing config entry loses the label, not the record.
     */
    protected function auditLogName(): string
    {
        return app(AuditSubjectRegistry::class)->aliasFor(static::class)
            ?? Str::snake(class_basename(static::class));
    }

    /**
     * @return array<int, string>
     */
    protected function auditLoggedAttributes(): array
    {
        return array_values(array_diff($this->getFillable(), $this->auditExcludedAttributes()));
    }

    /**
     * Credentials never enter the trail.
     *
     * @return array<int, string>
     */
    protected function auditExcludedAttributes(): array
    {
        return ['password', 'remember_token'];
    }

    protected function auditDescriptionFor(string $eventName): string
    {
        return __('activity-audit::descriptions.'.$eventName, [
            'subject' => $this->auditSubjectLabel(),
        ]);
    }

    /**
     * How a record names itself in a description.
     */
    public function auditSubjectLabel(): string
    {
        return class_basename(static::class).' #'.$this->getKey();
    }
}
