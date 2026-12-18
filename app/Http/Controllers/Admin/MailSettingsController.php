<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SendTestMailRequest;
use App\Mail\TestMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class MailSettingsController extends Controller
{
    public function index(): View
    {
        $mailer = (string) config('mail.default');
        $mailerConfig = (array) config("mail.mailers.{$mailer}", []);

        return view('admin.mail-settings.index', [
            'mailer' => $mailer,
            'host' => $mailerConfig['host'] ?? null,
            'port' => $mailerConfig['port'] ?? null,
            'scheme' => $mailerConfig['scheme'] ?? null,
            'username' => $mailerConfig['username'] ?? null,
            'fromAddress' => config('mail.from.address'),
            'fromName' => config('mail.from.name'),
            // Values are shown read-only; the password is never passed to the view.
            'showsDeliveryWarning' => in_array($mailer, ['log', 'array'], true),
        ]);
    }

    public function sendTest(SendTestMailRequest $request): RedirectResponse
    {
        $email = (string) $request->validated('email');

        try {
            Mail::to($email)->send(new TestMail);
        } catch (Throwable $exception) {
            $message = $this->safeErrorMessage($exception->getMessage());
            Log::warning('mail_settings.test_failed', ['error' => $message]);

            return back()
                ->withInput()
                ->withErrors(['email' => __('mail_settings.test_failed', ['error' => $message])]);
        }

        return back()->with('status', __('mail_settings.test_sent', ['email' => $email]));
    }

    /**
     * Never leak the configured SMTP password through an exception message.
     */
    private function safeErrorMessage(string $message): string
    {
        $password = (string) config('mail.mailers.smtp.password', '');

        if ($password !== '') {
            $message = str_replace($password, '********', $message);
        }

        return $message;
    }
}
