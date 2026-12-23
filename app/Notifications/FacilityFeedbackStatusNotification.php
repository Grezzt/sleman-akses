<?php

namespace App\Notifications;

use App\Models\FacilityFeedback;
use Illuminate\Notifications\Notification;

class FacilityFeedbackStatusNotification extends Notification
{
    public function __construct(
        public readonly FacilityFeedback $feedback,
        public readonly string $status,
        public readonly ?string $note = null,
        public readonly ?string $placeName = null
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $approved = $this->status === 'approved';
        $place = $this->placeName ? ' pada fasilitas ' . $this->placeName : '';

        return [
            'type' => 'facility_feedback_status',
            'title' => $approved ? 'Pengaduan Disetujui' : 'Pengaduan Ditolak',
            'message' => $approved
                ? 'Pengaduan perubahan fasilitas Anda' . $place . ' telah disetujui dan ditindaklanjuti.'
                : 'Pengaduan perubahan fasilitas Anda' . $place . ' ditolak.' . ($this->note ? ' Catatan: ' . $this->note : ''),
            'feedback_id' => $this->feedback->id,
            'map_location_id' => $this->feedback->map_location_id,
            'status' => $this->status,
            'evaluation_note' => $this->note,
            'place_name' => $this->placeName,
        ];
    }
}
