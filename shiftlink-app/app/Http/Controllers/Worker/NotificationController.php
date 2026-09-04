<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Worker\Concerns\ResolvesWorkerProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    use ResolvesWorkerProfile;

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('worker.notifications', [
            'profile' => $this->profile(),
            'notifications' => $user->notifications()->paginate(config('shiftlink.pagination.default')),
            'unread' => $user->unreadNotifications()->count(),
        ]);
    }

    public function markRead(Request $request): RedirectResponse
    {
        $id = $request->input('id');

        if ($id) {
            $request->user()->unreadNotifications()->where('id', $id)->update(['read_at' => now()]);
        } else {
            $request->user()->unreadNotifications()->update(['read_at' => now()]);
        }

        return back()->with('status', $id ? 'Notification marked as read.' : 'All notifications marked as read.');
    }
}
