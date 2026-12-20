<?php

namespace Bubmap\ActivityAudit\QueryBuilder\Filters;

use Bubmap\ActivityAudit\AuditSubjectRegistry;
use Illuminate\Database\Eloquent\Builder;
use Spatie\QueryBuilder\Filters\Filter;

/**
 * Filters by audit alias, which is what a facet posts.
 *
 * The column stores the class name, so the alias is mapped back. An alias the
 * registry does not know matches nothing rather than everything.
 */
class SubjectTypeFilter implements Filter
{
    public function __construct(
        protected AuditSubjectRegistry $subjects,
    ) {}

    /**
     * {@inheritDoc}
     */
    public function __invoke(Builder $query, mixed $value, string $property): void
    {
        $aliases = is_array($value) ? $value : explode(',', (string) $value);

        $types = collect($aliases)
            ->map(fn (mixed $alias): ?string => $this->subjects->classFor((string) $alias))
            ->filter()
            ->values()
            ->all();

        if ($types === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->whereIn('subject_type', $types);
    }
}
