<?php

namespace App\Notifications;

use App\Models\Report;
use Illuminate\Notifications\Notification;

class ReportStatusNotification extends Notification
{
    public function __construct(
        public readonly Report $report,
        public readonly string $status,
        public readonly ?string $note = null
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $approved = $this->status === 'approved';

        return [
            'type' => 'report_status',
            'title' => $approved ? 'Laporan Disetujui' : 'Laporan Ditolak',
            'message' => $approved
                ? 'Laporan Anda telah disetujui dan dipublikasikan ke peta.'
                : 'Laporan Anda ditolak.' . ($this->note ? ' Catatan: ' . $this->note : ''),
            'report_id' => $this->report->id,
            'status' => $this->status,
            'evaluation_note' => $this->note,
        ];
    }
}
