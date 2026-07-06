<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Aging extends Model
{
    protected $table = 'tbl_aging';

    protected $fillable = [
        'bp_code', 'customer_id', 'customer_name',
        'special_gl', 'invoice_no', 'invoice_date', 'terms_days',
        'age', 'days_over',
        'not_yet_due', 'bucket_1_15', 'bucket_16_30', 'bucket_31_45', 'bucket_46_60', 'bucket_61_plus',
        'aging_bucket',
        'pillar_id', 'profit_center', 'profit_center_desc',
        'salesman_code', 'salesman_name', 'team', 'assignment_field', 'company_code',
        'original_invoice', 'orig_invoice_date', 'delivery_order_no',
        'remaining_amount', 'original_invoice_amount',
        'text_remarks', 'reference', 'entry',
        'upload_batch_id', 'uploaded_by', 'is_active', 'notified_overdue',
        'booking_id', 'source',
        'is_delivered', 'delivered_at', 'delivered_by',
    ];

    /** Rows tagged 'booking' are reflected live from a completed booking and are read-only in the UI. */
    const SOURCE_BOOKING = 'booking';
    /** Rows typed in manually by CMCU for invoices that don't exist in this system. */
    const SOURCE_MANUAL = 'manual';
    /** Rows that came from the Excel (aging_1XX_as_of_*.xlsx) upload. */
    const SOURCE_IMPORT = 'import';

    protected $casts = [
        'invoice_date'      => 'date',
        'orig_invoice_date' => 'date',
        'is_active'         => 'boolean',
        'notified_overdue'  => 'boolean',
        'is_delivered'      => 'boolean',
        'delivered_at'      => 'datetime',
    ];

    const BUCKETS = ['NOT YET DUE', '1 TO 15', '16 TO 30', '31 TO 45', '46 TO 60', '61 AND ABOVE'];

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function pillar()
    {
        return $this->belongsTo(Pillar::class, 'pillar_id');
    }

    public function uploadBatch()
    {
        return $this->belongsTo(UploadBatch::class, 'upload_batch_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** The completed booking this aging row was auto-reflected from (null for manual/import rows). */
    public function booking()
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    /** The user who last tagged this row as Delivered. */
    public function deliveredBy()
    {
        return $this->belongsTo(User::class, 'delivered_by');
    }

    /**
     * Tags (or re-tags) this row as Delivered via sp_tag_aging_delivered.
     * Restarts the Days Over clock from now — see the migration comment
     * for the business rule this implements.
     */
    public function tagAsDelivered(int $userId): void
    {
        \Illuminate\Support\Facades\DB::statement(
            'CALL sp_tag_aging_delivered(?, ?)',
            [$this->id, $userId]
        );
    }

    /**
     * Insert/update a MANUAL or IMPORT aging row through the sp_upsert_aging_row
     * stored procedure. Booking-sourced rows are never touched here — those are
     * owned exclusively by sp_sync_booking_aging (see AgingList::rebuildFromBookings()
     * and sp_complete_booking).
     */
    public static function upsertViaProcedure(array $data, ?int $uploadBatchId, int $uploadedBy, string $source = self::SOURCE_MANUAL): int
    {
        DB::statement(
            'CALL sp_upsert_aging_row(?,?,?,?,?,?,?,?,?,?,?,?,?,@p_aging_id)',
            [
                $data['bp_code'],
                $data['customer_id'],
                $data['customer_name'],
                $data['invoice_no'],
                $data['invoice_date'],
                $data['terms_days'],
                $data['remaining_amount'],
                $data['original_invoice_amount'],
                $data['pillar_id'],
                $data['salesman_name'],
                $uploadBatchId,
                $uploadedBy,
                $source, // ← this was missing
            ]
        );

        $result = DB::selectOne('SELECT @p_aging_id AS id');

        return (int) $result->id;
    }
}
