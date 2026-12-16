<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {}

    public function __invoke(Request $request): View
    {
        $user = $request->user();

        if ($user->is_admin) {
            return view('dashboard.admin', $this->dashboardService->adminData());
        }

        return view('dashboard.user', $this->dashboardService->userData($user));
    }
}
