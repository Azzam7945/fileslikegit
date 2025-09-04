<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CheckOutNotification implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $groupId;
    public $title;
    public $body;
    public $receivers;

    /**
     * Create a new event instance.
     *
     * @param int $groupId
     * @param string $title
     * @param string $body
     */
    public function __construct($groupId, $title, $body,$receivers)
    {
        $this->groupId = $groupId;
        $this->title = $title;
        $this->body = $body;
        $this->receivers = $receivers;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return Channel
     */
    public function broadcastOn()
    {
        return new PrivateChannel('group.' . $this->groupId);
    }

    /**
     * Data to broadcast with the event.
     *
     * @return array
     */
    public function broadcastWith()
    {
        return [
            'group_id' => $this->groupId,
            'title' => $this->title,
            'body' => $this->body,
        ];
    }

    /**
     * Customize the event name for broadcasting.
     *
     * @return string
     */
    public function broadcastAs()
    {
        return 'group-event';
    }
}
