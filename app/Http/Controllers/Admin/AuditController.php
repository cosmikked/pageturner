<?php

namespace App\Http\Controllers\Admin;

use App\Exports\RowsExport;
use App\Http\Controllers\Controller;
use App\Models\Audit;
use App\Models\User;
use App\Services\AuditTrailService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AuditController extends Controller
{
    public function index(Request $request, AuditTrailService $auditTrailService)
    {
        $filters = $this->validatedFilters($request);
        $query = $auditTrailService->buildAuditQuery($filters);

        $audits = (clone $query)->paginate(20)->withQueryString();
        $users = User::query()->orderBy('name')->get(['id', 'name', 'email']);
        $summaryQuery = $auditTrailService->buildAuditQuery([]);

        return view('admin.audits.index', [
            'audits' => $audits,
            'filters' => $filters,
            'users' => $users,
            'eventOptions' => Audit::query()->select('event')->distinct()->orderBy('event')->pluck('event'),
            'modelOptions' => Audit::query()->select('auditable_type')->distinct()->orderBy('auditable_type')->pluck('auditable_type'),
            'summary' => [
                'total' => (clone $summaryQuery)->count(),
                'critical' => (clone $summaryQuery)->where(function ($query): void {
                    foreach (config('audit.critical_events', []) as $event) {
                        $query->orWhere('event', $event);
                    }

                    $query->orWhere('tags', 'like', '%critical%');
                })->count(),
                'today' => (clone $summaryQuery)->whereDate('created_at', today())->count(),
                'filtered' => $audits->total(),
            ],
        ]);
    }

    public function show(Audit $audit, AuditTrailService $auditTrailService)
    {
        $audit->load('user');

        return view('admin.audits.show', [
            'audit' => $audit,
            'diffRows' => $auditTrailService->buildDiffRows($audit),
            'metadata' => $auditTrailService->sanitizeValues($audit->metadata ?? []),
        ]);
    }

    public function exportCsv(Request $request, AuditTrailService $auditTrailService): BinaryFileResponse
    {
        $filters = $this->validatedFilters($request);
        $rows = $auditTrailService->exportRows($auditTrailService->buildAuditQuery($filters)->limit(2000)->get());

        $auditTrailService->record('audit_trail_exported', Audit::class, [], [
            'format' => 'csv',
            'row_count' => count($rows),
        ], ['filters' => $filters], ['security'], $request->user(), 0);

        return Excel::download(
            new RowsExport([
                array_keys($rows[0] ?? ['id' => '', 'event' => '', 'user' => '', 'auditable_type' => '', 'auditable_id' => '', 'old_values' => '', 'new_values' => '', 'metadata' => '', 'ip_address' => '', 'url' => '', 'created_at' => '', 'checksum' => '']),
                ...array_map('array_values', $rows),
            ]),
            'audit-trail.csv',
            \Maatwebsite\Excel\Excel::CSV
        );
    }

    public function exportPdf(Request $request, AuditTrailService $auditTrailService)
    {
        $filters = $this->validatedFilters($request);
        $audits = $auditTrailService->buildAuditQuery($filters)->limit(500)->get();
        $rows = $auditTrailService->exportRows($audits);

        $auditTrailService->record('audit_trail_exported', Audit::class, [], [
            'format' => 'pdf',
            'row_count' => count($rows),
        ], ['filters' => $filters], ['security'], $request->user(), 0);

        $pdf = Pdf::loadView('admin.audits.export-pdf', [
            'rows' => $rows,
            'generatedAt' => now(),
        ]);

        return response()->download(
            tap(storage_path('app/temp-audit-export.pdf'), fn (string $path) => file_put_contents($path, $pdf->output())),
            'audit-trail.pdf'
        )->deleteFileAfterSend(true);
    }

    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'event' => ['nullable', 'string', 'max:255'],
            'auditable_type' => ['nullable', 'string', 'max:255'],
            'auditable_id' => ['nullable', 'string', 'max:255'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'critical_only' => ['nullable', 'boolean'],
        ]);
    }
}
