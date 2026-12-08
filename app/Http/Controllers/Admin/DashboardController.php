<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\Admin\DashboardStats;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardStats $stats): View
    {
        $data = $stats->all();

        return view('admin.dashboard', [
            ...$data,
            'recentActivity' => ActivityLog::query()
                ->with('admin:id,name')
                ->latest('id')
                ->limit(10)
                ->get(),
        ]);
    }
}
