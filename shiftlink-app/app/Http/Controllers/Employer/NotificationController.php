<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Employer\Concerns\ResolvesEmployer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    use ResolvesEmployer;

    public function index(Request $request): View
    {
        return view('employer.notifications', [
            'employer' => $this->employer(),
            'notifications' => $request->user()->notifications()->paginate(config('shiftlink.pagination.tables')),
            'unread' => $request->user()->unreadNotifications()->count(),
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
