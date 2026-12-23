<?php

namespace App\Services;

use App\Models\FacilityFeedback;
use App\Models\MapLocation;
use App\Models\MapLocationHistory;
use App\Models\User;
use App\Notifications\FacilityFeedbackStatusNotification;
use App\Repositories\Contracts\FacilityFeedbackRepositoryInterface;
use App\Repositories\Contracts\MapLocationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class FacilityFeedbackService
{
    public function __construct(
        private readonly FacilityFeedbackRepositoryInterface $feedbacks,
        private readonly MapLocationRepositoryInterface $mapLocations,
        private readonly PushNotificationService $pushNotifications
    ) {}

    public function getCategories(): Collection
    {
        return $this->feedbacks->getCategories();
    }

    public function submit(int $userId, array $data): FacilityFeedback
    {
        try {
            $uuid = trim((string) ($data['uuid'] ?? ''));

            if ($uuid !== '') {
                $existing = $this->feedbacks->findByUuid($uuid);
                if ($existing) {
                    return $existing;
                }
            }

            $location = $this->mapLocations->findWithDetails((int) $data['map_location_id']);

            if (!$location || $location->status === 'inactive' || !$location->publish_date) {
                throw new \RuntimeException('Fasilitas tidak ditemukan atau sudah tidak aktif.');
            }

            $categories = array_values(array_unique(array_filter(array_map(
                fn ($value) => trim((string) $value),
                (array) ($data['categories'] ?? [])
            ))));

            if ($categories === []) {
                throw new \RuntimeException('Pilih minimal satu kategori pengaduan.');
            }

            $validCodes = $this->feedbacks->getCategories()->pluck('code')->all();
            $invalid = array_diff($categories, $validCodes);
            if ($invalid !== []) {
                throw new \RuntimeException('Kategori pengaduan tidak valid.');
            }

            $note = isset($data['note']) ? trim((string) $data['note']) : null;
            if ($note === '') {
                $note = null;
            }

            return $this->feedbacks->create([
                'uuid' => $uuid !== '' ? $uuid : (string) \Illuminate\Support\Str::uuid(),
                'map_location_id' => $location->id,
                'user_id' => $userId,
                'categories' => $categories,
                'note' => $note,
                'photo_url' => $data['photo_url'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'status' => 'pending',
                'crdt_clock' => max(0, (int) ($data['crdt_clock'] ?? 0)),
                'crdt_node_id' => isset($data['crdt_node_id']) ? substr(trim((string) $data['crdt_node_id']), 0, 100) : null,
            ]);
        } catch (Throwable $e) {
            if ($e instanceof \RuntimeException) {
                throw $e;
            }

            throw new \RuntimeException('Failed to submit facility feedback.', 0, $e);
        }
    }

    public function getByUser(int $userId, int $perPage = 10): LengthAwarePaginator
    {
        return $this->feedbacks->getByUser($userId, $perPage);
    }

    public function getForAdmin(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->feedbacks->getForAdmin($filters, $perPage);
    }

    public function findForAdmin(int $id): FacilityFeedback
    {
        $feedback = $this->feedbacks->findWithRelations($id);

        if (!$feedback) {
            throw new \RuntimeException('Pengaduan tidak ditemukan.');
        }

        return $feedback;
    }

    public function approve(FacilityFeedback $feedback, User $admin, array $data = []): FacilityFeedback
    {
        try {
            return DB::transaction(function () use ($feedback, $admin, $data) {
                $feedback = $this->feedbacks->findWithRelations($feedback->id) ?? $feedback;
                $location = $feedback->mapLocation;

                if (!$location) {
                    throw new \RuntimeException('Fasilitas terkait tidak ditemukan.');
                }

                $categoryActions = $this->feedbacks->getCategories()
                    ->whereIn('code', $feedback->categories ?? [])
                    ->pluck('action_type', 'code')
                    ->all();

                $defaultDeactivate = collect($feedback->categories ?? [])
                    ->contains(fn ($code) => ($categoryActions[$code] ?? 'review') === 'deactivate');

                $deactivate = array_key_exists('deactivate', $data)
                    ? filter_var($data['deactivate'], FILTER_VALIDATE_BOOLEAN)
                    : $defaultDeactivate;

                $usePhotoDefault = $feedback->photo_url
                    && collect($feedback->categories ?? [])->contains(
                        fn ($code) => ($categoryActions[$code] ?? 'review') === 'update_photo'
                    );

                $useFeedbackPhoto = array_key_exists('use_feedback_photo', $data)
                    ? filter_var($data['use_feedback_photo'], FILTER_VALIDATE_BOOLEAN)
                    : $usePhotoDefault;

                $before = $this->locationSnapshot($location);
                $updates = [];

                foreach (['place_name', 'address', 'facility_type'] as $field) {
                    if (isset($data[$field]) && trim((string) $data[$field]) !== '') {
                        $updates[$field] = trim((string) $data[$field]);
                    }
                }

                foreach (['latitude', 'longitude'] as $field) {
                    if (isset($data[$field]) && is_numeric($data[$field])) {
                        $updates[$field] = (float) $data[$field];
                    }
                }

                if ($useFeedbackPhoto && !empty($feedback->photo_url)) {
                    $updates['photo_url'] = $feedback->photo_url;
                }

                $action = 'feedback_approved';

                if ($deactivate) {
                    $reason = trim((string) ($data['inactive_reason'] ?? ''));
                    if ($reason === '') {
                        $reason = trim((string) ($feedback->note ?? ''));
                    }
                    if ($reason === '') {
                        $reason = 'Fasilitas dilaporkan tidak ada atau tidak relevan.';
                    }

                    $updates = array_merge($updates, [
                        'status' => 'inactive',
                        'inactive_at' => now(),
                        'inactive_reason' => $reason,
                        'inactive_feedback_id' => $feedback->id,
                    ]);
                    $action = 'deactivated';
                } elseif (array_key_exists('photo_url', $updates)) {
                    $action = 'photo_updated';
                } elseif ($updates !== []) {
                    $action = 'updated';
                }

                if ($updates !== []) {
                    $location->fill($updates);
                    $location->save();

                    MapLocationHistory::create([
                        'map_location_id' => $location->id,
                        'facility_feedback_id' => $feedback->id,
                        'changed_by' => $admin->id,
                        'action' => $action,
                        'before_data' => $before,
                        'after_data' => $this->locationSnapshot($location->fresh()),
                        'note' => $feedback->note,
                    ]);
                }

                $note = isset($data['evaluation_note']) && trim((string) $data['evaluation_note']) !== ''
                    ? trim((string) $data['evaluation_note'])
                    : null;

                $feedback = $this->feedbacks->update($feedback, [
                    'status' => 'approved',
                    'admin_id' => $admin->id,
                    'evaluation_note' => $note,
                    'reviewed_at' => now(),
                ]);

                $this->notifyReporter($feedback->fresh(['user', 'mapLocation']), 'approved');

                return $feedback;
            });
        } catch (Throwable $e) {
            if ($e instanceof \RuntimeException) {
                throw $e;
            }

            throw new \RuntimeException('Failed to approve facility feedback.', 0, $e);
        }
    }

    public function reject(FacilityFeedback $feedback, User $admin, string $note): FacilityFeedback
    {
        try {
            if (trim($note) === '') {
                throw new \RuntimeException('Catatan evaluasi wajib diisi untuk menolak pengaduan.');
            }

            $feedback = $this->feedbacks->update($feedback, [
                'status' => 'rejected',
                'admin_id' => $admin->id,
                'evaluation_note' => trim($note),
                'reviewed_at' => now(),
            ]);

            $this->notifyReporter($feedback->fresh(['user', 'mapLocation']), 'rejected');

            return $feedback;
        } catch (Throwable $e) {
            if ($e instanceof \RuntimeException) {
                throw $e;
            }

            throw new \RuntimeException('Failed to reject facility feedback.', 0, $e);
        }
    }

    public function pendingCount(): int
    {
        return $this->feedbacks->pendingCount();
    }

    /**
     * @return array<string, mixed>
     */
    private function locationSnapshot(MapLocation $location): array
    {
        return [
            'place_name' => $location->place_name,
            'address' => $location->address,
            'status' => $location->status,
            'facility_type' => $location->facility_type,
            'photo_url' => $location->photo_url,
            'latitude' => $location->latitude,
            'longitude' => $location->longitude,
            'inactive_at' => $location->inactive_at?->toIso8601String(),
            'inactive_reason' => $location->inactive_reason,
            'inactive_feedback_id' => $location->inactive_feedback_id,
        ];
    }

    private function notifyReporter(FacilityFeedback $feedback, string $status): void
    {
        $user = $feedback->user;
        if (!$user) {
            return;
        }

        try {
            $user->notify(new FacilityFeedbackStatusNotification(
                $feedback,
                $status,
                $feedback->evaluation_note,
                $feedback->mapLocation?->place_name
            ));

            $approved = $status === 'approved';
            $this->pushNotifications->sendToUser(
                $user,
                $approved ? 'Pengaduan Disetujui' : 'Pengaduan Ditolak',
                $approved
                    ? 'Pengaduan perubahan fasilitas Anda telah disetujui dan ditindaklanjuti.'
                    : 'Pengaduan perubahan fasilitas Anda ditolak.' . ($feedback->evaluation_note ? ' Catatan: ' . $feedback->evaluation_note : ''),
                [
                    'type' => 'facility_feedback_status',
                    'feedback_id' => (string) $feedback->id,
                    'map_location_id' => (string) $feedback->map_location_id,
                    'status' => $status,
                ]
            );
        } catch (Throwable) {
            // Notification failure must not roll back admin decision.
        }
    }
}
