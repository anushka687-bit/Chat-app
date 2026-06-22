<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chat;
use App\Models\Message;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        return view('admin.dashboard', [
            'totalUsers' => User::count(),
            'totalGroups' => Chat::where('type', 'group')->count(),
            'totalMessages' => Message::count(),
            'activeUsers' => User::where('is_online', true)->count(),
            'pendingReports' => Report::where('status', 'pending')->count(),
            'suspendedUsers' => User::where('is_suspended', true)->count(),
        ]);
    }

    public function users(Request $request): View
    {
        $search = $request->query('q');

        $users = User::query()
            ->when($search, fn ($q) => $q
                ->where('username', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"))
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.users', ['users' => $users, 'search' => $search]);
    }

    public function suspendUser(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is_admin, 422, 'Cannot suspend another platform administrator.');

        $user->update(['is_suspended' => true, 'suspended_at' => now()]);

        return back()->with('status', 'user-suspended');
    }

    public function unsuspendUser(User $user): RedirectResponse
    {
        $user->update(['is_suspended' => false, 'suspended_at' => null]);

        return back()->with('status', 'user-unsuspended');
    }

    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is_admin, 422, 'Cannot delete another platform administrator.');
        abort_if($user->id === $request->user()->id, 422, 'You cannot delete your own account here.');

        // Messages remain (sender shown as "Deleted User") per Final Spec
        // section 29: only the user record itself is removed.
        $user->delete();

        return back()->with('status', 'user-deleted');
    }

    public function groups(): View
    {
        $groups = Chat::where('type', 'group')
            ->withCount(['members', 'messages'])
            ->orderByDesc('created_at')
            ->paginate(25);

        return view('admin.groups', ['groups' => $groups]);
    }

    public function reports(Request $request): View
    {
        $status = $request->query('status', 'pending');

        $reports = Report::query()
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->with(['reporter', 'reportedUser', 'reportedMessage'])
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.reports', ['reports' => $reports, 'status' => $status]);
    }

    public function updateReport(Request $request, Report $report): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,reviewed,dismissed'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $report->update([
            ...$validated,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        \App\Models\AppNotification::create([
            'user_id' => $report->reporter_id,
            'type' => 'report_update',
            'data' => ['report_id' => $report->id, 'status' => $validated['status']],
            'created_at' => now(),
        ]);

        return back()->with('status', 'report-updated');
    }

    /** Remove a reported message as a moderation action. */
    public function removeMessage(Report $report): RedirectResponse
    {
        abort_unless($report->reported_message_id, 404);

        $message = Message::find($report->reported_message_id);
        $message?->delete();

        $report->update(['status' => 'reviewed', 'reviewed_at' => now()]);

        return back()->with('status', 'message-removed');
    }
}
