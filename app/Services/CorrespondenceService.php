<?php

namespace App\Services;

use App\Enums\CorrespondenceStatus;
use App\Enums\CorrespondenceType;
use App\Models\CorrespondenceLog;
use App\Models\CorrespondenceRecipient;
use App\Models\Member;
use App\Services\Correspondence\CorrespondenceMailer;
use App\Services\Correspondence\LetterPdfGenerator;
use App\Services\Correspondence\PlaceholderResolver;

/**
 * Entry point for letters and mails to members: creating an entry, previewing it and carrying it out.
 * The work is done by the classes in App\Services\Correspondence.
 */
class CorrespondenceService
{
    public function __construct(
        private readonly PlaceholderResolver $placeholders,
        private readonly LetterPdfGenerator $letters,
        private readonly CorrespondenceMailer $mailer,
    ) {}

    /**
     * Create a correspondence entry with recipients.
     *
     * @param  array<int>  $memberIds
     */
    public function createCorrespondence(
        CorrespondenceType $type,
        ?int $templateId,
        string $subject,
        string $body,
        array $memberIds,
        int $userId
    ): CorrespondenceLog {
        $members = Member::whereIn('id', $memberIds)->get();

        $log = CorrespondenceLog::create([
            'template_id' => $templateId,
            'type' => $type,
            'subject' => $subject,
            'body_snapshot' => $body,
            'recipient_count' => $members->count(),
            'status' => CorrespondenceStatus::Draft,
            'sent_by' => $userId,
        ]);

        foreach ($members as $member) {
            CorrespondenceRecipient::create([
                'correspondence_log_id' => $log->id,
                'member_id' => $member->id,
                'recipient_email' => $member->email,
                'recipient_name' => $member->full_name,
            ]);
        }

        return $log;
    }

    /**
     * Generate a preview for a single member.
     */
    public function preview(string $body, Member $member, bool $html = true): string
    {
        $member->load(['activeDepartments', 'activePaymentDetail', 'oneTimeFees']);

        return $this->placeholders->replace($body, $member, $html);
    }

    /**
     * Generate the bulk letter as PDF (all recipients in one document).
     *
     * @return array{path: string, sent: int, failed: int}
     */
    public function generateLetterPdf(CorrespondenceLog $log): array
    {
        return $this->letters->generate($log);
    }

    /**
     * Send emails to all recipients.
     *
     * @return array{sent: int, failed: int}
     */
    public function sendEmails(CorrespondenceLog $log): array
    {
        return $this->mailer->sendAll($log);
    }
}
