<?php

namespace App\Repositories;

use App\Models\FacilityFeedback;
use App\Models\FacilityFeedbackCategory;
use App\Repositories\Contracts\FacilityFeedbackRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class FacilityFeedbackRepository implements FacilityFeedbackRepositoryInterface
{
    public function getCategories(): Collection
    {
        return FacilityFeedbackCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function findByUuid(string $uuid): ?FacilityFeedback
    {
        return FacilityFeedback::with(['mapLocation', 'user', 'admin'])
            ->where('uuid', $uuid)
            ->first();
    }

    public function create(array $data): FacilityFeedback
    {
        return FacilityFeedback::create($data);
    }

    public function findWithRelations(int $id): ?FacilityFeedback
    {
        return FacilityFeedback::with([
            'mapLocation.validation.report',
            'mapLocation.histories.actor',
            'user',
            'admin',
        ])->find($id);
    }

    public function getByUser(int $userId, int $perPage = 10): LengthAwarePaginator
    {
        return FacilityFeedback::with(['mapLocation', 'admin'])
            ->where('user_id', $userId)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function getForAdmin(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return FacilityFeedback::with(['mapLocation', 'user', 'admin'])
            ->when(!empty($filters['status']), fn ($query) => $query->where('status', $filters['status']))
            ->when(!empty($filters['category']), fn ($query) => $query->whereJsonContains('categories', $filters['category']))
            ->when(!empty($filters['map_location_id']), fn ($query) => $query->where('map_location_id', (int) $filters['map_location_id']))
            ->orderByRaw("FIELD(status, 'pending', 'approved', 'rejected')")
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function update(FacilityFeedback $feedback, array $data): FacilityFeedback
    {
        $feedback->fill($data);
        $feedback->save();

        return $feedback;
    }

    public function pendingCount(): int
    {
        return FacilityFeedback::query()->where('status', 'pending')->count();
    }
}
