<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $notifications = $user
            ->notifications()
            ->latest()
            ->paginate(20);

        // Tautan surat dibuat di sini dari letter_id payload, dan hanya
        // untuk surat yang benar-benar bisa dilihat pengguna (bukan
        // terhapus). Payload lama yang masih menyimpan "url" diabaikan.
        $letterIds = collect($notifications->items())
            ->map(fn ($notification) => $notification->data['letter_id'] ?? null)
            ->filter()
            ->unique()
            ->values();

        $accessibleLetterIds = $letterIds->isEmpty()
            ? collect()
            : Letter::query()
                ->visibleTo($user)
                ->whereIn('id', $letterIds)
                ->pluck('id');

        return view('notifications.index', [
            'notifications' => $notifications,
            'accessibleLetterIds' => $accessibleLetterIds,
        ]);
    }

    public function markAsRead(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        $letterId = $notification->data['letter_id'] ?? null;

        $letter = $letterId !== null
            ? Letter::query()->visibleTo($request->user())->find($letterId)
            : null;

        if (! $letter) {
            return redirect()->route('notifications.index')
                ->with('status', 'Surat ini sudah dihapus atau Anda tidak punya akses.');
        }

        return redirect()->route('letters.show', $letter);
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return redirect()->route('notifications.index')
            ->with('status', 'Semua notifikasi telah ditandai telah dibaca.');
    }
}
