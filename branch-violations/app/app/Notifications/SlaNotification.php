<?php

namespace App\Notifications;

use App\Models\Violation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SlaNotification extends Notification
{
    public const STAGES = ['review' => ['المراجعة', 'review'], 'response' => ['إفادة الفرع', 'branch response'], 'approval' => ['الاعتماد', 'approval']];

    /** @param string $kind assigned|reminder|overdue|escalated */
    public function __construct(public Violation $v, public string $kind, public int $percent = 0) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /** @return array{0:string,1:string} [ar, en] */
    private function message(): array
    {
        [$sa, $se] = self::STAGES[$this->v->sla_stage] ?? ['', ''];
        $r = $this->v->ref;

        return match ($this->kind) {
            'assigned' => ["المخالفة $r بانتظار إجراءك ($sa)", "$r needs your action ($se)"],
            'reminder' => ["تذكير: استُهلك {$this->percent}% من مدة $sa للمخالفة $r", "Reminder: {$this->percent}% of the $se time used on $r"],
            'overdue' => ["تأخر: تجاوزت المخالفة $r مدة $sa", "Overdue: $r has passed its $se deadline"],
            default => ["تصعيد: المخالفة $r تجاوزت المدة بنسبة {$this->percent}%", "Escalation: $r is at {$this->percent}% of its $se time"],
        };
    }

    public function toArray(object $notifiable): array
    {
        [$ar, $en] = $this->message();

        return [
            'violation_id' => $this->v->id, 'ref' => $this->v->ref, 'kind' => $this->kind, 'stage' => $this->v->sla_stage,
            'percent' => $this->percent, 'message_ar' => $ar, 'message_en' => $en,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        [$ar, $en] = $this->message();

        return (new MailMessage)->subject("$en | $ar")->line($en)->line($ar)->action($this->v->ref, route('violations.show', $this->v));
    }
}
