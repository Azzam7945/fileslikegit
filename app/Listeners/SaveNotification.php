<?php

namespace App\Listeners;

use App\Models\Notification;
use App\Models\UserNotification;
use App\Events\CheckOutNotification;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;

class SaveNotification
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(CheckOutNotification $event): void
    {
        $notification = Notification::create([
            'title' => $event->title,
            'description' => $event->body,
            'is_general' => false, 
        ]);    
        foreach ($event->receivers as $receiver) {
            UserNotification::create([
                'user_id' => $receiver->id,
                'notification_id' => $notification->id,
            ]);
        }
    
    
    }
}
