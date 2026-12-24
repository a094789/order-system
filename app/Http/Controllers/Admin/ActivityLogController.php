<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\ActivityText;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $search   = $request->input('search');
        $dateFrom = $request->input('date_from', '');
        $dateTo   = $request->input('date_to', '');
        $action   = $request->input('action');

        $query = ActivityLog::latest();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('user_name',   'like', '%'.$search.'%')
                  ->orWhere('user_email','like', '%'.$search.'%')
                  ->orWhere('description','like','%'.$search.'%');
            });
        }
        if ($dateFrom) $query->whereDate('created_at', '>=', $dateFrom);
        if ($dateTo)   $query->whereDate('created_at', '<=', $dateTo);
        if (in_array($action, ['create','update','delete'])) $query->where('action', $action);

        $perPage    = in_array((int)$request->input('per_page'), [20,50,100]) ? (int)$request->input('per_page') : 20;
        $perPageAll = $request->input('per_page') === 'all';

        $logs = $perPageAll
            ? $query->get()
            : $query->paginate($perPage)->withQueryString();

        $texts = ActivityText::forDisplay($perPageAll ? $logs : $logs->items());

        return view('admin.activity-logs.index', compact('logs','texts','search','dateFrom','dateTo','action','perPage','perPageAll'));
    }
}