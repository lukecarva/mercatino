<?php

namespace App\Notifications;

use App\Models\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/** Para o destinatário de uma nova mensagem no chat. */
class NewMessageNotification extends Notification
{
    use Queueable;

    public function __construct(public Message $message) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $sender  = $this->message->sender->name ?? 'Alguém';
        $preview = Str::limit($this->message->body, 60);

        return [
            'kind'            => 'new_message',
            'message'         => "Nova mensagem de {$sender}: \"{$preview}\"",
            'url'             => '/mensagens',
            'conversation_id' => $this->message->conversation_id,
        ];
    }
}
