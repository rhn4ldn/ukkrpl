<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = ActivityLog::query()
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%' . $request->q . '%';
                $query->where(fn ($w) => $w->where('user_name', 'like', $q)
                    ->orWhere('module', 'like', $q)
                    ->orWhere('description', 'like', $q));
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('activity-logs', compact('logs'));
    }
}
