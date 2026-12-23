<?php

namespace App\Services;

use App\Models\Report;
use App\Repositories\Contracts\ModerationRepositoryInterface;
use App\Services\Spatial\DbscanService;
use Illuminate\Support\Collection;

class ModerationService
{
    public const DUPLICATE_RADIUS_METERS = 15.0;
    public const DUPLICATE_WINDOW_HOURS = 24;
    public const RAPID_SUBMISSION_WINDOW_MINUTES = 10;
    public const RAPID_SUBMISSION_LIMIT = 3;

    public function __construct(
        private readonly ModerationRepositoryInterface $moderation,
        private readonly DbscanService $dbscan
    ) {}

    public function assessNewReport(float $latitude, float $longitude, int $userId, ?int $excludeId = null, array $categories = []): array
    {
        $duplicates = $this->findDuplicates(
            $latitude,
            $longitude,
            $excludeId,
            self::DUPLICATE_WINDOW_HOURS,
            self::DUPLICATE_RADIUS_METERS,
            $categories
        );
        $flags = [];

        if ($duplicates !== []) {
            $flags[] = 'duplicate_proximity';
        }

        if (!$this->isInsideSleman($latitude, $longitude)) {
            $flags[] = 'outside_sleman';
        }

        if ($this->moderation->getUserRecentReportCount($userId, self::RAPID_SUBMISSION_WINDOW_MINUTES) >= self::RAPID_SUBMISSION_LIMIT) {
            $flags[] = 'rapid_submission';
        }

        $integrity = $this->contributorIntegrity($userId);

        return [
            'flags' => $flags,
            'duplicate_of_report_id' => $duplicates[0]['report_id'] ?? null,
            'duplicate_distance_m' => $duplicates[0]['distance_m'] ?? null,
            'integrity_score' => $integrity['score'],
        ];
    }

    /**
     * @return array<int, array{report_id:int, distance_m:float, created_at:?string, reporter:?string}>
     */
    public function findDuplicates(float $latitude, float $longitude, ?int $excludeId = null, int $hours = self::DUPLICATE_WINDOW_HOURS, float $radiusMeters = self::DUPLICATE_RADIUS_METERS, array $categories = []): array
    {
        $candidates = $this->moderation->getRecentReports($hours, $excludeId);
        $targetSignature = $this->signatureFromCategoryMap($categories);
        $duplicates = [];

        foreach ($candidates as $candidate) {
            if (!$this->categoryMatches($targetSignature, $candidate)) {
                continue;
            }

            $distance = $this->dbscan->haversineDistance(
                $latitude,
                $longitude,
                (float) $candidate->latitude,
                (float) $candidate->longitude
            );

            if ($distance <= $radiusMeters) {
                $duplicates[] = [
                    'report_id' => $candidate->id,
                    'distance_m' => round($distance, 2),
                    'created_at' => $candidate->created_at?->toIso8601String(),
                    'reporter' => $candidate->user?->full_name,
                ];
            }
        }

        usort($duplicates, fn ($a, $b) => $a['distance_m'] <=> $b['distance_m']);

        return $duplicates;
    }

    private function signatureFromCategoryMap(array $categories): string
    {
        $normalized = [];

        foreach ($categories as $item) {
            if (!is_array($item) || !isset($item['id'])) {
                continue;
            }

            $normalized[(int) $item['id']] = !empty($item['available']);
        }

        if ($normalized === []) {
            return '';
        }

        ksort($normalized);

        return (string) json_encode($normalized);
    }

    private function signatureFromDetails($details): string
    {
        $normalized = [];

        foreach ($details ?? [] as $detail) {
            $categoryId = (int) ($detail->category_id ?? $detail->category?->id ?? 0);

            if ($categoryId <= 0) {
                continue;
            }

            $normalized[$categoryId] = (bool) $detail->availability_status;
        }

        if ($normalized === []) {
            return '';
        }

        ksort($normalized);

        return (string) json_encode($normalized);
    }

    private function categoryMatches(string $targetSignature, $candidate): bool
    {
        if ($targetSignature === '') {
            return true;
        }

        $candidateSignature = $this->signatureFromDetails($candidate->details ?? []);

        // Laporan lama tanpa detail kategori tetap diperiksa berdasarkan radius.
        if ($candidateSignature === '') {
            return true;
        }

        return $targetSignature === $candidateSignature;
    }

