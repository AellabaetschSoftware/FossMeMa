<?php

namespace App\Models;

use App\Enums\BillingCycle;
use App\Enums\MemberStatus;
use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Member extends Model
{
    use HasPublicUuid, SoftDeletes;

    protected $fillable = [
        'member_number',
        'salutation',
        'title',
        'first_name',
        'last_name',
        'date_of_birth',
        'gender',
        'street',
        'house_number',
        'zip_code',
        'city',
        'country',
        'phone',
        'mobile',
        'email',
        'entry_date',
        'exit_date',
        'exit_reason',
        'status',
        'billing_cycle',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'entry_date' => 'date',
            'exit_date' => 'date',
            'status' => MemberStatus::class,
            'billing_cycle' => BillingCycle::class,
        ];
    }

    /**
     * Full name.
     */
    public function getFullNameAttribute(): string
    {
        $parts = array_filter([
            $this->title,
            $this->first_name,
            $this->last_name,
        ]);

        return implode(' ', $parts);
    }

    /**
     * Departments with fee structure (pivot).
     */
    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'member_department')
            ->withPivot(['fee_structure_id', 'joined_at', 'left_at', 'notes'])
            ->withTimestamps();
    }

    /**
     * Active departments (not left).
     */
    public function activeDepartments(): BelongsToMany
    {
        return $this->departments()->whereNull('member_department.left_at');
    }

    /**
     * Payment details.
     */
    public function paymentDetails(): HasMany
    {
        return $this->hasMany(PaymentDetail::class);
    }

    /**
     * Active payment details.
     */
    public function activePaymentDetail(): HasOne
    {
        return $this->hasOne(PaymentDetail::class)->where('is_active', true);
    }

    /**
     * One-time fees.
     */
    public function oneTimeFees(): HasMany
    {
        return $this->hasMany(OneTimeFee::class);
    }

    /**
     * Invoices.
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Documents.
     */
    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /**
     * Audit log.
     */
    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable');
    }

    /**
     * Correspondence recipients.
     */
    public function correspondenceRecipients(): HasMany
    {
        return $this->hasMany(CorrespondenceRecipient::class);
    }

    /**
     * Created by (user).
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Last edited by (user).
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Generate the next member number.
     */
    public static function generateMemberNumber(): string
    {
        $prefix = Setting::get('member', 'member_number_prefix', 'M-');
        $digits = (int) Setting::get('member', 'member_number_digits', 5);
        $next = (int) Setting::get('member', 'member_number_next', 1);

        $number = $prefix.str_pad((string) $next, $digits, '0', STR_PAD_LEFT);

        Setting::set('member', 'member_number_next', (string) ($next + 1));

        return $number;
    }
}
