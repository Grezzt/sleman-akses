<?php

namespace App\Services;

use App\Repositories\Contracts\ExportRepositoryInterface;
use App\Services\Export\SimplePdfBuilder;
use App\Services\Spatial\DbscanService;

class ReportExportService
{
    public function __construct(
        private readonly ExportRepositoryInterface $exports,
        private readonly DbscanService $dbscanService
    ) {}

    public function exportCsv(array $filters = []): string
    {
        $rows = $this->exports->getReportRows($filters);

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\xEF\xBB\xBF");

        fputcsv($stream, [
            'ID Laporan',
            'UUID',
            'Nama Pelapor',
            'Email Pelapor',
            'Latitude',
            'Longitude',
            'Foto URL',
            'Waktu Laporan',
            'Status Validasi',
            'Catatan Evaluasi',
            'Nama Tempat',
            'Alamat',
            'Tipe Fasilitas',
            'Status Lokasi Peta',
            'Tanggal Publikasi',
            'Fasilitas Tersedia',
            'Fasilitas Tidak Tersedia',
        ]);

        foreach ($rows as $row) {
            fputcsv($stream, [
                $row['report_id'],
                $row['uuid'],
                $row['reporter_name'],
                $row['reporter_email'],
                $row['latitude'],
                $row['longitude'],
                $row['photo_url'],
                $row['timestamp'],
                $row['validation_status'],
                $row['evaluation_note'],
                $row['place_name'],
                $row['address'],
                $row['facility_type'],
                $row['map_status'],
                $row['publish_date'],
                $row['available_facilities'],
                $row['unavailable_facilities'],
            ]);
        }

        rewind($stream);
        $csv = stream_get_contents($stream) ?: '';
        fclose($stream);

        return $csv;
    }

    public function exportGeoJson(array $filters = []): array
    {
        $locations = $this->exports->getPublishedLocations($filters);

        $features = $locations->map(function ($location) {
            $report = $location->validation?->report;
            $facilities = ($report?->details ?? collect())->map(function ($detail) {
                return [
                    'category' => $detail->category?->facility_name,
                    'available' => (bool) $detail->availability_status,
                ];
            })->values()->all();

            return [
                'type' => 'Feature',
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [(float) $location->longitude, (float) $location->latitude],
                ],
                'properties' => [
                    'location_id' => $location->id,
                    'report_id' => $report?->id,
                    'place_name' => $location->place_name,
                    'address' => $location->address,
                    'status' => $location->status,
                    'facility_type' => $location->facility_type,
                    'publish_date' => $location->publish_date?->toIso8601String(),
                    'reporter_name' => $report?->user?->full_name,
                    'photo_url' => $location->photo_url ?: $report?->photo_url,
                    'facilities' => $facilities,
                ],
            ];
        })->values()->all();

