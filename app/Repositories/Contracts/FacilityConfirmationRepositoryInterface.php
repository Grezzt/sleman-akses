<?php

namespace App\Repositories\Contracts;

use App\Models\FacilityConfirmation;
use App\Models\MapLocation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface FacilityConfirmationRepositoryInterface
{
    public function findByUuid(string $uuid): ?FacilityConfirmation;

    public function findByLocationAndUser(int $mapLocationId, int $userId): ?FacilityConfirmation;

    public function findWithRelations(int $id): ?FacilityConfirmation;

    public function create(array $data): FacilityConfirmation;

    public function update(FacilityConfirmation $confirmation, array $data): FacilityConfirmation;

    public function getCommunitySummary(int $mapLocationId): array;

    public function getVisibleComments(int $mapLocationId, int $limit = 50): Collection;

    public function getAdminList(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function getRecommendations(int $threshold): Collection;

    public function getChangedConfirmationCount(int $mapLocationId): int;
}
