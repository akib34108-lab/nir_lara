<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserNotificationController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'filter' => ['sometimes', 'in:all,read,unread'],
        ]);
        $filter = $validated['filter'] ?? 'all';
        $notifications = $request->user()->notifications();

        if ($filter === 'read') {
            $notifications->whereNotNull('read_at');
        } elseif ($filter === 'unread') {
            $notifications->whereNull('read_at');
        }

        return view('notifications.index', [
            'filter' => $filter,
            'notifications' => $notifications->latest()->paginate(15)->withQueryString(),
        ]);
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        $userNotification = $request->user()->notifications()->findOrFail($notification);
        $userNotification->markAsRead();

        return redirect()->to(
            $this->safeLocalUrl($userNotification->data['url'] ?? null)
                ?? route('notifications.index')
        );
    }

    public function markAsRead(Request $request, string $notification): RedirectResponse
    {
        $userNotification = $request->user()->notifications()->findOrFail($notification);
        $userNotification->markAsRead();

        return back()->with('success', 'Notification marked as read.');
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }

    public function destroy(Request $request, string $notification): RedirectResponse
    {
        $request->user()->notifications()->findOrFail($notification)->delete();

        return back()->with('success', 'Notification deleted.');
    }

    public function destroyAll(Request $request): RedirectResponse
    {
        $request->user()->notifications()->delete();

        return back()->with('success', 'All notifications deleted.');
    }

    private function safeLocalUrl(mixed $url): ?string
    {
        if (! is_string($url) || $url === '' || str_contains($url, '\\') || preg_match('/[\r\n]/', $url)) {
            return null;
        }

        $parts = parse_url($url);

        if ($parts === false || isset($parts['scheme']) || isset($parts['host'])) {
            return null;
        }

        $path = $parts['path'] ?? '';
        $decodedPath = rawurldecode($path);

        if (! str_starts_with($path, '/') || str_starts_with($decodedPath, '//') || str_contains($decodedPath, '\\')) {
            return null;
        }

        return $url;
    }
}
