<?php

namespace App\Repositories\Contracts;

use App\Models\MapLocation;
use App\Models\Report;
use App\Models\Validation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface MapLocationRepositoryInterface
{
  public function upsertFromReport(Validation $validation, Report $report, array $mapData): MapLocation;

  public function deleteByValidationId(int $validationId): bool;

  public function getAllPublished(): Collection;

  public function getAllForAdmin(): Collection;

  public function findWithDetails(int $id): ?MapLocation;

  public function getPublishedPaginated(int $perPage = 10, bool $includeInactive = false): LengthAwarePaginator;

  public function updateStatus(int $id, string $status, array $extra = []): bool;

  public function update(MapLocation $location, array $data): MapLocation;

  public function delete(int $id): bool;
}
