<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminTaskNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class NotificationController extends Controller
{
    public function index(Request $request, AdminTaskNotificationService $notificationService): JsonResponse
    {
        Gate::authorize('view-admin-dashboard');

        return response()->json(
            $notificationService->feedForUser($request->user(), min(max($request->integer('limit', 10), 1), 25))
        );
    }

    public function markRead(Request $request, string $notificationId): JsonResponse
    {
        Gate::authorize('view-admin-dashboard');

        $notification = $request->user()->notifications()->findOrFail($notificationId);

        if (! $notification->read_at) {
            $notification->markAsRead();
        }

        return response()->json(['status' => 'ok']);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        Gate::authorize('view-admin-dashboard');

        $request->user()->unreadNotifications()->update([
            'read_at' => now(),
        ]);

        return response()->json(['status' => 'ok']);
    }
}
