<?php

namespace App\Http\Controllers;

use App\Http\Resources\NotificationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * US-14: the in-app notifications page. Every reminder is saved in the
 * "notifications" table, so it stays here even if it was cleared from the
 * phone's notification tray.
 */
class NotificationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        // $user->notifications is ordered newest first by Laravel.
        $notifications = $request->user()->notifications()->get();

        return NotificationResource::collection($notifications)->additional([
            'unread_count' => $request->user()->unreadNotifications()->count(),
            'message' => $notifications->isEmpty() ? __('messages.no_notifications') : null,
        ]);
    }

    /**
     * The number on the notifications icon.
     */
    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json(['unread_count' => $request->user()->unreadNotifications()->count()]);
    }

    public function markAsRead(Request $request, string $notification): JsonResponse
    {
        // Looked up through the user, so you can only mark your own.
        $request->user()->notifications()->findOrFail($notification)->markAsRead();

        return response()->json(['message' => __('messages.notification_read')]);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(['message' => __('messages.notifications_read')]);
    }
}
