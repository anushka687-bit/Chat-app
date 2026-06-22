<?php

/**
 * Broadcast an event without failing the HTTP request when Reverb is unavailable.
 */
function broadcast_safe(mixed $event, bool $toOthers = false): void
{
    try {
        $pending = broadcast($event);

        if ($pending === null) {
            return;
        }

        if ($toOthers) {
            $pending->toOthers();
        }

        // Dispatch now so PendingBroadcast::__destruct runs inside this try block.
        unset($pending);
    } catch (\Throwable $e) {
        report($e);
    }
}
