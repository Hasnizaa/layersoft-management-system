<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Claim\DecideClaimRequest;
use App\Models\Claim;
use App\Services\ClaimService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ClaimController extends Controller
{
    public function __construct(
        private readonly ClaimService $claimService,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();

        $claims = Claim::query()
            ->with(['user', 'decider'])
            ->withCount('items')
            ->when(
                in_array($status, [
                    Claim::STATUS_PENDING,
                    Claim::STATUS_APPROVED,
                    Claim::STATUS_REJECTED,
                ], true),
                fn ($query) => $query->where('status', $status)
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.claims.index', [
            'claims' => $claims,
            'status' => $status,
        ]);
    }

    public function show(Claim $claim): View
    {
        Gate::authorize('view', $claim);
        $claim->load(['user', 'items', 'decider']);

        return view('admin.claims.show', [
            'claim' => $claim,
        ]);
    }

    public function approve(DecideClaimRequest $request, Claim $claim): RedirectResponse
    {
        Gate::authorize('decide', $claim);

        $this->claimService->decide(
            $claim,
            $request->user(),
            Claim::STATUS_APPROVED,
            $request->validated('admin_remarks')
        );

        return redirect()
            ->route('admin.claims.show', $claim)
            ->with('status', 'Tuntutan telah diluluskan.');
    }

    public function reject(DecideClaimRequest $request, Claim $claim): RedirectResponse
    {
        Gate::authorize('decide', $claim);

        $this->claimService->decide(
            $claim,
            $request->user(),
            Claim::STATUS_REJECTED,
            $request->validated('admin_remarks')
        );

        return redirect()
            ->route('admin.claims.show', $claim)
            ->with('status', 'Tuntutan telah ditolak.');
    }
}
