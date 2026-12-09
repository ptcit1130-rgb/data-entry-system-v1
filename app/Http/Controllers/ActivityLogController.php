<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Spatie\Activitylog\Models\Activity;

class ActivityLogController extends Controller
{
    public function index()
    {
        $tenant = app(\App\Support\CurrentTenant::class);

        $logs = Activity::with('causer:id,name')
            ->when($tenant->restricts(), fn($q) => $q->whereHasMorph(
                'causer',
                [\App\Models\User::class],
                fn($u) => $u->where('tenant_branch_id', $tenant->scopeBranchId())
            ))
            ->latest()->limit(500)->get()
            ->map(fn($a) => [
                'id'                => $a->id,
                'log_name'          => $a->log_name,
                'description'       => $a->description,
                'event'             => $a->event,
                'subject_type'      => $a->subject_type ? class_basename($a->subject_type) : null,
                'subject_id'        => $a->subject_id,
                'causer'            => $a->causer?->name,
                'properties'        => $a->properties,
                'created_at'        => $a->created_at,
                'attribute_changes' => $a->attribute_changes,
            ]);

        return Inertia::render('activity-log/page', ['activity_logs' => $logs]);
    }
}
