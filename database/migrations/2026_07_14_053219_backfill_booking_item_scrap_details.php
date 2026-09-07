<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * One-time backfill: any tbl_booking_items row that already has JSON in
 * scrap_metadata (uploaded before the normalized table existed) gets copied
 * into tbl_booking_item_scrap_details so historical bookings show up in the
 * new "SAP Scrap Details" dropdown too, not just ones created going forward.
 *
 * Safe to run more than once — it skips items that already have detail rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        $rows = DB::table('tbl_booking_items')
            ->whereNotNull('scrap_metadata')
            ->where('scrap_metadata', '<>', '')
            ->get(['id', 'scrap_metadata']);

        foreach ($rows as $row) {
            $alreadyMigrated = DB::table('tbl_booking_item_scrap_details')
                ->where('booking_item_id', $row->id)
                ->exists();

            if ($alreadyMigrated) {
                continue;
            }

            $decoded = json_decode($row->scrap_metadata, true);

            if (!is_array($decoded) || empty($decoded)) {
                continue;
            }

            $insert = [];
            $order  = 0;

            foreach ($decoded as $columnName => $columnValue) {
                $insert[] = [
                    'booking_item_id' => $row->id,
                    'column_name'     => (string) $columnName,
                    'column_value'    => $columnValue === null ? null : (string) $columnValue,
                    'sort_order'      => $order++,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ];
            }

            if (!empty($insert)) {
                DB::table('tbl_booking_item_scrap_details')->insert($insert);
            }
        }
    }

    public function down(): void
    {
        // Non-destructive backfill; nothing to reverse safely without
        // knowing which rows pre-existed vs. were backfilled. No-op.
    }
};