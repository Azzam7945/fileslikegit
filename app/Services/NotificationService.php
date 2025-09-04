<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\UserNotification;

class NotificationService
{
    public function getNotifications(int $take, int $page)
    {
        $user = auth()->guard('sanctum')->user();
        $offset = $page * $take;

        if ($user) {
            $userNotificationIds = UserNotification::where('user_id', $user->id)
                ->pluck('notification_id');

            $query = Notification::where('is_general', 1)
                ->orWhereIn('id', $userNotificationIds);
        } else {
            $query = Notification::where('is_general', 1);
        }

        $count = $query->count();
        $notifications = $query->with('userNotifications')
            ->orderBy('id', 'desc')
            ->skip($offset)
            ->take($take)
            ->get();

        return [
            'notifications' => $notifications,
            'paginate' => [
                'current_page' => $page + 1,
                'per_page' => $take,
                'total_pages' => ceil($count / $take),
            ],
        ];
    }
}
