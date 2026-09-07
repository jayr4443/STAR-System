<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UploadBatch extends Model
{
    protected $table = 'tbl_upload_batches';
    protected $fillable = [
        'filename',
        'original_filename',
        'uploaded_by',
        'total_rows',
        'valid_rows',
        'skipped_rows',
        'failed_rows',
        'status',       // processing | completed | failed
        'error_log',
        'processed_at',
    ];

    protected $casts = [
        'error_log'    => 'array',
        'processed_at' => 'datetime',
    ];

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
