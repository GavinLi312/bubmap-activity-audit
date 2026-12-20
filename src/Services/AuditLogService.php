<?php

namespace Bubmap\ActivityAudit\Services;

use Bubmap\ActivityAudit\AuditSubject;
use Bubmap\ActivityAudit\QueryBuilder\Filters\KeywordFilter;
use Bubmap\ActivityAudit\QueryBuilder\Filters\SubjectTypeFilter;
use Bubmap\ActivityAudit\Support\ActivityModel;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Spatie\Activitylog\Models\Activity;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class AuditLogService
{
    /**
     * The audit grid.
     *
     * The causer is eager loaded because every row names it, and the relation
     * includes trashed accounts. The subject is loaded too: whether the record
     * still exists decides whether the row may lead to it, and loading it costs
     * one query per record type present rather than one per row.
     */
    public function search(Builder $query): LengthAwarePaginator|Collection
    {
        return QueryBuilder::for($query->with(['causer', 'subject']))
            ->allowedFilters([
                AllowedFilter::custom('keyword', new KeywordFilter),
                AllowedFilter::exact('event'),
                AllowedFilter::exact('causer_id'),
                // The filter is resolved from the container, which is how it
                // receives the registry.
                AllowedFilter::custom('subject_type', app(SubjectTypeFilter::class)),
            ])
            ->allowedSorts(['id', 'created_at'])
            ->defaultSort('-id')
            ->paginate($this->perPage());
    }

    /**
     * One page of a record's history, newest first, for its edit page.
     *
     * The class name is compared, not the alias, because the column stores
     * what the model reported when the row was written.
     *
     * A record that lives long enough outgrows any single page, and it is the
     * trail's oldest rows, not its newest, that get cut off when a fixed limit
     * is used, so the history is paged instead of truncated.
     *
     * @return LengthAwarePaginator<int, Activity>
     */
    public function forSubject(AuditSubject $subject, string|int $id): LengthAwarePaginator
    {
        return ActivityModel::query()
            ->with(['causer', 'subject'])
            ->where('subject_type', $subject->modelClass)
            ->where('subject_id', $id)
            ->latest('id')
            ->paginate($this->perPage());
    }

    /**
     * The page size asked for, clamped so a request cannot pull the whole
     * history.
     */
    private function perPage(): int
    {
        $requested = request()->input('per_page');

        $perPage = is_scalar($requested) ? (int) $requested : 0;

        if ($perPage < 1) {
            $perPage = (int) config('audit.per_page.default');
        }

        return max(1, min($perPage, (int) config('audit.per_page.max')));
    }
}
