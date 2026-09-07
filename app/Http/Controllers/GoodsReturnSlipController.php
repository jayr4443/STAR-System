<?php

namespace App\Http\Controllers;

use App\Models\GoodsReturnSlip;
use App\Services\AuditLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class GoodsReturnSlipController extends Controller
{
    public function print(GoodsReturnSlip $goodsReturnSlip)
    {
        abort_unless($goodsReturnSlip->status === GoodsReturnSlip::STATUS_COMPLETED, 404);

        $grsRecord = DB::table('tbl_goods_return_slips as grs')
            ->join('tbl_poa as p', 'p.id', '=', 'grs.poa_id')
            ->leftJoin('tbl_replacements as r', 'r.id', '=', 'p.replacement_id')
            ->leftJoin('tbl_zret_returns as zret', 'zret.id', '=', 'p.zret_return_id')
            ->leftJoin('tbl_pull_out_reasons as reason', 'reason.id', '=', 'p.pull_out_reason_id')
            ->leftJoin('tbl_bookings as original_booking', function ($join) {
                $join->on('original_booking.id', '=', DB::raw('COALESCE(zret.booking_id, r.booking_id)'));
            })
            ->leftJoin('tbl_bookings as replacement_booking', 'replacement_booking.so_number', '=', 'r.so_number')
            ->leftJoin('tbl_customers as customer', function ($join) {
                $join->on('customer.id', '=', DB::raw('COALESCE(replacement_booking.customer_id, original_booking.customer_id)'));
            })
            ->leftJoin('tbl_users as encoder', 'encoder.id', '=', 'grs.created_by')
            ->leftJoin('tbl_users as approver', 'approver.id', '=', 'grs.approved_by')
            ->where('grs.id', $goodsReturnSlip->id)
            ->select([
                'grs.*',
                'p.poa_number',
                DB::raw('COALESCE(r.so_number, original_booking.so_number) as replacement_so_number'),
                DB::raw('COALESCE(r.do_number, original_booking.do_number) as replacement_do_number'),
                'zret.zret_number',
                'original_booking.so_number as original_so_number',
                'original_booking.do_number as original_do_number',
                'original_booking.created_at as original_document_date',
                'customer.bp_code',
                'customer.name as customer_name',
                'customer.address as customer_address',
                'customer.sales_agent_name',
                'encoder.name as encoded_by_name',
                'approver.name as approved_by_name',
                'reason.description as return_reason',
                'reason.pull_out_reason_code',
            ])
            ->first();

        abort_if(!$grsRecord, 404);

        $grsRecord->returned_from = strtoupper(trim(
            ($grsRecord->customer_name ?: 'N/A') .
            ($grsRecord->bp_code ? '(' . str_pad((string) $grsRecord->bp_code, 10, '0', STR_PAD_LEFT) . ')' : '')
        ));
        $grsRecord->reference_invoice_number = $grsRecord->original_do_number
            ?: $grsRecord->original_so_number
            ?: $grsRecord->replacement_do_number
            ?: $grsRecord->replacement_so_number
            ?: '';
        $grsRecord->reference_invoice_date = $grsRecord->original_document_date
            ? Carbon::parse($grsRecord->original_document_date)->format('m/d/Y')
            : '';
        $grsRecord->formatted_received_date = $grsRecord->received_at
            ? Carbon::parse($grsRecord->received_at)->format('m/d/Y')
            : '';

        $items = DB::table('tbl_goods_return_slip_items as item')
            ->join('tbl_products as product', 'product.id', '=', 'item.product_id')
            ->leftJoin('tbl_poa_items as poa_item', 'poa_item.id', '=', 'item.poa_item_id')
            ->where('item.goods_return_slip_id', $goodsReturnSlip->id)
            ->orderBy('item.id')
            ->select([
                'item.*',
                'product.material_code',
                'product.material_description',
                'product.unit_of_measure',
                'poa_item.remarks as poa_item_remarks',
            ])
            ->get();

        AuditLog::write(
            module: 'grs',
            bookingId: null,
            picklistId: null,
            action: 'print_grs',
            description: "GRS {$grsRecord->grs_number} printed.",
            loggableType: GoodsReturnSlip::class,
            loggableId: $goodsReturnSlip->id,
        );

        return view('grs.print', compact('grsRecord', 'items'));
    }
}
