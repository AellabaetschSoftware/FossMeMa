<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CorrespondenceRecipient extends Model
{
    protected $fillable = [
        'correspondence_log_id',
        'member_id',
        'recipient_email',
        'recipient_name',
        'status',
        'sent_at',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    /**
     * Korrespondenz-Eintrag.
     */
    public function correspondenceLog(): BelongsTo
    {
        return $this->belongsTo(CorrespondenceLog::class);
    }

    /**
     * Mitglied.
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class)->withTrashed();
    }

    /**
     * Status-Label fuer Anzeige.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'Ausstehend',
            'sent' => 'Versendet',
            'failed' => 'Fehlgeschlagen',
            'bounced' => 'Zurueckgewiesen',
            default => $this->status,
        };
    }
}
