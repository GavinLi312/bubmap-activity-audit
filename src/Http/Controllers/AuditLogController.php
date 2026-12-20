<?php

namespace Bubmap\ActivityAudit\Http\Controllers;

use Bubmap\ActivityAudit\AuditSubject;
use Bubmap\ActivityAudit\AuditSubjectRegistry;
use Bubmap\ActivityAudit\Http\Resources\ActivityCollection;
use Bubmap\ActivityAudit\Services\AuditLogService;
use Bubmap\ActivityAudit\Support\ActivityModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;

class AuditLogController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected AuditLogService $auditLogService,
        protected AuditSubjectRegistry $subjects,
    ) {}

    /**
     * The audit grid.
     */
    public function index(): ActivityCollection
    {
        $this->authorize('viewAny', ActivityModel::resolve());

        return ActivityCollection::make($this->auditLogService->search(ActivityModel::query()));
    }

    /**
     * One record's history, as its edit page reads it.
     *
     * The record is addressed by alias, so the URL survives a class rename and
     * an alias the registry does not know is a 404 rather than an empty list.
     *
     * Reading one record's history is the narrower right, so this endpoint asks
     * for it rather than for the whole grid, and asks the record's own policy as
     * well: an account that may not open a record must not be able to read its
     * history by guessing its id.
     */
    public function forSubject(string $subject, string $id): ActivityCollection
    {
        $this->authorize('view', ActivityModel::instance());

        $target = $this->subjects->find($subject);

        abort_if($target === null, 404);

        $this->authorizeRecord($target, $id);

        return ActivityCollection::make($this->auditLogService->forSubject($target, $id));
    }

    /**
     * The record's own policy, which is the narrower right.
     *
     * A host that defines no policy for the record, or a policy without an
     * ability to view it, is left to the permission asked above, so adopting the
     * package does not demand a policy for every audited model. A record that is
     * gone leaves no policy to ask, and the rows it left behind are read under
     * that same permission.
     */
    private function authorizeRecord(AuditSubject $target, string $id): void
    {
        /** @var class-string<Model> $model */
        $model = $target->modelClass;

        $record = $model::query()->find($id);

        if ($record === null) {
            return;
        }

        $policy = Gate::getPolicyFor($record);

        if ($policy === null || ! method_exists($policy, 'view')) {
            return;
        }

        $this->authorize('view', $record);
    }
}
