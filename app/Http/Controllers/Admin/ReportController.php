<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LeafletStatus;
use App\Enums\VerificationMethod;
use App\Enums\VerificationResult;
use App\Http\Controllers\Controller;
use App\Models\LeafletCategory;
use App\Services\AuditLogger;
use App\Services\LeafletService;
use App\Services\LeafletWorkflowService;
use App\Services\Reports\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(): View
    {
        $this->authorize('reports.view');

        return view('admin.reports.index', ['types' => ReportService::TYPES]);
    }

    public function show(Request $request, string $type, LeafletService $leaflets, LeafletWorkflowService $workflow): View
    {
        $this->authorize('reports.view');
        abort_unless(isset(ReportService::TYPES[$type]), 404);
        $workflow->syncScheduledStatuses();

        $filters = $this->filters($request);
        $definition = $this->reports->definition($type);
        $records = $this->reports->query($type, $filters)->paginate(25)->withQueryString();

        return view('admin.reports.show', [
            'definition' => $definition,
            'filters' => $filters,
            'records' => $records,
            'rows' => $records->getCollection()->map(fn ($r) => $this->reports->row($type, $r)),
            'categories' => LeafletCategory::query()->orderBy('name')->get(),
            'departments' => $leaflets->departments(),
            'statuses' => LeafletStatus::options(),
            'results' => VerificationResult::options(),
            'methods' => VerificationMethod::options(),
            'actions' => ReportService::APPROVAL_ACTIONS,
        ]);
    }

    public function csv(Request $request, string $type, AuditLogger $audit): StreamedResponse
    {
        $this->authorize('reports.view');
        abort_unless(isset(ReportService::TYPES[$type]), 404);

        $filters = $this->filters($request);
        $definition = $this->reports->definition($type);
        $audit->log('report.exported', "Exported {$definition['title']} (CSV)", null, ['filters' => array_filter($filters)]);

        $filename = $type.'-report-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($type, $filters, $definition) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows characters correctly
            fputcsv($out, $definition['columns'], escape: '\\');
            foreach ($this->reports->query($type, $filters)->lazy(500) as $record) {
                fputcsv($out, array_map([$this, 'csvSafe'], $this->reports->row($type, $record)), escape: '\\');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function pdf(Request $request, string $type, AuditLogger $audit): Response
    {
        $this->authorize('reports.view');
        abort_unless(isset(ReportService::TYPES[$type]), 404);

        $filters = $this->filters($request);
        $definition = $this->reports->definition($type);
        $records = $this->reports->query($type, $filters)->limit(2000)->get();
        $audit->log('report.exported', "Exported {$definition['title']} (PDF)", null, ['filters' => array_filter($filters)]);

        $pdf = Pdf::loadView('pdf.report', [
            'definition' => $definition,
            'rows' => $records->map(fn ($r) => $this->reports->row($type, $r)),
            'appliedFilters' => $this->reports->describeFilters($filters),
            'truncated' => $records->count() >= 2000,
            'generatedBy' => $request->user()->name,
        ])->setPaper('a4', count($definition['columns']) > 6 ? 'landscape' : 'portrait');

        return $pdf->download($type.'-report-'.now()->format('Ymd-His').'.pdf');
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'category' => ['nullable', 'string', 'max:140'],
            'status' => ['nullable', 'in:'.implode(',', array_keys(LeafletStatus::options()))],
            'department' => ['nullable', 'string', 'max:150'],
            'result' => ['nullable', 'in:'.implode(',', array_keys(VerificationResult::options()))],
            'method' => ['nullable', 'in:'.implode(',', array_keys(VerificationMethod::options()))],
            'action' => ['nullable', 'in:'.implode(',', array_keys(ReportService::APPROVAL_ACTIONS))],
        ]);
    }

    /** Neutralise spreadsheet formula injection (cells starting with = + - @). */
    private function csvSafe(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
