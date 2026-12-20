<?php

use Bubmap\ActivityAudit\Http\Controllers\AuditLogController;
use Illuminate\Support\Facades\Route;

/*
 * The trail as JSON.
 *
 * Where it lives and who may read it are the host's decisions, so the prefix,
 * the name prefix and the middleware all come from config.
 */
Route::middleware(config('audit.middleware'))
    ->prefix(config('audit.path'))
    ->name(config('audit.name_prefix'))
    ->group(function (): void {
        // The record route is registered first, so the bare list is never read
        // as a record's history.
        Route::get('audit-log/subject/{subject}/{id}', [AuditLogController::class, 'forSubject'])
            ->name('audit-log.subject')
            ->whereNumber('id');

        Route::get('audit-log', [AuditLogController::class, 'index'])->name('audit-log.index');
    });
