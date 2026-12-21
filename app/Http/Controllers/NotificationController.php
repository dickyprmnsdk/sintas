<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\ListingRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The signed-in user's own notifications. Nobody can read or mark another
 * user's notifications: every query goes through `$request->user()`.
 */
class NotificationController extends Controller
{
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();

        $notifications = $request->user()->notifications()
            ->when($search !== '', fn ($query) => $query->where('data', 'like', "%{$search}%"))
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (DatabaseNotification $notification): array => [
                'id' => $notification->id,
                'message' => $notification->data['message'] ?? '',
                'params' => $notification->data['params'] ?? [],
                'url' => $notification->data['url'] ?? null,
                'read_at' => $notification->read_at?->toIso8601String(),
                'created_at' => $notification->created_at?->toIso8601String(),
            ]);

        return Inertia::render('notifications/index', [
            'notifications' => $notifications,
            'filters' => $request->filters(),
        ]);
    }

    /**
     * Mark one notification read, then follow its link when it has one.
     */
    public function read(Request $request, string $notification): RedirectResponse
    {
        /** @var DatabaseNotification $found */
        $found = $request->user()->notifications()->whereKey($notification)->firstOrFail();

        $found->markAsRead();

        $url = $found->data['url'] ?? null;

        return is_string($url) && str_starts_with($url, '/') ? redirect($url) : back();
    }

    /**
     * Delete the ticked notifications; IDs of other users' notifications are
     * simply not found.
     */
    public function destroyMany(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['string', 'uuid'],
        ])['ids'];

        $request->user()->notifications()->whereKey($ids)->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.notificationsDeleted']);

        return back();
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
