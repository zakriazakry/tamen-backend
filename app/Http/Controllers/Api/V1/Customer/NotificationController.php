<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\NotificationResource;
use App\Models\Notification;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = Notification::query()
            ->where('user_id', $request->user('customer')->id)
            ->orderByDesc('created_at')
            ->paginate((int) $request->get('per_page', 20));

        return ApiResponse::success(
            NotificationResource::collection($notifications->items()),
            null,
            ApiResponse::meta(
                $notifications->currentPage(),
                $notifications->perPage(),
                $notifications->lastPage(),
                $notifications->total()
            )
        );
    }

    public function unreadCount(Request $request)
    {
        $count = Notification::query()
            ->where('user_id', $request->user('customer')->id)
            ->unread()
            ->count();

        return ApiResponse::success(['unread_count' => $count]);
    }

    public function markRead(Request $request, Notification $notification)
    {
        if ($notification->user_id !== $request->user('customer')->id) {
            return ApiResponse::notFound('الإشعار غير موجود');
        }

        $notification->update(['is_read' => true]);

        return ApiResponse::success(null, 'تم تعليم الإشعار كمقروء');
    }

    public function markAllRead(Request $request)
    {
        Notification::query()
            ->where('user_id', $request->user('customer')->id)
            ->unread()
            ->update(['is_read' => true]);

        return ApiResponse::success(null, 'تم تعليم جميع الإشعارات كمقروءة');
    }
}