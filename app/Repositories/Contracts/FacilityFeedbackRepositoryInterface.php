<?php

namespace App\Repositories\Contracts;

use App\Models\FacilityFeedback;
use App\Models\FacilityFeedbackCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface FacilityFeedbackRepositoryInterface
{
    public function getCategories(): Collection;

    public function findByUuid(string $uuid): ?FacilityFeedback;

    public function create(array $data): FacilityFeedback;

    public function findWithRelations(int $id): ?FacilityFeedback;

    public function getByUser(int $userId, int $perPage = 10): LengthAwarePaginator;

    public function getForAdmin(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function update(FacilityFeedback $feedback, array $data): FacilityFeedback;

    public function pendingCount(): int;
}
