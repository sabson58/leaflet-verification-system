<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('audit.view');
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'action' => ['nullable', 'string', 'max:60'],
            'user' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        return view('admin.audit.index', [
            'logs' => ActivityLog::query()->with('user')->filter($filters)->latest('created_at')->latest('id')->paginate(25)->withQueryString(),
            'filters' => $filters,
            'actions' => ActivityLog::query()->distinct()->orderBy('action')->pluck('action'),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(ActivityLog $activity): View
    {
        $this->authorize('audit.view');

        return view('admin.audit.show', ['log' => $activity->load('user')]);
    }
}
