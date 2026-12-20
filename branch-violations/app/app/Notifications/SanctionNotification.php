<?php

namespace App\Notifications;

use App\Models\Branch;
use App\Models\SanctionLevel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SanctionNotification extends Notification
{
    public function __construct(public Branch $branch, public SanctionLevel $level, public int $points) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray(object $notifiable): array
    {
        $ar = "الفرع {$this->branch->city_ar} - {$this->branch->name_ar} وصل إلى {$this->points} نقطة: {$this->level->label_ar}";
        $en = "Branch {$this->branch->city_en} - {$this->branch->name_en} reached {$this->points} points: {$this->level->label_en}";

        return [
            'kind' => 'sanction', 'branch_id' => $this->branch->id, 'level_id' => $this->level->id, 'points' => $this->points,
            'refer_hr' => $this->level->refer_hr, 'violation_id' => null, 'message_ar' => $ar, 'message_en' => $en,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $d = $this->toArray($notifiable);

        return (new MailMessage)->subject($d['message_en'].' | '.$d['message_ar'])->line($d['message_en'])->line($d['message_ar'])
            ->action('Standings', route('penalties.branch', $this->branch));
    }
}
