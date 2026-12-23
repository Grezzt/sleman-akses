<?php

namespace App\Repositories;

use App\Models\FacilityConfirmation;
use App\Models\MapLocation;
use App\Repositories\Contracts\FacilityConfirmationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class FacilityConfirmationRepository implements FacilityConfirmationRepositoryInterface
{
    public function findByUuid(string $uuid): ?FacilityConfirmation
    {
        return FacilityConfirmation::with(['mapLocation', 'user'])
            ->where('uuid', $uuid)
            ->first();
    }

    public function findByLocationAndUser(int $mapLocationId, int $userId): ?FacilityConfirmation
    {
        return FacilityConfirmation::with(['mapLocation', 'user'])
            ->where('map_location_id', $mapLocationId)
            ->where('user_id', $userId)
            ->first();
    }

    public function findWithRelations(int $id): ?FacilityConfirmation
    {
        return FacilityConfirmation::with(['mapLocation', 'user', 'hiddenBy'])->find($id);
    }

    public function create(array $data): FacilityConfirmation
    {
        return FacilityConfirmation::create($data);
    }

    public function update(FacilityConfirmation $confirmation, array $data): FacilityConfirmation
    {
        $confirmation->fill($data);
        $confirmation->save();

        return $confirmation;
    }

    public function getCommunitySummary(int $mapLocationId): array
    {
        $rows = FacilityConfirmation::query()
            ->where('map_location_id', $mapLocationId)
            ->where('is_visible', true)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $stillValid = (int) ($rows['still_valid'] ?? 0);
        $changed = (int) ($rows['changed'] ?? 0);

        $commentCount = FacilityConfirmation::query()
            ->where('map_location_id', $mapLocationId)
            ->where('is_visible', true)
            ->whereNotNull('comment')
            ->where('comment', '!=', '')
            ->count();

        return [
            'still_valid_count' => $stillValid,
            'changed_count' => $changed,
            'comment_count' => $commentCount,
            'total_confirmations' => $stillValid + $changed,
        ];
    }

    public function getVisibleComments(int $mapLocationId, int $limit = 50): Collection
    {
        return FacilityConfirmation::with('user')
            ->where('map_location_id', $mapLocationId)
            ->where('is_visible', true)
            ->where(function ($query) {
                $query->where(function ($q) {
                    $q->whereNotNull('comment')->where('comment', '!=', '');
                })->orWhereNotNull('photo_url');
            })
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function getAdminList(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return FacilityConfirmation::with(['mapLocation', 'user', 'hiddenBy'])
            ->when(isset($filters['status']) && $filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->when(isset($filters['visibility']) && $filters['visibility'] !== '', function ($q) use ($filters) {
                $q->where('is_visible', $filters['visibility'] === 'visible');
            })
            ->orderByRaw("FIELD(status, 'changed', 'still_valid')")
            ->orderByDesc('updated_at')
            ->paginate($perPage);
    }

    public function getRecommendations(int $threshold): Collection
    {
        return MapLocation::query()
            ->where('status', '!=', 'inactive')
            ->whereNotNull('publish_date')
            ->withCount([
                'confirmations as changed_count' => fn ($q) => $q->where('is_visible', true)->where('status', 'changed'),
                'confirmations as still_valid_count' => fn ($q) => $q->where('is_visible', true)->where('status', 'still_valid'),
            ])
            ->having('changed_count', '>=', $threshold)
            ->orderByDesc('changed_count')
            ->orderBy('place_name')
            ->get();
    }

    public function getChangedConfirmationCount(int $mapLocationId): int
    {
        return FacilityConfirmation::query()
            ->where('map_location_id', $mapLocationId)
            ->where('is_visible', true)
            ->where('status', 'changed')
            ->count();
    }
}
