<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\Reply;
use App\Models\Confession;

class ReplyToSenderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $reply;
    public $confession;

    public function __construct(Reply $reply, Confession $confession)
    {
        $this->reply = $reply;
        $this->confession = $confession;
    }

    public function build()
    {
        return $this->subject('Response to your anonymous confession')
                    ->view('emails.reply_to_sender')
                    ->with([
                        'replyText' => $this->reply->reply,
                        'confessionText' => $this->confession->message,
                    ]);
    }
}
