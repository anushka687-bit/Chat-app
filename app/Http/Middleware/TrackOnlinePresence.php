<?php

namespace App\Http\Middleware;

use App\Events\UserOnline;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackOnlinePresence
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            $wasOffline = ! $user->is_online;

            // Throttle writes: only touch last_seen_at if more than 30s stale.
            if ($wasOffline || ! $user->last_seen_at || $user->last_seen_at->lt(now()->subSeconds(30))) {
                $user->forceFill(['is_online' => true, 'last_seen_at' => now()])->save();

                if ($wasOffline && $user->online_status_visible) {
                    broadcast_safe(new UserOnline($user), true);
                }
            }
        }

        return $next($request);
    }
}
