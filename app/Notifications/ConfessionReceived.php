<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use App\Models\Confession;

class ConfessionReceived extends Notification
{
    use Queueable;

    protected $confession;

    public function __construct(Confession $confession)
    {
        $this->confession = $confession;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $confession = $this->confession;

        $mail = (new MailMessage)
                    ->subject('You have received an anonymous confession')
                    ->line('You received a new anonymous confession:')
                    ->line($confession->message);

        if ($confession->email_pengirim) {
            $mail->line('Sender left their email: ' . $confession->email_pengirim);
        }

        return $mail->line('Log in to your account to reply.');
    }
}
