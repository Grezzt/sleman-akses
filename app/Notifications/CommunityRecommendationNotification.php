<?php

namespace App\Notifications;

use App\Models\MapLocation;
use Illuminate\Notifications\Notification;

class CommunityRecommendationNotification extends Notification
{
    public function __construct(
        public readonly MapLocation $mapLocation,
        public readonly int $changedCount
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
        return [
            'type' => 'community_recommendation',
            'title' => 'Rekomendasi Peninjauan Fasilitas',
            'message' => $this->changedCount . ' pengguna melaporkan kondisi fasilitas ' . $this->mapLocation->place_name . ' sudah berubah. Mohon tinjau untuk ditindaklanjuti.',
            'map_location_id' => $this->mapLocation->id,
            'place_name' => $this->mapLocation->place_name,
            'changed_count' => $this->changedCount,
        ];
    }
}
