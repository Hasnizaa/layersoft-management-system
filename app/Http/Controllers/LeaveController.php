<?php

namespace App\Http\Controllers;

use App\Http\Requests\Leave\StoreLeaveRequest;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Services\LeaveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeaveController extends Controller
{
    public function __construct(
        private readonly LeaveService $leaveService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $year = now()->year;
        $balances = $this->leaveService->ensureBalancesForUser($user, $year);

        $requests = LeaveRequest::query()
            ->where('user_id', $user->id)
            ->with(['leaveType', 'decider'])
            ->latest()
            ->paginate(15);

        return view('leave.index', [
            'balances' => $balances,
            'requests' => $requests,
            'year' => $year,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $year = now()->year;
        $balances = $this->leaveService->ensureBalancesForUser($user, $year);
        $leaveTypes = LeaveType::query()->orderBy('id')->get();

        return view('leave.create', [
            'balances' => $balances,
            'leaveTypes' => $leaveTypes,
            'year' => $year,
        ]);
    }

    public function store(StoreLeaveRequest $request): RedirectResponse
    {
        $this->leaveService->submitRequest(
            $request->user(),
            $request->validated(),
            $request->file('attachment')
        );

        return redirect()
            ->route('modules.leave')
            ->with('status', 'Permohonan cuti anda berjaya dihantar.');
    }

    public function destroy(LeaveRequest $leaveRequest): RedirectResponse
    {
        Gate::authorize('cancel', $leaveRequest);

        $this->leaveService->cancel($leaveRequest);

        return redirect()
            ->route('modules.leave')
            ->with('status', 'Permohonan cuti telah dibatalkan.');
    }

    public function downloadAttachment(LeaveRequest $leaveRequest): StreamedResponse
    {
        Gate::authorize('view', $leaveRequest);

        abort_unless(
            $leaveRequest->attachment_path && Storage::disk('local')->exists($leaveRequest->attachment_path),
            404
        );

        return Storage::disk('local')->download($leaveRequest->attachment_path);
    }
}
