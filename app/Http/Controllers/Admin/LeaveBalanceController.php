<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\UpdateLeaveBalanceRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Services\LeaveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaveBalanceController extends Controller
{
    public function __construct(
        private readonly LeaveService $leaveService,
    ) {}

    public function index(Request $request): View
    {
        $year = $request->integer('year', now()->year);
        $leaveTypes = LeaveType::query()->orderBy('id')->get();
        $users = User::query()->orderBy('name')->get();

        $balanceMap = [];
        foreach ($users as $user) {
            $userBalances = $this->leaveService->ensureBalancesForUser($user, $year);
            foreach ($userBalances as $balance) {
                $balanceMap[$user->id][$balance->leave_type_id] = $balance;
            }
        }

        return view('admin.leave-balances.index', [
            'year' => $year,
            'leaveTypes' => $leaveTypes,
            'users' => $users,
            'balanceMap' => $balanceMap,
        ]);
    }

    public function update(UpdateLeaveBalanceRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $this->leaveService->updateEntitledBalances(
            (int) $validated['year'],
            $validated['balances']
        );

        return redirect()
            ->route('admin.leave-balances.index', ['year' => $validated['year']])
            ->with('status', 'Kelayakan baki cuti berjaya dikemaskini.');
    }
}
