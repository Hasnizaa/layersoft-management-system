<?php

namespace App\Services;

use App\Models\CannedResponse;
use App\Models\Customer;
use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Models\TicketAttachment;
use App\Models\TicketCategory;
use App\Models\TicketReply;
use App\Models\User;
use App\Notifications\TicketAssignedNotification;
use App\Notifications\TicketCreatedNotification;
use App\Notifications\TicketRepliedNotification;
use App\Notifications\TicketStatusUpdatedNotification;
use App\Notifications\TicketTrackingLinkNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class HelpdeskService
{
    public function __construct(
        private readonly NumberSequenceService $numberSequenceService,
        private readonly UploadStorage $uploadStorage,
    ) {}

    public function paginateTickets(User $user, array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = Ticket::query()
            ->with(['category', 'assignee'])
            ->when(! $user->is_admin, fn (Builder $q) => $q->where('assigned_to', $user->id))
            ->when(($filters['tab'] ?? '') === 'unassigned' && $user->is_admin, fn (Builder $q) => $q->whereNull('assigned_to'))
            ->when(($filters['tab'] ?? '') === 'mine', fn (Builder $q) => $q->where('assigned_to', $user->id))
            ->when(($filters['tab'] ?? '') === 'overdue', fn (Builder $q) => $q->overdue())
            ->when(filled($filters['status'] ?? null), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when(filled($filters['priority'] ?? null), fn (Builder $q) => $q->where('priority', $filters['priority']))
            ->when(filled($filters['category_id'] ?? null), fn (Builder $q) => $q->where('category_id', $filters['category_id']))
            ->when(filled($filters['assigned_to'] ?? null) && $user->is_admin, fn (Builder $q) => $q->where('assigned_to', $filters['assigned_to']))
            ->when(filled($filters['search'] ?? null), function (Builder $q) use ($filters) {
                $s = trim((string) $filters['search']);
                $q->where(function (Builder $inner) use ($s) {
                    $inner->where('number', 'like', "%{$s}%")
                        ->orWhere('subject', 'like', "%{$s}%")
                        ->orWhere('requester_email', 'like', "%{$s}%")
                        ->orWhere('requester_name', 'like', "%{$s}%");
                });
            });

        $sort = $filters['sort'] ?? 'latest';
        if ($sort === 'oldest') {
            $query->orderBy('created_at');
        } elseif ($sort === 'priority') {
            $query->orderByRaw("CASE priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'normal' THEN 3 WHEN 'low' THEN 4 ELSE 5 END")->orderByDesc('last_activity_at');
        } else {
            $query->orderByDesc('last_activity_at')->orderByDesc('id');
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function statusCounts(User $user): array
    {
        $base = Ticket::query()->when(! $user->is_admin, fn (Builder $q) => $q->where('assigned_to', $user->id));
        $counts = [];
        foreach (array_keys(config('helpdesk.statuses', [])) as $status) {
            $counts[$status] = (clone $base)->where('status', $status)->count();
        }
        $counts['all'] = (clone $base)->count();
        $counts['unassigned'] = Ticket::query()->whereNull('assigned_to')->count();
        $counts['overdue'] = Ticket::query()->overdue()->count();
        $counts['mine'] = Ticket::query()->where('assigned_to', $user->id)->count();
        return $counts;
    }

    /**
     * @param  array<string,mixed>  $data
     * @param  list<UploadedFile>  $files
     */
    public function createTicket(array $data, array $files = [], ?string $ip = null): Ticket
    {
        $ticket = DB::transaction(function () use ($data, $files, $ip): Ticket {
            $number = $this->numberSequenceService->generate('TKT', now());
            $token = Str::random(48);

            $customerId = $this->resolveCustomerId($data['requester_email'] ?? null);

            $localeInput = $data['locale'] ?? null;
            $locale = in_array($localeInput, ['ms', 'en'], true) 
                ? $localeInput 
                : (in_array(app()->getLocale(), ['ms', 'en'], true) ? app()->getLocale() : 'ms');

            $ticket = Ticket::create([
                'number' => $number,
                'token' => $token,
                'subject' => $data['subject'],
                'description' => $data['description'],
                'category_id' => $data['category_id'],
                'priority' => $data['priority'] ?? Ticket::PRIORITY_NORMAL,
                'status' => Ticket::STATUS_OPEN,
                'requester_name' => $data['requester_name'],
                'requester_email' => $data['requester_email'],
                'requester_company' => $data['requester_company'] ?? null,
                'requester_phone' => $data['requester_phone'] ?? null,
                'locale' => $locale,
                'customer_id' => $customerId,
                'last_activity_at' => now(),
                'source' => 'web',
                'ip_address' => $ip,
            ]);

            $this->storeAttachments($ticket, null, $files);
            $this->logActivity($ticket, 'created', null, [
                'subject' => $ticket->subject,
            ]);

            return $ticket;
        });

        $ticket->load(['category']);
        $this->notifyAdminsOfNewTicket($ticket);

        return $ticket;
    }

    public function findByTokenOrFail(string $token): Ticket
    {
        return Ticket::query()->where('token', $token)->firstOrFail();
    }

    /**
     * @param  list<UploadedFile>  $files
     */
    public function addClientReply(Ticket $ticket, string $body, array $files = [], ?string $name = null): TicketReply
    {
        $reply = DB::transaction(function () use ($ticket, $body, $files, $name): TicketReply {
            $reply = TicketReply::create([
                'ticket_id' => $ticket->id,
                'type' => TicketReply::TYPE_CLIENT,
                'user_id' => null,
                'author_name' => $name ?: $ticket->requester_name,
                'body' => $body,
            ]);

            $this->storeAttachments($ticket, $reply, $files);

            $updates = ['last_activity_at' => now()];
            if (in_array($ticket->status, [Ticket::STATUS_RESOLVED, Ticket::STATUS_WAITING_CLIENT], true)) {
                $updates['status'] = Ticket::STATUS_OPEN;
                $updates['resolved_at'] = null;
                $updates['closed_at'] = null;
            }
            $ticket->update($updates);

            $this->logActivity($ticket, 'client_replied', null, ['reply_id' => $reply->id]);

            return $reply;
        });

        $ticket->refresh()->load(['assignee', 'category']);
        $this->notifyAssigneeOrAdmins($ticket, new TicketRepliedNotification($ticket, $reply, 'staff'));

        return $reply;
    }

    /**
     * @param  list<UploadedFile>  $files
     */
    public function addStaffReply(Ticket $ticket, User $staff, string $body, string $type, ?string $status = null, array $files = []): TicketReply
    {
        if ($ticket->isClosed()) {
            abort(422, __('helpdesk.ticket_closed_cannot_reply'));
        }

        $result = DB::transaction(function () use ($ticket, $staff, $body, $type, $status, $files): array {
            $reply = TicketReply::create([
                'ticket_id' => $ticket->id,
                'type' => $type,
                'user_id' => $staff->id,
                'author_name' => $staff->name,
                'body' => $body,
            ]);

            $this->storeAttachments($ticket, $reply, $files);

            $updates = ['last_activity_at' => now()];
            $becameResolved = false;
            if ($type === TicketReply::TYPE_STAFF && $ticket->first_response_at === null) {
                $updates['first_response_at'] = now();
            }
            if ($status && array_key_exists($status, config('helpdesk.statuses', []))) {
                $updates['status'] = $status;
                if ($status === Ticket::STATUS_RESOLVED) {
                    $updates['resolved_at'] = now();
                    $becameResolved = $ticket->status !== Ticket::STATUS_RESOLVED;
                }
                if ($status === Ticket::STATUS_CLOSED) {
                    $updates['closed_at'] = now();
                }
                if (in_array($status, [Ticket::STATUS_OPEN, Ticket::STATUS_IN_PROGRESS, Ticket::STATUS_WAITING_CLIENT], true)) {
                    $updates['resolved_at'] = null;
                    $updates['closed_at'] = null;
                }
            }
            $ticket->update($updates);

            $this->logActivity($ticket, $type === TicketReply::TYPE_INTERNAL ? 'internal_note' : 'staff_replied', $staff, [
                'reply_id' => $reply->id,
                'status' => $updates['status'] ?? $ticket->status,
            ]);

            return [$reply, $becameResolved];
        });

        [$reply, $becameResolved] = $result;
        $ticket->refresh()->load(['category', 'assignee']);
        if ($type === TicketReply::TYPE_STAFF) {
            $this->notifyRequester($ticket, new TicketRepliedNotification($ticket, $reply, 'client'));
            if ($becameResolved) {
                $this->notifyRequester($ticket, new TicketStatusUpdatedNotification($ticket, 'resolved'));
            }
        }

        return $reply;
    }

    public function updateTicket(Ticket $ticket, array $data, User $actor): Ticket
    {
        $before = $ticket->only(['status', 'priority', 'category_id', 'assigned_to']);
        $updates = [];

        foreach (['priority', 'category_id'] as $field) {
            if (array_key_exists($field, $data)) {
                $updates[$field] = $data[$field];
            }
        }
        if (array_key_exists('status', $data) && $data['status']) {
            $updates['status'] = $data['status'];
            if ($data['status'] === Ticket::STATUS_RESOLVED && $ticket->resolved_at === null) {
                $updates['resolved_at'] = now();
            }
            if ($data['status'] === Ticket::STATUS_CLOSED) {
                $updates['closed_at'] = now();
            }
            if (in_array($data['status'], [Ticket::STATUS_OPEN, Ticket::STATUS_IN_PROGRESS, Ticket::STATUS_WAITING_CLIENT], true)) {
                $updates['resolved_at'] = null;
                $updates['closed_at'] = null;
            }
        }
        if ($actor->is_admin && array_key_exists('assigned_to', $data)) {
            $updates['assigned_to'] = $data['assigned_to'] ?: null;
        }

        if (empty($updates)) {
            return $ticket;
        }

        $updates['last_activity_at'] = now();
        $ticket->update($updates);
        $ticket->refresh()->load(['category', 'assignee']);

        $after = $ticket->only(['status', 'priority', 'category_id', 'assigned_to']);
        $changes = [];
        foreach ($after as $k => $v) {
            if (($before[$k] ?? null) != $v) {
                $changes[$k] = ['from' => $before[$k] ?? null, 'to' => $v];
            }
        }
        if (! empty($changes)) {
            $this->logActivity($ticket, 'updated', $actor, $changes);
        }

        if (isset($changes['assigned_to']) && $ticket->assigned_to) {
            $assignee = $ticket->assignee;
            if ($assignee && $assignee->id !== $actor->id) {
                $assignee->notify(new TicketAssignedNotification($ticket, $actor));
            }
        }

        if (isset($changes['status']) && $ticket->status === Ticket::STATUS_RESOLVED && ($before['status'] ?? null) !== Ticket::STATUS_RESOLVED) {
            $this->notifyRequester($ticket, new TicketStatusUpdatedNotification($ticket, 'resolved'));
        }

        return $ticket;
    }

    public function closeByRequester(Ticket $ticket): Ticket
    {
        if ($ticket->isClosed()) {
            return $ticket;
        }
        $ticket->update([
            'status' => Ticket::STATUS_CLOSED,
            'closed_at' => now(),
            'last_activity_at' => now(),
        ]);
        $this->logActivity($ticket, 'closed_by_client', null, []);
        $ticket->refresh();
        $this->notifyAssigneeOrAdmins($ticket, new TicketStatusUpdatedNotification($ticket, 'closed_by_client'));
        return $ticket;
    }

    public function reopen(Ticket $ticket, ?User $actor = null): Ticket
    {
        if (! $ticket->isClosed()) {
            return $ticket;
        }
        $ticket->update([
            'status' => Ticket::STATUS_OPEN,
            'closed_at' => null,
            'resolved_at' => null,
            'last_activity_at' => now(),
        ]);
        $this->logActivity($ticket, 'reopened', $actor, []);
        return $ticket->refresh();
    }

    /**
     * @param  list<UploadedFile>  $files
     */
    public function storeAttachments(Ticket $ticket, ?TicketReply $reply, array $files): void
    {
        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }
            $path = $this->uploadStorage->store($file, 'helpdesk/'.$ticket->id, 'local');
            TicketAttachment::create([
                'ticket_id' => $ticket->id,
                'ticket_reply_id' => $reply?->id,
                'original_name' => $file->getClientOriginalName(),
                'path' => $path,
                'mime' => $file->getClientMimeType(),
                'size' => $file->getSize() ?: 0,
            ]);
        }
    }

    public function logActivity(Ticket $ticket, string $action, ?User $user = null, array $meta = []): TicketActivity
    {
        return TicketActivity::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user?->id,
            'action' => $action,
            'meta' => $meta ?: null,
            'created_at' => now(),
        ]);
    }

    public function categoriesForSelect(?string $locale = null): array
    {
        return TicketCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->mapWithKeys(fn (TicketCategory $c) => [$c->id => $c->nameForLocale($locale)])
            ->all();
    }

    public function cannedResponses(): \Illuminate\Support\Collection
    {
        return CannedResponse::query()->where('is_active', true)->orderBy('sort_order')->orderBy('title')->get();
    }

    public function resendTrackingLink(string $number, string $email): void
    {
        $ticket = Ticket::query()
            ->where('number', trim($number))
            ->where('requester_email', trim(strtolower($email)))
            ->first();

        // Always behave the same to avoid disclosure.
        if ($ticket) {
            try {
                Notification::route('mail',  $ticket->requester_email)->notify(new TicketTrackingLinkNotification($ticket));
            } catch (\Throwable $e) {
                Log::warning('helpdesk.resend_tracking_failed', ['ticket_id' => $ticket->id, 'error' => $e->getMessage()]);
            }
        }
    }

    private function resolveCustomerId(?string $email): ?int
    {
        $email = is_string($email) ? trim(strtolower($email)) : '';
        if ($email === '' || ! Schema::hasTable('customers')) {
            return null;
        }

        return Customer::query()->whereRaw('LOWER(email) = ?', [$email])->value('id');
    }

    private function notifyAdminsOfNewTicket(Ticket $ticket): void
    {
        $admins = User::query()->where('is_admin', true)->where('is_active', true)->get();
        Notification::send($admins, new TicketCreatedNotification($ticket));
    }

    private function notifyAssigneeOrAdmins(Ticket $ticket, object $notification): void
    {
        if ($ticket->assigned_to && $ticket->assignee && $ticket->assignee->is_active) {
            $ticket->assignee->notify($notification);
            return;
        }
        $admins = User::query()->where('is_admin', true)->where('is_active', true)->get();
        Notification::send($admins, $notification);
    }

    private function notifyRequester(Ticket $ticket, object $notification): void
    {
        try {
            Notification::route('mail',  $ticket->requester_email)->notify($notification);
        } catch (\Throwable $e) {
            Log::warning('helpdesk.requester_notify_failed', ['ticket_id' => $ticket->id, 'error' => $e->getMessage()]);
        }
    }
}
