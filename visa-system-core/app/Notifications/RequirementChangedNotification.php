<?php

namespace App\Notifications;

use App\Models\RequirementVersion;
use Illuminate\Notifications\Notification;

class RequirementChangedNotification extends Notification
{
    public function __construct(public RequirementVersion $version, public bool $important) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => ($this->important ? 'Important requirement change: ' : 'Requirement updated: ') . $this->version->requirement->title,
            'requirement_id' => $this->version->requirement_id,
            'version_no' => $this->version->version_no,
            'important' => $this->important,
        ];
    }
}
