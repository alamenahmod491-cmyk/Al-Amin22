<?php

namespace App\Listeners;

use App\Events\RequirementPublished;
use App\Models\User;
use App\Notifications\RequirementChangedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyStaffOfRequirementChange implements ShouldQueue
{
    public function handle(RequirementPublished $event): void
    {
        User::query()->where('is_active', true)
            ->whereHas('role', fn ($q) => $q->whereIn('name', ['super_admin', 'staff']))
            ->each(fn (User $u) => $u->notify(new RequirementChangedNotification($event->version, $event->important)));
    }
}
