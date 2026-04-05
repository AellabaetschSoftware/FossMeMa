<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Document extends Model
{
    protected $fillable = [
        'documentable_type',
        'documentable_id',
        'file_name',
        'file_path',
        'file_size',
        'mime_type',
        'description',
        'uploaded_by',
    ];

    /**
     * Polymorphe Beziehung zum zugehoerigen Objekt.
     */
    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Benutzer, der das Dokument hochgeladen hat.
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Formatierte Dateigroesse.
     */
    public function getFormattedFileSizeAttribute(): string
    {
        $bytes = $this->file_size;

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.').' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1, ',', '.').' KB';
        }

        return $bytes.' B';
    }

    /**
     * Icon-Klasse basierend auf MIME-Type.
     */
    public function getFileIconAttribute(): string
    {
        return match (true) {
            str_starts_with($this->mime_type, 'image/') => 'photo',
            str_contains($this->mime_type, 'pdf') => 'document-text',
            str_contains($this->mime_type, 'spreadsheet') || str_contains($this->mime_type, 'excel') => 'table-cells',
            str_contains($this->mime_type, 'word') || str_contains($this->mime_type, 'document') => 'document',
            default => 'paper-clip',
        };
    }
}
