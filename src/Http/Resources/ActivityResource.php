<?php

namespace Bubmap\ActivityAudit\Http\Resources;

use Bubmap\ActivityAudit\AuditSubject;
use Bubmap\ActivityAudit\AuditSubjectRegistry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\Activitylog\Models\Activity;

class ActivityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Activity $activity */
        $activity = $this->resource;

        $subject = app(AuditSubjectRegistry::class)
            ->forSubjectType((string) $activity->subject_type);

        // The causer comes from the relation the list query eager loads. The
        // account may be gone since, and the row still names it.
        $causer = $activity->causer;

        return [
            'id' => $activity->id,
            'log_name' => $activity->log_name,
            'event' => $activity->event,
            'description' => $activity->description,
            'causer_id' => $activity->causer_id,
            'causer_name' => $causer === null ? __('activity-audit::values.system') : $causer->name,
            'subject_alias' => $subject?->alias ?? (string) $activity->subject_type,
            'subject_label' => $this->subjectLabel($subject),
            'subject_id' => $activity->subject_id,
            // A record that is gone has nowhere to lead: its edit page binds the
            // live row only. The row is still named, without a way in.
            'subject_url' => $this->recordIsReachable($activity)
                ? $subject?->editUrl((string) $activity->subject_id)
                : null,
            'changes' => $this->changes($activity),
            'created_at' => $activity->created_at,
        ];
    }

    /**
     * Whether the row's record can still be opened.
     *
     * The log keeps reading a removed record so the history keeps its name, so
     * absence is not the whole question: a soft deleted record is still there
     * and its edit page will not bind it.
     */
    private function recordIsReachable(Activity $activity): bool
    {
        $record = $activity->subject;

        if ($record === null) {
            return false;
        }

        return ! (method_exists($record, 'trashed') && $record->trashed());
    }

    /**
     * The label is derived, never loaded: a grid of ten rows must not become
     * ten extra queries just to name what each row is about.
     */
    private function subjectLabel(?AuditSubject $subject): string
    {
        $type = $this->resource->subject_type;

        // A row written by hand, without a record behind it, is the panel's
        // own doing rather than a change to one of its records.
        if ($type === null) {
            return __('activity-audit::values.system');
        }

        $label = $subject?->label() ?? class_basename((string) $type);

        return $label.' #'.$this->resource->subject_id;
    }

    /**
     * The field-level diff, whichever way the log stored it.
     *
     * This version of the log keeps the pair in its own column, split under
     * `attributes` and `old`; rows written by an older version kept the same
     * pair in `properties`. Both are read, so old and new rows render alike.
     *
     * @return array<int, array{attribute: string, old: mixed, new: mixed}>
     */
    private function changes(Activity $activity): array
    {
        $changes = collect($activity->attribute_changes ?? $activity->properties);

        $old = (array) $changes->get('old', []);
        $attributes = (array) $changes->get('attributes', []);

        return collect(array_unique([...array_keys($old), ...array_keys($attributes)]))
            ->map(fn (string $attribute): array => [
                'attribute' => $attribute,
                'old' => $old[$attribute] ?? null,
                'new' => $attributes[$attribute] ?? null,
            ])
            ->values()
            ->all();
    }
}
