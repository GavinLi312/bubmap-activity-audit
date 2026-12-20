<?php

namespace Bubmap\ActivityAudit\Http\Controllers;

use Bubmap\ActivityAudit\AuditSubjectRegistry;
use Bubmap\ActivityAudit\Http\Resources\ActivityCollection;
use Bubmap\ActivityAudit\Services\AuditLogService;
use Bubmap\ActivityAudit\Support\ActivityModel;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Routing\Controller;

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
     * for it rather than for the whole grid.
     */
    public function forSubject(string $subject, string $id): ActivityCollection
    {
        $this->authorize('view', ActivityModel::instance());

        $target = $this->subjects->find($subject);

        abort_if($target === null, 404);

        return ActivityCollection::make($this->auditLogService->forSubject($target, $id));
    }
}