    public function contributorIntegrity(int $userId): array
    {
        $stats = $this->moderation->getUserModerationStats($userId);

        return $this->scoreFromStats($stats);
    }

    public function getModerationOverview(int $limit = 100): array
    {
        $reports = $this->moderation->getRecentReportsForAdmin($limit);
        $recentCandidates = $this->moderation->getRecentReports(self::DUPLICATE_WINDOW_HOURS);
        $integrityCache = [];
        $flaggedReports = [];

        foreach ($reports as $report) {
            $flags = [];
            $duplicates = [];
            $reportSignature = $this->signatureFromDetails($report->details ?? []);

            foreach ($recentCandidates as $candidate) {
                if ((int) $candidate->id === (int) $report->id) {
                    continue;
                }

                if (!$this->categoryMatches($reportSignature, $candidate)) {
                    continue;
                }

                $distance = $this->dbscan->haversineDistance(
                    (float) $report->latitude,
                    (float) $report->longitude,
                    (float) $candidate->latitude,
                    (float) $candidate->longitude
                );

                if ($distance <= self::DUPLICATE_RADIUS_METERS) {
                    $duplicates[] = [
                        'report_id' => $candidate->id,
                        'distance_m' => round($distance, 2),
                    ];
                }
            }

            if ($duplicates !== []) {
                $flags[] = 'duplicate_proximity';
            }

            if (!$this->isInsideSleman((float) $report->latitude, (float) $report->longitude)) {
                $flags[] = 'outside_sleman';
            }

            $userId = (int) $report->user_id;
            if (!isset($integrityCache[$userId])) {
                $integrityCache[$userId] = $this->contributorIntegrity($userId);
            }

            $storedFlags = is_array($report->moderation_flags) ? $report->moderation_flags : [];
            $allFlags = array_values(array_unique(array_merge($storedFlags, $flags)));

            if ($allFlags !== [] || $report->duplicate_of_report_id !== null) {
                $flaggedReports[] = [
                    'report' => $report,
                    'flags' => $allFlags,
                    'duplicates' => $duplicates,
                    'integrity' => $integrityCache[$userId],
                ];
            }
        }

        $contributors = $this->moderation->getContributors()->map(function ($user) {
            $stats = [
                'total' => (int) $user->reports_count,
                'approved' => (int) $user->approved_reports_count,
                'rejected' => (int) $user->rejected_reports_count,
                'pending' => max(0, (int) $user->reports_count - (int) $user->approved_reports_count - (int) $user->rejected_reports_count),
                'duplicate_count' => (int) $user->duplicate_reports_count,
            ];

            return [
                'user' => $user,
                'stats' => $stats,
                'integrity' => $this->scoreFromStats($stats),
            ];
        })->values();

        return [
            'flagged_reports' => $flaggedReports,
            'contributors' => $contributors,
            'thresholds' => [
                'duplicate_radius_m' => self::DUPLICATE_RADIUS_METERS,
                'duplicate_window_hours' => self::DUPLICATE_WINDOW_HOURS,
                'rapid_submission_window_minutes' => self::RAPID_SUBMISSION_WINDOW_MINUTES,
                'rapid_submission_limit' => self::RAPID_SUBMISSION_LIMIT,
            ],
        ];
    }

    public function isInsideSleman(float $latitude, float $longitude): bool
    {
        return $latitude >= -7.95 && $latitude <= -7.50 && $longitude >= 110.00 && $longitude <= 110.60;
    }

    private function scoreFromStats(array $stats): array
    {
        $total = (int) ($stats['total'] ?? 0);
        $approved = (int) ($stats['approved'] ?? 0);
        $rejected = (int) ($stats['rejected'] ?? 0);
        $duplicateCount = (int) ($stats['duplicate_count'] ?? 0);
        $reviewed = $approved + $rejected;

        $approvalRate = $reviewed > 0 ? ($approved / $reviewed) : 0.5;
        $activity = min(10, $total);
        $penalty = min(20, $duplicateCount * 5);
        $score = (int) round(max(0, min(100, 50 + ($approvalRate * 30) + $activity - $penalty)));

        $label = $score >= 80 ? 'Tinggi' : ($score >= 60 ? 'Sedang' : 'Rendah');

        return [
            'score' => $score,
            'label' => $label,
            'approval_rate' => $reviewed > 0 ? round($approvalRate * 100, 1) : null,
            'total' => $total,
            'approved' => $approved,
            'rejected' => $rejected,
            'duplicate_count' => $duplicateCount,
        ];
    }
}
