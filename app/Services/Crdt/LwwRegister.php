<?php

namespace App\Services\Crdt;

class LwwRegister
{
    /**
     * Last-Write-Wins Register: clock lebih besar menang; bila clock sama,
     * node_id dibandingkan secara leksikografis sebagai tie-breaker deterministik.
     */
    public static function shouldAccept(int $incomingClock, ?string $incomingNodeId, int $currentClock, ?string $currentNodeId): bool
    {
        if ($incomingClock !== $currentClock) {
            return $incomingClock > $currentClock;
        }

        return strcmp((string) $incomingNodeId, (string) $currentNodeId) > 0;
    }

    public static function normalizeClock(mixed $value): int
    {
        return max(0, (int) $value);
    }

    public static function normalizeNodeId(mixed $value): ?string
    {
        $nodeId = trim((string) $value);

        if ($nodeId === '') {
            return null;
        }

        return substr($nodeId, 0, 100);
    }
}
