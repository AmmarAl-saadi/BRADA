<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

class ActivityLogController
{
    public function index(Request $request)
    {
        $query = ActivityLog::with('user')->latest('created_at');

        if ($user = $request->integer('user')) {
            $query->where('user_id', $user);
        }

        if ($action = $request->input('action')) {
            $query->where('action', 'like', $action.'%');
        }

        if ($term = $request->input('q')) {
            $query->where('description', 'like', "%{$term}%");
        }

        if ($from = $request->input('from')) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to = $request->input('to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        return view('admin.activity.index', [
            'logs' => $query->paginate(40)->withQueryString(),
            'staff' => User::staff()->orderBy('name')->get(),
        ]);
    }
}
