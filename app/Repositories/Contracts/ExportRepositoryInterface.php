<?php

namespace App\Repositories\Contracts;

use Illuminate\Support\Collection;

interface ExportRepositoryInterface
{
    public function getReportRows(array $filters = []): Collection;

    public function getPublishedLocations(array $filters = []): Collection;

    public function getValidationStatusCounts(array $filters = []): array;
}