        return [
            'type' => 'FeatureCollection',
            'name' => 'sleman_akses_facilities',
            'metadata' => [
                'generated_at' => now()->toIso8601String(),
                'source' => 'Sleman Akses - Kabupaten Sleman',
                'start_date' => $filters['start_date'] ?? null,
                'end_date' => $filters['end_date'] ?? null,
                'total' => count($features),
            ],
            'features' => $features,
        ];
    }

    public function exportPdf(array $filters = []): string
    {
        $stats = $this->exports->getValidationStatusCounts($filters);
        $locations = $this->exports->getPublishedLocations($filters);
        $analysis = $this->dbscanService->run(800.0, 3, $filters);
        $summary = $analysis['summary'] ?? [];
        $kapanewonRows = $analysis['kapanewon'] ?? [];

        $pdf = new SimplePdfBuilder();

        $pdf->heading('LAPORAN SEBARAN FASILITAS AKSESIBEL KABUPATEN SLEMAN');
        $pdf->text('Dokumen Pendukung Keputusan untuk Dinas Sosial Kabupaten Sleman', 10.0, false, [0.29, 0.33, 0.39], 0.0, 15.0, false, 2.0);
        $pdf->text('Dibuat: ' . now()->format('d F Y H:i') . ' WIB', 9.0, false, [0.29, 0.33, 0.39], 0.0, 14.0, false, 6.0);
        if (!empty($filters['start_date']) || !empty($filters['end_date'])) {
            $periodStart = $filters['start_date'] ?? 'awal';
            $periodEnd = $filters['end_date'] ?? 'terkini';
            $pdf->text('Periode data: ' . $periodStart . ' s.d. ' . $periodEnd, 9.0, false, [0.29, 0.33, 0.39], 0.0, 14.0, false, 6.0);
        }
        $pdf->horizontalLine();

        $pdf->sectionTitle('1. Ringkasan Statistik Sistem');
        $totalReports = $stats['pending'] + $stats['approved'] + $stats['rejected'];
        $pdf->text('Total laporan masuk: ' . $totalReports, 9.5, false, [0.05, 0.05, 0.05], 0.0, 14.0, false, 1.0);
        $pdf->text('Laporan menunggu validasi: ' . $stats['pending'], 9.5, false, [0.05, 0.05, 0.05], 0.0, 14.0, false, 1.0);
        $pdf->text('Laporan disetujui: ' . $stats['approved'], 9.5, false, [0.05, 0.05, 0.05], 0.0, 14.0, false, 1.0);
        $pdf->text('Laporan ditolak: ' . $stats['rejected'], 9.5, false, [0.05, 0.05, 0.05], 0.0, 14.0, false, 1.0);
        $pdf->text('Total fasilitas terpublikasi: ' . $locations->count(), 9.5, false, [0.05, 0.05, 0.05], 0.0, 14.0, false, 1.0);
        $pdf->text('Klaster DBSCAN (epsilon 800m, MinPts 3): ' . ($summary['total_clusters'] ?? 0) . ' klaster, ' . ($summary['total_noise_points'] ?? 0) . ' titik terisolir', 9.5, false, [0.05, 0.05, 0.05], 0.0, 14.0, false, 1.0);
        $pdf->text('Kawasan blank spot: ' . ($summary['blank_spot_count'] ?? 0) . ' dari ' . ($summary['total_kapanewon'] ?? 17) . ' kapanewon (' . ($summary['blank_spot_ratio'] ?? 0) . '%)', 9.5, false, [0.05, 0.05, 0.05], 0.0, 14.0, false, 8.0);

        $pdf->sectionTitle('2. Disparitas Fasilitas per Kapanewon');
        $tableRows = [];
        foreach ($kapanewonRows as $row) {
            $tableRows[] = [
                (string) ($row['kapanewon'] ?? '-'),
                (string) ($row['facilities_count'] ?? 0),
                (string) ($row['status_label'] ?? ($row['status'] ?? '-')),
                (string) ($row['accessibility_percentage'] ?? 0) . '%',
                (string) ($row['noise_count'] ?? 0),
            ];
        }
        $pdf->table(
            ['Kapanewon', 'Fasilitas', 'Status Wilayah', 'Aksesibilitas', 'Titik Noise'],
            $tableRows,
            [110.0, 65.0, 190.0, 75.0, 75.0],
            8.0
        );

        $pdf->text('', 6.0, false, [0, 0, 0], 0.0, 8.0);

        $pdf->sectionTitle('3. Daftar Fasilitas Terpublikasi');
        $facilityRows = [];
        foreach ($locations as $index => $location) {
            $facilityRows[] = [
                (string) ($index + 1),
                (string) $location->place_name,
                (string) $location->address,
                (string) $location->facility_type,
                (string) $location->status,
            ];
        }
        if ($facilityRows === []) {
            $pdf->text('Belum ada fasilitas terpublikasi.', 9.0, false, [0.29, 0.33, 0.39]);
        } else {
            $pdf->table(
                ['No', 'Nama Fasilitas', 'Alamat', 'Tipe Fasilitas', 'Status'],
                $facilityRows,
                [30.0, 140.0, 230.0, 85.0, 50.0],
                7.5
            );
        }

        return $pdf->build();
    }
}
