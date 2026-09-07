<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;

/**
 * AuditLog — centralised helper for writing to tbl_logs.
 *
 * Usage:
 *   AuditLog::booking($bookingId, 'create_booking', 'Sales document created', [...old], [...new]);
 *   AuditLog::picklist($picklistId, $bookingId, 'create_picklist', 'Picklist generated');
 *   AuditLog::write('booking', $bookingId, null, 'delete_do', 'DO deleted', remarks: 'Lost invoice');
 */
class AuditLog
{
    // ── Convenience wrappers ───────────────────────────────────────────────

    public static function booking(
        int     $bookingId,
        string  $action,
        string  $description = '',
        array   $oldValues   = [],
        array   $newValues   = [],
        string  $remarks     = ''
    ): void {
        static::write(
            module:      'booking',
            bookingId:   $bookingId,
            picklistId:  null,
            action:      $action,
            description: $description,
            oldValues:   $oldValues,
            newValues:   $newValues,
            remarks:     $remarks,
            loggableType: 'App\\Models\\Booking',
            loggableId:  $bookingId,
        );
    }

    public static function picklist(
        int     $picklistId,
        int     $bookingId,
        string  $action,
        string  $description = '',
        array   $oldValues   = [],
        array   $newValues   = [],
        string  $remarks     = ''
    ): void {
        static::write(
            module:      'picklist',
            bookingId:   $bookingId,
            picklistId:  $picklistId,
            action:      $action,
            description: $description,
            oldValues:   $oldValues,
            newValues:   $newValues,
            remarks:     $remarks,
            loggableType: 'App\\Models\\Picklist',
            loggableId:  $picklistId,
        );
    }


    public static function maintenance(
        string  $entity,
        ?int    $entityId,
        string  $action,
        string  $description = '',
        array   $oldValues   = [],
        array   $newValues   = [],
        string  $remarks     = ''
    ): void {
        static::write(
            module:      'maintenance',
            bookingId:   null,
            picklistId:  null,
            action:      $action,
            description: $description,
            oldValues:   $oldValues,
            newValues:   $newValues,
            remarks:     $remarks,
            loggableType: $entity,
            loggableId:  $entityId,
        );
    }

    // ── Core writer ────────────────────────────────────────────────────────

    public static function write(
        string  $module,
        ?int    $bookingId,
        ?int    $picklistId,
        string  $action,
        string  $description  = '',
        array   $oldValues    = [],
        array   $newValues    = [],
        string  $remarks      = '',
        ?string $loggableType = null,
        ?int    $loggableId   = null,
    ): void {
        try {
            DB::table('tbl_logs')->insert([
                'loggable_type' => $loggableType,
                'loggable_id'   => $loggableId,
                'booking_id'    => $bookingId,
                'picklist_id'   => $picklistId,
                'action'        => $action,
                'module'        => $module,
                'description'   => $description ?: null,
                'old_values'    => !empty($oldValues)  ? json_encode($oldValues,  JSON_UNESCAPED_UNICODE) : null,
                'new_values'    => !empty($newValues)  ? json_encode($newValues,  JSON_UNESCAPED_UNICODE) : null,
                'remarks'       => $remarks ?: null,
                'performed_by'  => Auth::id(),
                'ip_address'    => Request::ip(),
                'user_agent'    => substr(Request::userAgent() ?? '', 0, 512),
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);
        } catch (\Throwable $e) {
            // Never let logging kill the main flow
            \Illuminate\Support\Facades\Log::error('AuditLog write failed: ' . $e->getMessage());
        }
    }

    // ── Query helpers ──────────────────────────────────────────────────────

    /**
     * Get all logs for a specific booking, newest first.
     */
    public static function forBooking(int $bookingId): \Illuminate\Support\Collection
    {
        return DB::table('tbl_logs')
            ->where('booking_id', $bookingId)
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Get all logs for a specific picklist, newest first.
     */
    public static function forPicklist(int $picklistId): \Illuminate\Support\Collection
    {
        return DB::table('tbl_logs')
            ->where('picklist_id', $picklistId)
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Human-readable label for a raw action string.
     */
    public static function label(string $action): string
    {
        return match ($action) {
            'create_booking'   => 'Booking Created',
            'edit_booking'     => 'Booking Edited',
            'cancel_booking'   => 'Booking Cancelled',
            'delete_do'        => 'DO Deleted',
            'create_picklist'  => 'Picklist Created',
            'cancel_picklist'  => 'Picklist Cancelled',
            'print_picklist'   => 'Picklist Printed',
            'print_so'         => 'SO Printed',
            'print_dr'         => 'DR Printed',
            'save_grs_draft'   => 'GRS Draft Saved',
            'create_grs'       => 'GRS Created',
            'print_grs'        => 'GRS Printed',
            'confirm_pullout'  => 'Pullout Confirmed',
            'assign_zret_owner' => 'Return Owner Changed',
            'save_credit_memo_draft' => 'Credit Memo Draft Saved',
            'complete_credit_memo' => 'Credit Memo Completed',
            'print_credit_memo' => 'Credit Memo Printed',
            'delete_booking'   => 'Booking Deleted',
            'view_booking'     => 'Booking Viewed',
            'view_picklist'    => 'Picklist Viewed',
            'create_product'   => 'Product Created',
            'update_product'   => 'Product Updated',
            'delete_product'   => 'Product Deleted',
            'create_customer'  => 'Customer Created',
            'update_customer'  => 'Customer Updated',
            'delete_customer'  => 'Customer Deleted',
            'create_price'     => 'Price Created',
            'update_price'     => 'Price Updated',
            'delete_price'     => 'Price Deleted',
            'create_discount'  => 'Discount Created',
            'update_discount'  => 'Discount Updated',
            'delete_discount'  => 'Discount Deleted',
            'create_pillar'    => 'Pillar Created',
            'update_pillar'    => 'Pillar Updated',
            'delete_pillar'    => 'Pillar Deleted',
            'toggle_pillar'    => 'Pillar Status Changed',
            default            => ucwords(str_replace('_', ' ', $action)),
        };
    }

    /**
     * Badge colour for a given action (Tailwind-style inline CSS values).
     */
    public static function badgeStyle(string $action): array
    {
        return match (true) {
            str_contains($action, 'create') => ['bg' => '#DCFCE7', 'color' => '#166534'],
            str_contains($action, 'edit')   => ['bg' => '#EFF6FF', 'color' => '#1E40AF'],
            str_contains($action, 'cancel') => ['bg' => '#FEF2F2', 'color' => '#B91C1C'],
            str_contains($action, 'delete') => ['bg' => '#FEF9C3', 'color' => '#92400E'],
            str_contains($action, 'print')  => ['bg' => '#F3E8FF', 'color' => '#6B21A8'],
            default                          => ['bg' => '#F1F5F9', 'color' => '#475569'],
        };
    }
}
