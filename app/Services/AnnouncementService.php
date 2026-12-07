<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\AnnouncementDismissal;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class AnnouncementService
{
    public function getActiveForUser(User $user, ?string $sessionId = null): ?Announcement
    {
        if (! Schema::hasTable('announcements') || ! Schema::hasTable('announcement_dismissals')) {
            return null;
        }

        $user->loadMissing('partner');

        $candidates = Announcement::query()
            ->currentlyActive()
            ->with(['dismissals' => fn ($q) => $q->where('user_id', $user->id)])
            ->orderByDesc('priority')
            ->orderByDesc('id')
            ->get();

        foreach ($candidates as $announcement) {
            if ($announcement->shouldDisplayForUser($user, $sessionId)) {
                return $announcement;
            }
        }

        return null;
    }

    public function dismiss(Announcement $announcement, User $user, ?string $sessionId = null): AnnouncementDismissal
    {
        $dismissal = AnnouncementDismissal::query()->firstOrNew([
            'announcement_id' => $announcement->id,
            'user_id' => $user->id,
        ]);

        $dismissal->dismissed_at = now();
        $dismissal->last_session_id = $sessionId;
        $dismissal->view_count = ((int) $dismissal->view_count) + 1;
        $dismissal->save();

        return $dismissal;
    }
}
