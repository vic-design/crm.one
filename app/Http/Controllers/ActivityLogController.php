<?php

namespace App\Http\Controllers;

use App\Exports\ActivityLogExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Activitylog\Models\Activity;

class ActivityLogController extends Controller
{
    /**
     * Summary of index
     * @param Request $request
     * @return \Inertia\Response
     */
    public function index(Request $request): Response
    {
        $filters = $this->filters($request);
        $perPage = $this->perPage($request);

        // Unified query builder
        $logs = $this->filteredQuery($filters)->paginate($perPage)->withQueryString();

        $selectedLog = $request->integer('log_id')
            ? Activity::with(['causer', 'subject'])->find($request->integer('log_id'))
            : null;

        return Inertia::render('ActivityLog/Index', [
            'logs' => $logs,
            'selectedLog' => $selectedLog,
            'filters' => [...$filters, 'per_page' => $perPage],
            'availableTypes' => Activity::query()->distinct()->orderBy('log_name')->pluck('log_name'),
            'perPageOptions' => config('pagination.per_page_options'),
        ]);
    }

    /**
     * Summary of export
     * @param Request $request
     * @param string $format
     * @return \Illuminate\Http\Response|\Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function export(Request $request, string $format)
    {
        // Whitelist of export formates
        abort_unless(in_array($format, ['pdf', 'csv', 'xlsx'], true), 404);

        $filters = $this->filters($request);
        $filename = 'activity-log-' . now()->format('Y-m-d-H-i-s');

        if ($format === 'pdf') {
            // DomPDF renders into memory, need a period to limit it
            $logs = $this->filteredQuery($filters)->get();

            return Pdf::loadView('exports.activity-log-pdf', compact('logs', 'filters'))
                ->download($filename . '.pdf');
        }

        $writerType = $format === 'csv' ? ExcelFormat::CSV : ExcelFormat::XLSX;

        return Excel::download(new ActivityLogExport($filters), $filename . '.' . $format, $writerType);
    }

    /**
     * Filterв validation for all methods
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    private function filters(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'type' => ['nullable', 'string', 'max:255'],
        ]);

        return [
            'from' => $data['from'] ?? null,
            'to' => $data['to'] ?? null,
            'type' => $data['type'] ?? null,
        ];
    }

    /**
     * per_page only for setted values
     *
     * @param \Illuminate\Http\Request $request
     * @return integer
     */
    private function perPage(Request $request): int
    {
        $perPage = (int) $request->input('per_page', config('pagination.default_per_page'));

        return in_array($perPage, config('pagination.per_page_options'), true)
            ? $perPage
            : (int) config('pagination.default_per_page');
    }

    /**
     * common query with eager-load for all methods
     *
     * @param array $filters
     * @return Object
     */
    private function filteredQuery(array $filters): Object
    {
        return Activity::with(['causer', 'subject'])
            ->when($filters['from'], fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($filters['to'], fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($filters['type'], fn ($q, $t) => $q->where('log_name', $t))
            ->latest();
    }
}
