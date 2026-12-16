<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\DecideLeaveRequest;
use App\Models\LeaveRequest;
use App\Services\LeaveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LeaveRequestController extends Controller
{
    public function __construct(
        private readonly LeaveService $leaveService,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();

        $requests = LeaveRequest::query()
            ->with(['user', 'leaveType', 'decider'])
            ->when(
                in_array($status, [
                    LeaveRequest::STATUS_PENDING,
                    LeaveRequest::STATUS_APPROVED,
                    LeaveRequest::STATUS_REJECTED,
                ], true),
                fn ($query) => $query->where('status', $status)
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.leave-requests.index', [
            'requests' => $requests,
            'status' => $status,
        ]);
    }

    public function approve(DecideLeaveRequest $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        Gate::authorize('decide', $leaveRequest);

        $this->leaveService->approve(
            $leaveRequest,
            $request->user(),
            $request->validated('admin_remarks')
        );

        return redirect()
            ->route('admin.leave-requests.index')
            ->with('status', 'Permohonan cuti telah diluluskan.');
    }

    public function reject(DecideLeaveRequest $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        Gate::authorize('decide', $leaveRequest);

        $this->leaveService->reject(
            $leaveRequest,
            $request->user(),
            $request->validated('admin_remarks')
        );

        return redirect()
            ->route('admin.leave-requests.index')
            ->with('status', 'Permohonan cuti telah ditolak.');
    }
}
