<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'action' => ['nullable', 'string', 'in:' . implode(',', array_keys(ActivityLog::ACTIONS))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $logs = ActivityLog::query()
            ->when($filters['q'] ?? null, function ($query, $q) {
                $query->where(fn ($w) => $w->where('user_label', 'like', "%{$q}%")->orWhere('description', 'like', "%{$q}%"));
            })
            ->when($filters['action'] ?? null, fn ($query, $a) => $query->where('action', $a))
            ->when($filters['from'] ?? null, fn ($query, $d) => $query->where('created_at', '>=', $d . ' 00:00:00'))
            ->when($filters['to'] ?? null, fn ($query, $d) => $query->where('created_at', '<=', $d . ' 23:59:59'))
            ->latest('created_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('activity-logs.index', [
            'logs' => $logs,
            'filters' => $filters,
            'actions' => ActivityLog::ACTIONS,
        ]);
    }
}