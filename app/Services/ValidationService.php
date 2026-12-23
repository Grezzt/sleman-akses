<?php

namespace App\Services;

use App\Models\User;
use App\Models\Validation;
use App\Notifications\ReportStatusNotification;
use App\Repositories\Contracts\MapLocationRepositoryInterface;
use App\Repositories\Contracts\ValidationRepositoryInterface;
use Throwable;

class ValidationService
{
    public function __construct(
        private readonly ValidationRepositoryInterface $validations,
        private readonly MapLocationRepositoryInterface $mapLocations,
        private readonly PushNotificationService $pushNotifications
    ) {}

    public function validate(Validation $validation, array $data, User $admin): Validation
    {
        try {
            $status = $data['approval_status'] ?? $data['status'] ?? null;
            $note = $data['evaluation_note'] ?? $data['note'] ?? null;

            if (empty($status)) {
                throw new \RuntimeException('Approval status is required.');
            }

            $payload = [
                'user_id' => $admin->id,
                'approval_status' => $status,
                'evaluation_note' => $note,
                'validation_date' => now(),
            ];

            $validation = $this->validations->update($validation, $payload);

            if ($validation->approval_status === 'approved') {
                $validation->loadMissing('report');

                if (!$validation->report) {
                    throw new \RuntimeException('Validation report not found.');
                }

                $mapPayload = [
                    'place_name' => $data['place_name'] ?? null,
                    'address' => $data['address'] ?? null,
                    'status' => $data['status'] ?? null,
                    'facility_type' => $data['facility_type'] ?? null,
                ];

                $this->mapLocations->upsertFromReport($validation, $validation->report, $mapPayload);
            } else {
                $this->mapLocations->deleteByValidationId($validation->id);
            }

            $validation->loadMissing('report.user');
            $report = $validation->report;

            if (
                $report?->user &&
                in_array($validation->approval_status, ['approved', 'rejected'], true)
            ) {
                try {
                    $report->user->notify(new ReportStatusNotification(
                        $report,
                        $validation->approval_status,
                        $validation->evaluation_note
                    ));

                    $approved = $validation->approval_status === 'approved';
                    $this->pushNotifications->sendToUser(
                        $report->user,
                        $approved ? 'Laporan Disetujui' : 'Laporan Ditolak',
                        $approved
                            ? 'Laporan Anda telah disetujui dan dipublikasikan ke peta.'
                            : 'Laporan Anda ditolak.' . ($validation->evaluation_note ? ' Catatan: ' . $validation->evaluation_note : ''),
                        [
                            'type' => 'report_status',
                            'report_id' => (string) $report->id,
                            'status' => $validation->approval_status,
                        ]
                    );
                } catch (Throwable) {
                    // Notification failure must not roll back a valid decision.
                }
            }

            return $validation;
        } catch (Throwable $e) {
            if ($e instanceof \RuntimeException) {
                throw $e;
            }

            throw new \RuntimeException('Failed to validate report.', 0, $e);
        }
    }
}
