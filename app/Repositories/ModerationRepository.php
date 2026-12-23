<?php

namespace App\Repositories;

use App\Models\Report;
use App\Models\User;
use App\Repositories\Contracts\ModerationRepositoryInterface;
use Illuminate\Support\Collection;

class ModerationRepository implements ModerationRepositoryInterface
{
    public function getRecentReports(int $hours, ?int $excludeId = null): Collection
    {
        return Report::query()
            ->with(['user', 'validation', 'details.category'])
            ->when($excludeId, fn ($query) => $query->where('id', '!=', $excludeId))
            ->where('created_at', '>=', now()->subHours($hours))
            ->orderByDesc('created_at')
            ->get();
    }

    public function getRecentReportsForAdmin(int $limit = 100): Collection
    {
        return Report::query()
            ->with(['user', 'details.category', 'validation.mapLocation'])
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    public function getUserModerationStats(int $userId): array
    {
        $reports = Report::query()
            ->with('validation')
            ->where('user_id', $userId)
            ->get();

        return [
            'total' => $reports->count(),
            'approved' => $reports->filter(fn ($r) => $r->validation?->approval_status === 'approved')->count(),
            'rejected' => $reports->filter(fn ($r) => $r->validation?->approval_status === 'rejected')->count(),
            'pending' => $reports->filter(fn ($r) => ($r->validation?->approval_status ?? 'pending') === 'pending')->count(),
            'duplicate_count' => $reports->filter(fn ($r) => $r->duplicate_of_report_id !== null)->count(),
        ];
    }

    public function getUserRecentReportCount(int $userId, int $minutes): int
    {
        return Report::query()
            ->where('user_id', $userId)
            ->where('created_at', '>=', now()->subMinutes($minutes))
            ->count();
    }

    public function getContributors(): Collection
    {
        return User::query()
            ->where('role', 'user')
            ->whereHas('reports')
            ->withCount([
                'reports',
                'reports as approved_reports_count' => fn ($query) => $query->whereHas(
                    'validation',
                    fn ($builder) => $builder->where('approval_status', 'approved')
                ),
                'reports as rejected_reports_count' => fn ($query) => $query->whereHas(
                    'validation',
                    fn ($builder) => $builder->where('approval_status', 'rejected')
                ),
                'reports as duplicate_reports_count' => fn ($query) => $query->whereNotNull('duplicate_of_report_id'),
            ])
            ->orderByDesc('reports_count')
            ->get();
    }
}
