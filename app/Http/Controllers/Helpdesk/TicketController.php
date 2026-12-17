<?php

namespace App\Http\Controllers\Helpdesk;

use App\Http\Controllers\Controller;
use App\Http\Requests\Helpdesk\PublicReplyRequest;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;
use App\Services\HelpdeskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketController extends Controller
{
    public function __construct(private readonly HelpdeskService $helpdeskService) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Ticket::class);
        $user = $request->user();

        $filters = $request->only(['tab', 'status', 'priority', 'category_id', 'assigned_to', 'search', 'sort']);
        $tickets = $this->helpdeskService->paginateTickets($user, $filters);
        $counts = $this->helpdeskService->statusCounts($user);

        return view('helpdesk.index', [
            'tickets' => $tickets,
            'counts' => $counts,
            'filters' => $filters,
            'categories' => $this->helpdeskService->categoriesForSelect(),
            'statuses' => config('helpdesk.statuses', []),
            'priorities' => config('helpdesk.priorities', []),
            'agents' => $user->is_admin ? User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']) : collect(),
        ]);
    }

    public function show(Ticket $ticket): View
    {
        Gate::authorize('view', $ticket);

        $ticket->load([
            'category', 'assignee', 'customer',
            'replies.user', 'replies.attachments',
            'attachments' => fn ($q) => $q->whereNull('ticket_reply_id'),
            'activities.user',
        ]);

        return view('helpdesk.show', [
            'ticket' => $ticket,
            'statuses' => config('helpdesk.statuses', []),
            'priorities' => config('helpdesk.priorities', []),
            'categories' => $this->helpdeskService->categoriesForSelect(),
            'agents' => request()->user()->is_admin ? User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']) : collect(),
            'cannedResponses' => $this->helpdeskService->cannedResponses(),
        ]);
    }

    public function update(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('update', $ticket);
        $user = $request->user();

        $rules = [
            'status' => ['nullable', 'string', 'in:'.implode(',', array_keys(config('helpdesk.statuses', [])))],
            'priority' => ['nullable', 'string', 'in:'.implode(',', array_keys(config('helpdesk.priorities', [])))],
            'category_id' => ['nullable', 'integer', 'exists:ticket_categories,id'],
        ];
        if ($user->is_admin) {
            $rules['assigned_to'] = ['nullable', 'integer', 'exists:users,id'];
        }

        $data = $request->validate($rules);

        if (! $user->is_admin) {
            unset($data['assigned_to']);
        }

        if ($ticket->isClosed() && ! $user->is_admin) {
            abort(403);
        }

        $this->helpdeskService->updateTicket($ticket, $data, $user);

        return back()->with('status', __('helpdesk.ticket_updated'));
    }

    public function reply(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('update', $ticket);
        if ($ticket->isClosed()) {
            return back()->withErrors(['body' => __('helpdesk.ticket_closed_cannot_reply')]);
        }

        $maxFiles = (int) config('helpdesk.attachments.max_files', 5);
        $maxKb = (int) config('helpdesk.attachments.max_kb', 10240);
        $mimes = implode(',', (array) config('helpdesk.attachments.mimes', []));
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:10000'],
            'type' => ['required', 'string', 'in:staff,internal_note'],
            'status' => ['nullable', 'string', 'in:'.implode(',', array_keys(config('helpdesk.statuses', [])))],
            'attachments' => ['nullable', 'array', 'max:'.$maxFiles],
            'attachments.*' => ['file', 'max:'.$maxKb, 'mimes:'.$mimes],
        ]);

        $files = $request->file('attachments', []);
        $this->helpdeskService->addStaffReply(
            $ticket,
            $request->user(),
            $validated['body'],
            $validated['type'],
            $validated['status'] ?? null,
            is_array($files) ? $files : []
        );

        return back()->with('status', __('helpdesk.reply_sent'));
    }

    public function reopen(Ticket $ticket): RedirectResponse
    {
        abort_unless(request()->user()->is_admin, 403);
        Gate::authorize('update', $ticket);
        $this->helpdeskService->reopen($ticket, request()->user());
        return back()->with('status', __('helpdesk.ticket_reopened'));
    }

    public function attachment(Ticket $ticket, TicketAttachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $ticket);
        abort_unless((int) $attachment->ticket_id === (int) $ticket->id, 404);
        abort_unless($attachment->path && Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }
}
