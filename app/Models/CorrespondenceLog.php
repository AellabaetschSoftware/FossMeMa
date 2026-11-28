<?php

namespace App\Models;

use App\Enums\CorrespondenceStatus;
use App\Enums\CorrespondenceType;
use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CorrespondenceLog extends Model
{
    use HasPublicUuid;

    protected $table = 'correspondence_log';

    protected $fillable = [
        'template_id',
        'type',
        'subject',
        'body_snapshot',
        'recipient_count',
        'status',
        'sent_by',
        'sent_at',
        'pdf_file_path',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'type' => CorrespondenceType::class,
            'status' => CorrespondenceStatus::class,
        ];
    }

    /**
     * Template.
     *
     * @return BelongsTo<Template, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(Template::class)->withTrashed();
    }

    /**
     * Sent by (user).
     *
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    /**
     * Recipients.
     *
     * @return HasMany<CorrespondenceRecipient, $this>
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(CorrespondenceRecipient::class);
    }

    /**
     * Type label for display.
     */
    public function getTypeLabelAttribute(): string
    {
        return $this->type->label();
    }

    /**
     * Status label for display.
     */
    public function getStatusLabelAttribute(): string
    {
        return $this->status->label();
    }

    /**
     * Status color for badge.
     */
    public function getStatusColorAttribute(): string
    {
        return $this->status->badgeColor();
    }

    /**
     * Load everything the placeholders of the recipients need (avoids a query per recipient).
     */
    public function loadRecipientData(): static
    {
        return $this->load(['recipients.member.activeDepartments', 'recipients.member.activePaymentDetail', 'recipients.member.oneTimeFees']);
    }
}
