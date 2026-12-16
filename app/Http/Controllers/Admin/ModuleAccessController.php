<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateModuleAccessRequest;
use App\Models\User;
use App\Services\ModuleAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ModuleAccessController extends Controller
{
    public function __construct(
        private readonly ModuleAccessService $moduleAccessService,
    ) {}

    /**
     * Show the module access matrix for non-admin users.
     */
    public function index(): View
    {
        Gate::authorize('viewAny', User::class);

        return view('admin.access.index', $this->moduleAccessService->getMatrixData());
    }

    /**
     * Save all module access matrix changes.
     */
    public function update(UpdateModuleAccessRequest $request): RedirectResponse
    {
        Gate::authorize('viewAny', User::class);

        $this->moduleAccessService->syncMatrix($request->validated('permissions', []));

        return redirect()
            ->route('admin.access.index')
            ->with('status', 'Akses modul berjaya disimpan.');
    }
}
