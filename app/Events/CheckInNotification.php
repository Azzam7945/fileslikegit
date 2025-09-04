<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class CheckInNotification implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $groupId;
    public $title;
    public $body;
    public $receivers;
    /**
     * Create a new event instance.
     */
    public function __construct($groupId,$title,$body,$receivers)
    {
        $this->groupId = $groupId;
        $this->title = $title;
        $this->body = $body;
        $this->receivers = $receivers;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('group.'.$this->groupId)];
    }

    public function broadcastWith(){

        return [
            'group_id' => $this->groupId,
            'title' => $this->title,
            'body' => $this->body,
        ];
    }

    public function broadcastAs(){
        return 'group_event';
}

}