<?php

namespace Bubmap\ActivityAudit\QueryBuilder\Filters;

use Illuminate\Database\Eloquent\Builder;
use Spatie\QueryBuilder\Filters\Filter;

class KeywordFilter implements Filter
{
    /**
     * {@inheritDoc}
     */
    public function __invoke(Builder $query, mixed $value, string $property): void
    {
        // The query builder splits filter values on commas, so a keyword with
        // one arrives as an array instead of a string.
        $keyword = trim(is_array($value)
            ? implode(',', array_filter($value, is_scalar(...)))
            : (string) $value);

        if ($keyword === '') {
            return;
        }

        $escaped = addcslashes($keyword, '%_\\');

        $query->where(function (Builder $query) use ($keyword, $escaped): void {
            $query->where('description', 'like', '%'.$escaped.'%')
                // A record is also found by its key, which is how an admin
                // reaches "record 412" from the grid.
                ->orWhere('subject_id', $keyword)
                ->orWhere('log_name', 'like', '%'.$escaped.'%');
        });
    }
}
