<?php

namespace App\Http\Controllers\Helpdesk;

use App\Http\Controllers\Controller;
use App\Http\Requests\Helpdesk\PublicReplyRequest;
use App\Http\Requests\Helpdesk\StoreTicketRequest;
use App\Http\Requests\Helpdesk\TrackTicketRequest;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Notifications\TicketCreatedConfirmation;
use App\Services\HelpdeskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicTicketController extends Controller
{
    public function __construct(private readonly HelpdeskService $helpdeskService) {}

    public function create(): View
    {
        return view('helpdesk.public.create', [
            'categories' => $this->helpdeskService->categoriesForSelect(),
            'priorities' => config('helpdesk.priorities', []),
            'accepting' => (bool) config('helpdesk.accepting_tickets', true),
        ]);
    }

    public function store(StoreTicketRequest $request): RedirectResponse
    {
        if (! config('helpdesk.accepting_tickets', true)) {
            return back()->with('status', __('helpdesk.not_accepting'));
        }

        $startedAt = (int) $request->input('form_started_at', 0);
        $honeypot = (string) $request->input('website', '');
        $tooFast = $startedAt > 0 && (time() - $startedAt) < 3;
        $isSpam = $honeypot !== '' || $tooFast;

        $ip = (string) $request->ip();
        $email = strtolower((string) $request->input('requester_email'));
        $ipKey = 'helpdesk:submit:ip:'.$ip;
        $emailKey = 'helpdesk:submit:email:'.sha1($email);

        if (RateLimiter::tooManyAttempts($ipKey, 5) || RateLimiter::tooManyAttempts($emailKey, 3)) {
            // Behave like success but don't create ticket (anti enumeration / abuse).
            return redirect()->route('helpdesk.public.thanks')->with('helpdesk_submitted', true);
        }
        RateLimiter::hit($ipKey, 3600);
        RateLimiter::hit($emailKey, 3600);

        if ($isSpam) {
            Log::info('helpdesk.spam_blocked', ['ip' => $ip, 'email_hash' => sha1($email), 'too_fast' => $tooFast]);
            return redirect()->route('helpdesk.public.thanks')->with('helpdesk_submitted', true);
        }

        $data = $request->safe()->except(['attachments', 'website', 'form_started_at']);
        $files = $request->file('attachments', []);
        $ticket = $this->helpdeskService->createTicket($data, is_array($files) ? $files : [], $ip);

        try {
            Notification::route('mail', $ticket->requester_email)
                ->notify(new TicketCreatedConfirmation($ticket));
        } catch (\Throwable $e) {
            Log::warning('helpdesk.confirmation_email_failed', ['ticket_id' => $ticket->id, 'error' => $e->getMessage()]);
        }

        return redirect()->route('helpdesk.public.thanks')->with([
            'helpdesk_submitted' => true,
            'helpdesk_number' => $ticket->number,
            'helpdesk_track_url' => route('helpdesk.track.show', $ticket->token),
        ]);
    }

    public function thanks(): View
    {
        return view('helpdesk.public.thanks', [
            'number' => session('helpdesk_number'),
            'trackUrl' => session('helpdesk_track_url'),
            'submitted' => session('helpdesk_submitted', false),
        ]);
    }

    public function trackForm(): View
    {
        return view('helpdesk.public.track-form');
    }

    public function trackLookup(TrackTicketRequest $request): RedirectResponse
    {
        $key = 'helpdesk:lookup:'.sha1(strtolower($request->ip().'|'.$request->input('number').'|'.$request->input('requester_email')));
        if (! RateLimiter::tooManyAttempts($key, 5)) {
            RateLimiter::hit($key, 3600);
            $this->helpdeskService->resendTrackingLink((string) $request->input('number'), (string) $request->input('requester_email'));
        }

        // Always same response.
        return back()->with('status', __('helpdesk.track_lookup_sent'));
    }

    public function show(string $token): \Illuminate\Http\Response|\Illuminate\View\View
    {
        $ticket = $this->helpdeskService->findByTokenOrFail($token);
        $ticket->load([
            'category',
            'publicReplies' => fn ($q) => $q->with('attachments')->orderBy('created_at'),
            'attachments' => fn ($q) => $q->whereNull('ticket_reply_id')->orderBy('created_at'),
        ]);

        return response()
            ->view('helpdesk.public.show', [
                'ticket' => $ticket,
                'token' => $token,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function reply(PublicReplyRequest $request, string $token): RedirectResponse
    {
        $ticket = $this->helpdeskService->findByTokenOrFail($token);
        abort_if($ticket->isClosed(), 403);

        $files = $request->file('attachments', []);
        $this->helpdeskService->addClientReply($ticket, (string) $request->input('body'), is_array($files) ? $files : []);

        return redirect()->route('helpdesk.track.show', $token)->with('status', __('helpdesk.reply_sent'));
    }

    public function close(string $token): RedirectResponse
    {
        $ticket = $this->helpdeskService->findByTokenOrFail($token);
        $this->helpdeskService->closeByRequester($ticket);

        return redirect()->route('helpdesk.track.show', $token)->with('status', __('helpdesk.ticket_closed'));
    }

    public function attachment(string $token, TicketAttachment $attachment): StreamedResponse
    {
        $ticket = $this->helpdeskService->findByTokenOrFail($token);
        abort_unless((int) $attachment->ticket_id === (int) $ticket->id, 404);
        abort_unless($attachment->isPublic(), 404);
        abort_unless($attachment->path && Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }
}
