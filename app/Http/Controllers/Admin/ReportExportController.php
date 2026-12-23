<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReportExportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReportExportController extends Controller
{
    public function __construct(private readonly ReportExportService $exports) {}

    public function csv(Request $request): Response
    {
        $filters = $this->validatedFilters($request);
        $csv = $this->exports->exportCsv($filters);
        $filename = 'laporan-sleman-akses-' . now()->format('Ymd-His') . '.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function geojson(Request $request): Response
    {
        $filters = $this->validatedFilters($request);
        $payload = json_encode($this->exports->exportGeoJson($filters), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $filename = 'fasilitas-sleman-akses-' . now()->format('Ymd-His') . '.geojson';

        return response($payload ?: '{}', 200, [
            'Content-Type' => 'application/geo+json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function pdf(Request $request): Response
    {
        $filters = $this->validatedFilters($request);
        $pdf = $this->exports->exportPdf($filters);
        $filename = 'laporan-pemda-sleman-akses-' . now()->format('Ymd-His') . '.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    private function validatedFilters(Request $request): array
    {
        $rules = [
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
        ];

        if ($request->filled('start_date')) {
            $rules['end_date'][] = 'after_or_equal:start_date';
        }

        $validated = $request->validate($rules);

        return [
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
        ];
    }
}
