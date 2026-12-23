<?php

namespace App\Services;

use App\Models\FacilityConfirmation;
use App\Models\MapLocation;
use App\Models\User;
use App\Notifications\CommunityRecommendationNotification;
use App\Repositories\Contracts\FacilityConfirmationRepositoryInterface;
use App\Repositories\Contracts\MapLocationRepositoryInterface;
use App\Services\Crdt\LwwRegister;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Throwable;

class FacilityConfirmationService
{
    public function __construct(
        private readonly FacilityConfirmationRepositoryInterface $confirmations,
        private readonly MapLocationRepositoryInterface $mapLocations
    ) {}

    public function threshold(): int
    {
        return max(1, (int) config('services.community.recommendation_threshold', 3));
    }

    /**
     * @return array{confirmation:FacilityConfirmation, accepted:bool, created:bool, idempotent:bool}
     */
    public function submit(int $userId, array $data): array
    {
        try {
            $uuid = trim((string) ($data['uuid'] ?? ''));

            if ($uuid !== '') {
                $existingByUuid = $this->confirmations->findByUuid($uuid);
                if ($existingByUuid) {
                    return [
                        'confirmation' => $existingByUuid,
                        'accepted' => false,
                        'created' => false,
                        'idempotent' => true,
                    ];
                }
            }

            $location = $this->mapLocations->findWithDetails((int) $data['map_location_id']);

            if (!$location || $location->status === 'inactive' || !$location->publish_date) {
                throw new \RuntimeException('Fasilitas tidak ditemukan atau sudah tidak aktif.');
            }

            $status = (string) ($data['status'] ?? '');
            if (!in_array($status, ['still_valid', 'changed'], true)) {
                throw new \RuntimeException('Status konfirmasi tidak valid.');
            }

            $comment = isset($data['comment']) ? trim((string) $data['comment']) : null;
            if ($comment === '') {
                $comment = null;
            }

            $incomingClock = LwwRegister::normalizeClock($data['crdt_clock'] ?? 0);
            $incomingNodeId = LwwRegister::normalizeNodeId($data['crdt_node_id'] ?? null);

            $existing = $this->confirmations->findByLocationAndUser($location->id, $userId);

            if ($existing) {
                $accepted = LwwRegister::shouldAccept(
                    $incomingClock,
                    $incomingNodeId,
                    (int) $existing->crdt_clock,
                    $existing->crdt_node_id
                );

                if (!$accepted) {
                    return [
                        'confirmation' => $existing,
                        'accepted' => false,
                        'created' => false,
                        'idempotent' => false,
                    ];
                }

                $confirmation = $this->confirmations->update($existing, [
                    'uuid' => $uuid !== '' ? $uuid : $existing->uuid,
                    'status' => $status,
                    'comment' => $comment,
                    'photo_url' => $data['photo_url'] ?? null,
                    'crdt_clock' => $incomingClock,
                    'crdt_node_id' => $incomingNodeId,
                ]);

                $this->syncRecommendationState($location->fresh(), null, true);

                return [
                    'confirmation' => $confirmation,
                    'accepted' => true,
                    'created' => false,
                    'idempotent' => false,
                ];
            }

            $confirmation = $this->confirmations->create([
                'uuid' => $uuid !== '' ? $uuid : (string) \Illuminate\Support\Str::uuid(),
                'map_location_id' => $location->id,
                'user_id' => $userId,
                'status' => $status,
                'comment' => $comment,
                'photo_url' => $data['photo_url'] ?? null,
                'is_visible' => true,
                'crdt_clock' => $incomingClock,
                'crdt_node_id' => $incomingNodeId,
            ]);

            $this->syncRecommendationState($location->fresh(), null, true);

            return [
                'confirmation' => $confirmation,
                'accepted' => true,
                'created' => true,
                'idempotent' => false,
            ];
        } catch (Throwable $e) {
            if ($e instanceof \RuntimeException) {
                throw $e;
            }

            throw new \RuntimeException('Failed to submit facility confirmation.', 0, $e);
        }
    }

    /**
     * @return array{summary:array<string,int>, comments:array<int, array<string,mixed>>}
     */
    public function getCommunity(int $mapLocationId): array
    {
        $location = $this->mapLocations->findWithDetails($mapLocationId);

        if (!$location || $location->status === 'inactive' || !$location->publish_date) {
            throw new \RuntimeException('Fasilitas tidak ditemukan atau sudah tidak aktif.');
        }

        $summary = $this->confirmations->getCommunitySummary($location->id);
        $comments = $this->confirmations->getVisibleComments($location->id)
            ->map(fn (FacilityConfirmation $item) => [
                'id' => $item->id,
                'status' => $item->status,
                'comment' => $item->comment,
                'photo_url' => $item->photo_url,
                'author_name' => $this->displayName($item->user?->full_name),
                'created_at' => $item->created_at?->toIso8601String(),
                'updated_at' => $item->updated_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return [
            'summary' => $summary,
            'comments' => $comments,
        ];
    }

    public function getAdminList(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->confirmations->getAdminList($filters, $perPage);
    }

    public function getRecommendations(): Collection
    {
        return $this->confirmations->getRecommendations($this->threshold());
    }

    public function toggleVisibility(int $id, User $admin): FacilityConfirmation
    {
        $confirmation = $this->confirmations->findWithRelations($id);

        if (!$confirmation) {
            throw new \RuntimeException('Konfirmasi komunitas tidak ditemukan.');
        }

        if ($confirmation->is_visible) {
            $confirmation = $this->confirmations->update($confirmation, [
                'is_visible' => false,
                'hidden_by' => $admin->id,
                'hidden_at' => now(),
            ]);
        } else {
            $confirmation = $this->confirmations->update($confirmation, [
                'is_visible' => true,
                'hidden_by' => null,
                'hidden_at' => null,
            ]);
        }

        $location = $this->mapLocations->findWithDetails($confirmation->map_location_id);
        if ($location) {
            $this->syncRecommendationState($location, null, true);
        }

        return $confirmation;
    }

    public function syncRecommendationState(MapLocation $location, ?int $changedCount = null, bool $notify = true): void
    {
        $count = $changedCount ?? $this->confirmations->getChangedConfirmationCount($location->id);
        $threshold = $this->threshold();

        if ($count >= $threshold) {
            if (!$location->community_recommended_at) {
                $location->community_recommended_at = now();
                $location->save();

                if ($notify) {
                    $admins = User::query()
                        ->where('role', 'admin')
                        ->where('is_active', true)
                        ->get();

                    foreach ($admins as $admin) {
                        $admin->notify(new CommunityRecommendationNotification($location, $count));
                    }
                }
            }

            return;
        }

        if ($location->community_recommended_at) {
            $location->community_recommended_at = null;
            $location->save();
        }
    }

    private function displayName(?string $fullName): string
    {
        $name = trim((string) $fullName);

        if ($name === '') {
            return 'Pengguna';
        }

        $parts = preg_split('/\s+/', $name) ?: [];
        $first = $parts[0] ?? $name;

        if (count($parts) > 1) {
            $last = end($parts);
            return $first . ' ' . strtoupper(mb_substr((string) $last, 0, 1)) . '.';
        }

        return $first;
    }
}
