<?php

namespace App\Http\Controllers;

use App\Models\CreditMemo;
use App\Services\AuditLog;
use Illuminate\Support\Facades\DB;

class CreditMemoController extends Controller
{
    public function print(CreditMemo $creditMemo)
    {
        abort_unless($creditMemo->status === CreditMemo::STATUS_COMPLETED, 404);

        $memo = DB::table('tbl_credit_memos as memo')
            ->join('tbl_zret_returns as zret', 'zret.id', '=', 'memo.zret_return_id')
            ->join('tbl_bookings as booking', 'booking.id', '=', 'memo.booking_id')
            ->leftJoin('tbl_customers as customer', 'customer.id', '=', 'booking.customer_id')
            ->join('tbl_goods_return_slips as grs', 'grs.id', '=', 'memo.grs_id')
            ->leftJoin('tbl_users as creator', 'creator.id', '=', 'memo.created_by')
            ->leftJoin('tbl_users as completer', 'completer.id', '=', 'memo.completed_by')
            ->where('memo.id', $creditMemo->id)
            ->select([
                'memo.*', 'zret.zret_number', 'zret.reference_type', 'zret.reference_number',
                'booking.so_number', 'booking.do_number', 'customer.name as customer_name',
                'customer.bp_code', 'customer.address as customer_address', 'grs.grs_number',
                'creator.name as created_by_name', 'completer.name as completed_by_name',
            ])
            ->first();

        $items = DB::table('tbl_credit_memo_items as item')
            ->join('tbl_products as product', 'product.id', '=', 'item.product_id')
            ->where('item.credit_memo_id', $creditMemo->id)
            ->where('item.credit_quantity', '>', 0)
            ->orderBy('item.id')
            ->select(['item.*', 'product.material_code', 'product.material_description', 'product.unit_of_measure'])
            ->get();

        AuditLog::write(
            module: 'credit_memo',
            bookingId: $memo->booking_id,
            picklistId: null,
            action: 'print_credit_memo',
            description: "Credit Memo {$memo->credit_memo_number} printed.",
            loggableType: CreditMemo::class,
            loggableId: $creditMemo->id,
        );

        return view('credit-memos.print', compact('memo', 'items'));
    }
}
