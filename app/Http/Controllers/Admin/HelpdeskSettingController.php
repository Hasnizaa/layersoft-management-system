<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CannedResponse;
use App\Models\TicketCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HelpdeskSettingController extends Controller
{
    public function index(): View
    {
        return view('helpdesk.admin.settings', [
            'categories' => TicketCategory::query()->orderBy('sort_order')->get(),
            'cannedResponses' => CannedResponse::query()->orderBy('sort_order')->orderBy('title')->get(),
            'publicUrl' => route('helpdesk.public.create'),
            'accepting' => (bool) config('helpdesk.accepting_tickets', true),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:120'],
            'name_ms' => ['required', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
        $data['is_active'] = true;
        $data['sort_order'] = $data['sort_order'] ?? 0;
        TicketCategory::create($data);

        return back()->with('status', __('helpdesk.category_saved'));
    }

    public function updateCategory(Request $request, TicketCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:120'],
            'name_ms' => ['required', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $category->update([
            'name_en' => $data['name_en'],
            'name_ms' => $data['name_ms'],
            'sort_order' => $data['sort_order'] ?? $category->sort_order,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('status', __('helpdesk.category_saved'));
    }

    public function storeCanned(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'body_en' => ['required', 'string', 'max:5000'],
            'body_ms' => ['required', 'string', 'max:5000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
        $data['is_active'] = true;
        $data['sort_order'] = $data['sort_order'] ?? 0;
        CannedResponse::create($data);
        return back()->with('status', __('helpdesk.canned_saved'));
    }

    public function updateCanned(Request $request, CannedResponse $cannedResponse): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'body_en' => ['required', 'string', 'max:5000'],
            'body_ms' => ['required', 'string', 'max:5000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $cannedResponse->update([
            'title' => $data['title'],
            'body_en' => $data['body_en'],
            'body_ms' => $data['body_ms'],
            'sort_order' => $data['sort_order'] ?? $cannedResponse->sort_order,
            'is_active' => $request->boolean('is_active'),
        ]);
        return back()->with('status', __('helpdesk.canned_saved'));
    }

    public function destroyCanned(CannedResponse $cannedResponse): RedirectResponse
    {
        $cannedResponse->delete();
        return back()->with('status', __('helpdesk.canned_deleted'));
    }
}
