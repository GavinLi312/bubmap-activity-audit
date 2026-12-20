<?php

namespace Bubmap\ActivityAudit;

use Illuminate\Database\Eloquent\Model;

/**
 * One auditable model, named by a stable alias.
 *
 * The alias is what URLs, facets and the "record" column speak, so renaming a
 * class never strands the history written under the old name.
 */
final readonly class AuditSubject
{
    public function __construct(
        public string $alias,
        public string $modelClass,
        public string $labelKey,
        public ?string $editRoute = null,
    ) {}

    public function label(): string
    {
        return __($this->labelKey);
    }

    /**
     * The page the record is curated on, when the record has one of its own.
     *
     * A review edited inside its place has no URL that names the review alone,
     * so its edit route stays null and the row offers no way in.
     */
    public function editUrl(Model|string|int $subject): ?string
    {
        if ($this->editRoute === null) {
            return null;
        }

        $key = $subject instanceof Model ? $subject->getKey() : $subject;

        return route($this->editRoute, $key);
    }
}
