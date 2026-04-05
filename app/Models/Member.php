<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Member extends Model
{
    use SoftDeletes;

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
        ];
    }

    /**
     * Vollstaendiger Name.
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
     * Abteilungen mit Beitragsstruktur (Pivot).
     */
    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'member_department')
            ->withPivot(['fee_structure_id', 'joined_at', 'left_at', 'notes'])
            ->withTimestamps();
    }

    /**
     * Aktive Abteilungen (nicht ausgetreten).
     */
    public function activeDepartments(): BelongsToMany
    {
        return $this->departments()->whereNull('member_department.left_at');
    }

    /**
     * Zahlungsinformationen.
     */
    public function paymentDetails(): HasMany
    {
        return $this->hasMany(PaymentDetail::class);
    }

    /**
     * Aktive Zahlungsinformation.
     */
    public function activePaymentDetail(): HasOne
    {
        return $this->hasOne(PaymentDetail::class)->where('is_active', true);
    }

    /**
     * Einmalige Gebuehren.
     */
    public function oneTimeFees(): HasMany
    {
        return $this->hasMany(OneTimeFee::class);
    }

    /**
     * Rechnungen.
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Dokumente.
     */
    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /**
     * Audit-Log.
     */
    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable');
    }

    /**
     * Korrespondenz-Empfaenger.
     */
    public function correspondenceRecipients(): HasMany
    {
        return $this->hasMany(CorrespondenceRecipient::class);
    }

    /**
     * Erstellt von (Benutzer).
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Zuletzt bearbeitet von (Benutzer).
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Naechste Mitgliedsnummer generieren.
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
