<?php

namespace App\Repositories\Contracts;

use App\Models\Report;
use Illuminate\Support\Collection;

interface ModerationRepositoryInterface
{
    public function getRecentReports(int $hours, ?int $excludeId = null): Collection;

    public function getRecentReportsForAdmin(int $limit = 100): Collection;

    public function getUserModerationStats(int $userId): array;

    public function getUserRecentReportCount(int $userId, int $minutes): int;

    public function getContributors(): Collection;
}
