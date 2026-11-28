<?php

namespace App\Models;

use App\Enums\RecipientStatus;
use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CorrespondenceRecipient extends Model
{
    use HasPublicUuid;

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
            'status' => RecipientStatus::class,
        ];
    }

    /**
     * Correspondence entry.
     *
     * @return BelongsTo<CorrespondenceLog, $this>
     */
    public function correspondenceLog(): BelongsTo
    {
        return $this->belongsTo(CorrespondenceLog::class);
    }

    /**
     * Member.
     *
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class)->withTrashed();
    }

    /**
     * Status label for display.
     */
    public function getStatusLabelAttribute(): string
    {
        return $this->status->label();
    }
}
