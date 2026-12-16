<?php

namespace App\Http\Controllers;

use App\Http\Requests\Claim\StoreClaimRequest;
use App\Http\Requests\Claim\UpdateClaimRequest;
use App\Models\Claim;
use App\Models\ClaimItem;
use App\Services\ClaimService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClaimController extends Controller
{
    public function __construct(
        private readonly ClaimService $claimService,
    ) {}

    public function index(Request $request): View
    {
        $claims = Claim::query()
            ->where('user_id', $request->user()->id)
            ->withCount('items')
            ->latest()
            ->paginate(15);

        return view('claims.index', [
            'claims' => $claims,
        ]);
    }

    public function create(): View
    {
        return view('claims.create');
    }

    public function store(StoreClaimRequest $request): RedirectResponse
    {
        $claim = $this->claimService->createClaim(
            $request->user(),
            $request->validated(),
            $request->file('items', [])
        );

        return redirect()
            ->route('claims.show', $claim)
            ->with('status', 'Tuntutan berjaya dihantar.');
    }

    public function show(Claim $claim): View
    {
        Gate::authorize('view', $claim);
        $claim->load(['items', 'decider']);

        return view('claims.show', [
            'claim' => $claim,
        ]);
    }

    public function edit(Claim $claim): View
    {
        Gate::authorize('update', $claim);
        $claim->load('items');

        return view('claims.edit', [
            'claim' => $claim,
        ]);
    }

    public function update(UpdateClaimRequest $request, Claim $claim): RedirectResponse
    {
        Gate::authorize('update', $claim);

        $this->claimService->updateClaim(
            $claim,
            $request->validated(),
            $request->file('items', [])
        );

        return redirect()
            ->route('claims.show', $claim)
            ->with('status', 'Tuntutan berjaya dikemaskini.');
    }

    public function destroy(Claim $claim): RedirectResponse
    {
        Gate::authorize('delete', $claim);

        $this->claimService->cancelClaim($claim);

        return redirect()
            ->route('modules.claim')
            ->with('status', 'Tuntutan telah dibatalkan.');
    }

    public function downloadReceipt(Claim $claim, ClaimItem $item): StreamedResponse
    {
        Gate::authorize('view', $claim);

        abort_unless($item->claim_id === $claim->id, 404);
        abort_unless(
            $item->receipt_path && Storage::disk('local')->exists($item->receipt_path),
            404
        );

        return Storage::disk('local')->download($item->receipt_path);
    }
}
