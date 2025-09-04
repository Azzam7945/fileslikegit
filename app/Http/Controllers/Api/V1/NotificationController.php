<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use App\Http\Resources\NotificationResource;
use App\Http\Resources\V1\NotificationResources;

class NotificationController extends Controller
{
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    public function getNotifications(Request $request)
    {
        $take = (int) $request->take ; // Default to 10 if `take` is not provided
        $page = (int) $request->page - 1;  // Default to 0 if `page` is not provided

        $data = $this->notificationService->getNotifications($take, $page);

        return $this->successResponse(__('data_retrieved'), [
            'notifications' => NotificationResources::collection($data['notifications']),
            'paginate' => $data['paginate'],
        ]);
    }
}
