<?php

namespace App\Services;

use App\Repositories\Contracts\MapLocationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Throwable;
use App\Models\MapLocation;

class MapLocationService
{
    public function __construct(private readonly MapLocationRepositoryInterface $mapLocations) {}

    public function getPublished(): Collection
    {
        try {
            return $this->mapLocations->getAllPublished();
        } catch (Throwable $e) {
            if ($e instanceof \RuntimeException) {
                throw $e;
            }

            throw new \RuntimeException('Failed to fetch map locations.', 0, $e);
        }
    }

    public function getPublishedWithDetails(): Collection
    {
        try {
            return $this->mapLocations->getAllPublished();
        } catch (Throwable $e) {
            if ($e instanceof \RuntimeException) {
                throw $e;
            }

            throw new \RuntimeException('Failed to fetch map location details.', 0, $e);
        }
    }

    public function delete(int $locationId): void
    {
        try {
            $deleted = $this->mapLocations->delete($locationId);

            if (!$deleted) {
                throw new \RuntimeException('Map location not found.');
            }
        } catch (Throwable $e) {
            if ($e instanceof \RuntimeException) {
                throw $e;
            }

            throw new \RuntimeException('Failed to delete map location.', 0, $e);
        }
    }

    public function getDetail(int $id): MapLocation
    {
        try {
            $location = $this->mapLocations->findWithDetails($id);

            if (!$location) {
                throw new \RuntimeException('Map location not found.');
            }

            return $location;
        } catch (Throwable $e) {
            if ($e instanceof \RuntimeException) {
                throw $e;
            }

            throw new \RuntimeException('Failed to fetch map location detail.', 0, $e);
        }
    }

    public function getAllForAdmin(): Collection
    {
        try {
            return $this->mapLocations->getAllForAdmin();
        } catch (Throwable $e) {
            if ($e instanceof \RuntimeException) {
                throw $e;
            }

            throw new \RuntimeException('Failed to fetch all map locations.', 0, $e);
        }
    }

    public function getPublishedPaginated(int $perPage = 10, bool $includeInactive = false): LengthAwarePaginator
    {
        try {
            return $this->mapLocations->getPublishedPaginated($perPage, $includeInactive);
        } catch (Throwable $e) {
            if ($e instanceof \RuntimeException) {
                throw $e;
            }

            throw new \RuntimeException('Failed to fetch paginated map locations.', 0, $e);
        }
    }

    public function toggleStatus(int $id): bool
    {
        try {
            $location = $this->mapLocations->findWithDetails($id);
            if (!$location) {
                throw new \RuntimeException('Map location not found.');
            }

            $newStatus = $location->status === 'active' ? 'inactive' : 'active';
            $extra = $newStatus === 'active'
                ? [
                    'inactive_at' => null,
                    'inactive_reason' => null,
                    'inactive_feedback_id' => null,
                ]
                : [];

            return $this->mapLocations->updateStatus($id, $newStatus, $extra);
        } catch (Throwable $e) {
            if ($e instanceof \RuntimeException) {
                throw $e;
            }

            throw new \RuntimeException('Failed to toggle map location status.', 0, $e);
        }
    }
}
