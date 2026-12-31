<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminDashboard;
use App\Support\Rinova;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($request->boolean('refresh')) {
            AdminDashboard::flush();
        }

        $data = AdminDashboard::data();

        return view('admin.dashboard', array_merge(
            AdminDashboard::lists($user),
            [
                'stats' => $data['stats'],
                'chart' => $data['chart'],
                'monthLabel' => $data['month_label'],
                'generatedAt' => $data['generated_at'],
                'lines' => Rinova::lines(),
                'me' => $user,
            ]
        ));
    }
}