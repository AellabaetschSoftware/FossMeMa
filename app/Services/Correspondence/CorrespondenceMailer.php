<?php

namespace App\Services\Correspondence;

use App\Enums\RecipientStatus;
use App\Models\CorrespondenceLog;
use Illuminate\Support\Facades\Mail;

/**
 * Sends the e-mails of a correspondence entry, one per recipient.
 */
class CorrespondenceMailer
{
    public function __construct(private readonly PlaceholderResolver $placeholders) {}

    /**
     * Send emails to all recipients.
     *
     * @return array{sent: int, failed: int}
     */
    public function sendAll(CorrespondenceLog $log): array
    {
        $log->loadRecipientData();

        $results = ['sent' => 0, 'failed' => 0];

        foreach ($log->recipients as $recipient) {
            if (! $recipient->member || empty($recipient->recipient_email)) {
                $recipient->update([
                    'status' => RecipientStatus::Failed,
                    'error_message' => 'Keine E-Mail-Adresse vorhanden.',
                ]);
                $results['failed']++;

                continue;
            }

            try {
                $body = $this->placeholders->replace((string) $log->body_snapshot, $recipient->member);
                $subject = $log->subject ? $this->placeholders->replace($log->subject, $recipient->member, html: false) : 'Mitteilung vom Verein';

                Mail::html($body, function ($message) use ($recipient, $subject) {
                    $message->to($recipient->recipient_email, $recipient->recipient_name)
                        ->subject($subject);
                });

                $recipient->update([
                    'status' => RecipientStatus::Sent,
                    'sent_at' => now(),
                ]);
                $results['sent']++;
            } catch (\Throwable $e) {
                // The mail transport error can name internal hosts; it goes to the log, not to the screen
                report($e);
                $recipient->update([
                    'status' => RecipientStatus::Failed,
                    'error_message' => 'Versand fehlgeschlagen (Details im Anwendungsprotokoll).',
                ]);
                $results['failed']++;
            }
        }

        return $results;
    }
}
