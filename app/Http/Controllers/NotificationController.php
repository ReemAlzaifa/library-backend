<?php

namespace App\Http\Controllers;

use App\Http\Requests\Notification\IndexNotificationRequest;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(private readonly NotificationService $notifications)
    {
    }

    public function index(IndexNotificationRequest $request): JsonResponse
    {
        $paginator = $this->notifications->list($request->user(), $request->validated());

        return $this->success([
            'items' => NotificationResource::collection($paginator->getCollection())->resolve(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ], 'OK');
    }

    public function markAsRead(Request $request, Notification $notification): JsonResponse
    {
        $notification = $this->notifications->markAsRead($request->user(), $notification);

        return $this->success((new NotificationResource($notification))->resolve(), 'Marked as read');
    }
}