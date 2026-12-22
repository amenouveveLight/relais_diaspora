<?php

namespace App\Modules\Messaging\Events;

use App\Modules\Messaging\Infrastructure\Models\Message;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class MessageEnvoye implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Message $message,
    ) {}

    public function broadcastOn(): Channel
    {
        return new PrivateChannel('demande.'.$this->message->demande_id);
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->message->id_message,
            'texte' => $this->message->texte,
            'date_creation' => $this->message->date_creation->toIso8601String(),
            'auteur_id' => $this->message->auteur_id,
        ];
    }
}
