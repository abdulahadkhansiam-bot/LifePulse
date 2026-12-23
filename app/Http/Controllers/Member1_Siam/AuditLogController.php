<?php

namespace App\Http\Controllers\Member1_Siam;

use App\Http\Controllers\Controller;

use App\Models\Member1_Siam\AuditLog;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    /**
     * List audit log entries with filters.
     *
     * Filters supported:
     *  - q          free text on action / entity_label
     *  - action     exact match (e.g. "blood_unit.issue")
     *  - entity     substring of entity_type
     *  - user_id    limit to a specific user
     *  - from       created_at >= Y-m-d
     *  - to         created_at <= Y-m-d
     */
    public function index(Request $request)
    {
        $query = AuditLog::with('user')->latest();

        if ($q = $request->input('q')) {
            $query->where(function ($qq) use ($q) {
                $qq->where('action', 'like', "%{$q}%")
                   ->orWhere('entity_type', 'like', "%{$q}%");
            });
        }
        if ($action = $request->input('action')) {
            $query->where('action', $action);
        }
        if ($entity = $request->input('entity')) {
            $query->where('entity_type', 'like', "%{$entity}%");
        }
        if ($userId = $request->input('user_id')) {
            $query->where('user_id', $userId);
        }
        if ($from = $request->input('from')) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to = $request->input('to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        $logs = $query->paginate(25)->withQueryString();

        // For the filter dropdown - distinct actions present in the log
        $actions = AuditLog::select('action')->distinct()->orderBy('action')->pluck('action');

        return view('member1_siam.audit-logs.index', compact('logs', 'actions'));
    }

    /** Show the before/after diff for one entry. */
    public function show(AuditLog $auditLog)
    {
        $auditLog->load('user');
        return view('member1_siam.audit-logs.show', ['log' => $auditLog]);
    }

    /**
     * Export the current filtered result set as a PDF.
     * Uses barryvdh/laravel-dompdf - loaded in composer.json.
     */
    public function exportPdf(Request $request): Response
    {
        $logs = $this->filteredQuery($request)->latest()->limit(500)->get();

        $pdf = Pdf::loadView('member1_siam.audit-logs.report-pdf', [
            'logs'      => $logs,
            'generated' => now(),
            'filters'   => $request->only(['q','action','entity','user_id','from','to']),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('audit-trail-' . now()->format('Ymd_His') . '.pdf');
    }

    /**
     * Export the current filtered result set as a CSV.
     * Uses native PHP fputcsv - no external dependency.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $filename = 'audit-trail-' . now()->format('Ymd_His') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () {
            $out = fopen('php://output', 'w');
            // BOM so Excel reads UTF-8 correctly
            fputs($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'ID', 'Timestamp', 'User', 'Action', 'Entity',
                'Entity ID', 'Before', 'After', 'IP', 'User Agent',
            ]);

            $this->filteredQuery(request())
                 ->latest()
                 ->chunk(200, function ($logs) use ($out) {
                     foreach ($logs as $log) {
                         fputcsv($out, [
                             $log->id,
                             $log->created_at?->format('Y-m-d H:i:s'),
                             $log->user?->name ?? 'System',
                             $log->action,
                             $log->entity_type ? class_basename($log->entity_type) : '',
                             $log->entity_id,
                             $log->before ? json_encode($log->before) : '',
                             $log->after  ? json_encode($log->after)  : '',
                             $log->ip_address,
                             $log->user_agent,
                         ]);
                     }
                 });

            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    /** Shared query builder for the export endpoints (same filters as index). */
    private function filteredQuery(Request $request)
    {
        $query = AuditLog::with('user');

        if ($q = $request->input('q')) {
            $query->where(function ($qq) use ($q) {
                $qq->where('action', 'like', "%{$q}%")
                   ->orWhere('entity_type', 'like', "%{$q}%");
            });
        }
        if ($action = $request->input('action')) $query->where('action', $action);
        if ($entity = $request->input('entity')) $query->where('entity_type', 'like', "%{$entity}%");
        if ($userId = $request->input('user_id')) $query->where('user_id', $userId);
        if ($from = $request->input('from')) $query->whereDate('created_at', '>=', $from);
        if ($to   = $request->input('to'))   $query->whereDate('created_at', '<=', $to);

        return $query;
    }
}
