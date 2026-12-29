<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $userId = (int) $request->query('user_id', 0);
        $action = trim((string) $request->query('action', ''));
        $q = trim((string) $request->query('q', ''));

        $logs = ActivityLog::query()
            ->with('user:id,name,name_bn,role')
            ->when($userId > 0, fn ($query) => $query->where('user_id', $userId))
            ->when($action !== '', fn ($query) => $query->where('action', $action))
            ->when($q !== '', fn ($query) => $query->where('description', 'like', "%{$q}%"))
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        $users = User::query()->orderBy('name')->get(['id', 'name', 'name_bn']);
        $actions = ActivityLog::query()->select('action')->distinct()->orderBy('action')->pluck('action');

        return view('admin.activity-logs.index', compact('logs', 'users', 'actions', 'userId', 'action', 'q'));
    }
}
