<?php

namespace App\Notifications;

use App\Services\NotificationPreferenceService;
use Closure;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Route;

/**
 * Base class for every in-system notification.
 *
 * New notifications MUST extend this class and register their event in
 * config/notifications.php. Channel selection (in-system / e-mail) is resolved
 * from the recipient's preferences by NotificationPreferenceService.
 *
 * Mail is queued (ShouldQueue) so requests are not blocked by SMTP latency.
 */
abstract class AppNotification extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * Event key registered in config/notifications.php.
     */
    abstract public function eventKey(): string;

    /**
     * Short title shown in the bell, list and e-mail subject.
     */
    abstract protected function title(object $notifiable): string;

    /**
     * One-line body shown in the bell and notification list.
     */
    abstract protected function body(object $notifiable): string;

    /**
     * Destination when the notification is clicked.
     */
    abstract protected function url(object $notifiable): string;

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        // Client-facing helpdesk e-mails are addressed to an anonymous mail
        // route and are never subject to user preferences.
        if ($notifiable instanceof AnonymousNotifiable) {
            return ['mail'];
        }

        return app(NotificationPreferenceService::class)
            ->channelsFor($notifiable, $this->eventKey());
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->localized($notifiable, function () use ($notifiable): array {
            $body = $this->body($notifiable);

            return array_merge([
                'event' => $this->eventKey(),
                'title' => $this->title($notifiable),
                'body' => $body,
                'url' => $this->url($notifiable),
                'icon' => $this->icon(),
                'module' => $this->module(),
                // Kept for backwards compatibility with older UI payloads.
                'message' => $body,
            ], $this->extraData($notifiable));
        });
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->localized($notifiable, function () use ($notifiable): MailMessage {
            $mail = (new MailMessage)
                ->subject($this->prefixedSubject($notifiable))
                ->greeting($this->mailGreeting($notifiable));

            foreach ($this->mailLines($notifiable) as $line) {
                $mail->line($line);
            }

            $action = $this->mailAction($notifiable);
            if ($action !== null) {
                $mail->action($action['label'], $action['url']);
            }

            return $mail->markdown('notifications::email', $this->mailViewData($notifiable));
        });
    }

    /**
     * Module/group this event belongs to (leave, claim, memo, project, helpdesk).
     */
    protected function module(): string
    {
        // Event keys contain dots; look the event up literally.
        $events = config('notifications.events', []);

        return (string) ($events[$this->eventKey()]['group'] ?? 'general');
    }

    protected function icon(): string
    {
        return (string) config("notifications.groups.{$this->module()}.icon", 'bell');
    }

    /**
     * Additional payload keys (IDs, phase, legacy `type`, ...).
     *
     * @return array<string, mixed>
     */
    protected function extraData(object $notifiable): array
    {
        return [];
    }

    protected function mailSubject(object $notifiable): string
    {
        return $this->title($notifiable);
    }

    protected function mailGreeting(object $notifiable): string
    {
        $name = $this->recipientName($notifiable);

        return $name !== ''
            ? __('notifications.greeting', ['name' => $name])
            : __('notifications.greeting_generic');
    }

    /**
     * @return list<string>
     */
    protected function mailLines(object $notifiable): array
    {
        return [$this->body($notifiable)];
    }

    /**
     * @return array{label: string, url: string}|null
     */
    protected function mailAction(object $notifiable): ?array
    {
        return [
            'label' => __('notifications.view_details'),
            'url' => $this->url($notifiable),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function mailViewData(object $notifiable): array
    {
        if ($notifiable instanceof AnonymousNotifiable || ! Route::has('settings.notifications.edit')) {
            return [];
        }

        return ['manageSettingsUrl' => route('settings.notifications.edit')];
    }

    protected function prefixedSubject(object $notifiable): string
    {
        $subject = $this->mailSubject($notifiable);
        $prefix = '[Layersoft]';

        return str_starts_with($subject, $prefix) ? $subject : $prefix.' '.$subject;
    }

    protected function recipientName(object $notifiable): string
    {
        return (string) ($notifiable->name ?? '');
    }

    protected function localeFor(object $notifiable): string
    {
        $locale = $notifiable instanceof AnonymousNotifiable
            ? null
            : ($notifiable->locale ?? null);

        return in_array($locale, ['ms', 'en'], true) ? $locale : app()->getLocale();
    }

    /**
     * Run a callback with the recipient's locale active.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    protected function localized(object $notifiable, Closure $callback): mixed
    {
        $previous = app()->getLocale();
        app()->setLocale($this->localeFor($notifiable));

        try {
            return $callback();
        } finally {
            app()->setLocale($previous);
        }
    }
}
