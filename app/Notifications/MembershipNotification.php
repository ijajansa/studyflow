<?php
namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** In-app (database) + email notification for admission lifecycle events. */
class MembershipNotification extends Notification
{
    public function __construct(
        public string $title,
        public string $body,
        public ?string $url = null,
        public string $kind = 'membership',
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->title . ' — StudyFlow')->greeting('Namaste ' . $notifiable->name . ',')->line($this->body);
        if ($this->url) $mail->action('Open StudyFlow', url($this->url));
        return $mail->line('Complete silence, your own seat — happy studying!');
    }

    public function toDatabase(object $notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url, 'kind' => $this->kind];
    }
}
