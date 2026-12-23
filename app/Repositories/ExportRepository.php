<?php

namespace App\Repositories;

use App\Models\MapLocation;
use App\Models\Report;
use App\Models\Validation;
use App\Repositories\Contracts\ExportRepositoryInterface;
use Illuminate\Support\Collection;

class ExportRepository implements ExportRepositoryInterface
{
    public function getReportRows(array $filters = []): Collection
    {
        return Report::with(['user', 'details.category', 'validation.mapLocation'])
            ->when(!empty($filters['start_date']), fn ($query) => $query->whereDate('timestamp', '>=', $filters['start_date']))
            ->when(!empty($filters['end_date']), fn ($query) => $query->whereDate('timestamp', '<=', $filters['end_date']))
            ->orderByDesc('timestamp')
            ->get()
            ->map(function (Report $report) {
                $details = $report->details ?? collect();
                $available = $details
                    ->filter(fn ($detail) => (bool) $detail->availability_status)
                    ->map(fn ($detail) => $detail->category?->facility_name)
                    ->filter()
                    ->values()
                    ->implode('; ');
                $unavailable = $details
                    ->filter(fn ($detail) => !(bool) $detail->availability_status)
                    ->map(fn ($detail) => $detail->category?->facility_name)
                    ->filter()
                    ->values()
                    ->implode('; ');

                $validation = $report->validation;
                $location = $validation?->mapLocation;

                return [
                    'report_id' => $report->id,
                    'uuid' => $report->uuid,
                    'reporter_name' => $report->user?->full_name,
                    'reporter_email' => $report->user?->email,
                    'latitude' => $report->latitude,
                    'longitude' => $report->longitude,
                    'photo_url' => $report->photo_url,
                    'timestamp' => $report->timestamp?->toDateTimeString(),
                    'validation_status' => $validation?->approval_status ?? 'pending',
                    'evaluation_note' => $validation?->evaluation_note,
                    'place_name' => $location?->place_name,
                    'address' => $location?->address,
                    'facility_type' => $location?->facility_type,
                    'map_status' => $location?->status,
                    'publish_date' => $location?->publish_date?->toDateTimeString(),
                    'available_facilities' => $available,
                    'unavailable_facilities' => $unavailable,
                ];
            });
    }

    public function getPublishedLocations(array $filters = []): Collection
    {
        return MapLocation::with([
            'validation.report.user',
            'validation.report.details.category',
        ])
            ->whereNotNull('publish_date')
            ->where('status', '!=', 'inactive')
            ->when(!empty($filters['start_date']), fn ($query) => $query->whereDate('publish_date', '>=', $filters['start_date']))
            ->when(!empty($filters['end_date']), fn ($query) => $query->whereDate('publish_date', '<=', $filters['end_date']))
            ->orderBy('place_name')
            ->get();
    }

    public function getValidationStatusCounts(array $filters = []): array
    {
        $rows = Validation::query()
            ->when(
                !empty($filters['start_date']) || !empty($filters['end_date']),
                function ($query) use ($filters) {
                    $query->whereHas('report', function ($reportQuery) use ($filters) {
                        $reportQuery
                            ->when(!empty($filters['start_date']), fn ($q) => $q->whereDate('timestamp', '>=', $filters['start_date']))
                            ->when(!empty($filters['end_date']), fn ($q) => $q->whereDate('timestamp', '<=', $filters['end_date']));
                    });
                }
            )
            ->selectRaw('approval_status, COUNT(*) as total')
            ->groupBy('approval_status')
            ->pluck('total', 'approval_status')
            ->all();

        return [
            'pending' => (int) ($rows['pending'] ?? 0),
            'approved' => (int) ($rows['approved'] ?? 0),
            'rejected' => (int) ($rows['rejected'] ?? 0),
        ];
    }
}
