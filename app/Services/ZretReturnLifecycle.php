<?php

namespace App\Services;

use App\Models\CreditMemo;
use App\Models\GoodsReturnSlip;
use App\Models\ZretReturn;

class ZretReturnLifecycle
{
    public static function resolve(object|array $record): array
    {
        $value = static fn(string $key) => is_array($record)
            ? ($record[$key] ?? null)
            : ($record->{$key} ?? null);

        if ($value('status') === ZretReturn::STATUS_CANCELLED || $value('zret_status') === ZretReturn::STATUS_CANCELLED) {
            return ['key' => 'cancelled', 'label' => 'Cancelled', 'step' => 0, 'completed' => false];
        }
        if ($value('credit_memo_status') === CreditMemo::STATUS_COMPLETED) {
            return ['key' => 'completed', 'label' => 'Completed', 'step' => 6, 'completed' => true];
        }
        if ($value('credit_memo_id')) {
            return ['key' => 'credit_memo_draft', 'label' => 'Credit Memo Draft', 'step' => 5, 'completed' => false];
        }
        if ($value('grs_completed_at') || $value('grs_status') === GoodsReturnSlip::STATUS_COMPLETED) {
            return ['key' => 'ready_for_credit_memo', 'label' => 'Ready for Credit Memo', 'step' => 5, 'completed' => false];
        }
        if ($value('grs_id')) {
            return ['key' => 'receiving', 'label' => 'Receiving in Progress', 'step' => 4, 'completed' => false];
        }
        if ($value('actual_pullout_at')) {
            return ['key' => 'in_transit', 'label' => 'In Transit to Warehouse', 'step' => 4, 'completed' => false];
        }
        if ($value('poa_id')) {
            return ['key' => 'awaiting_pullout', 'label' => 'Awaiting Pullout', 'step' => 3, 'completed' => false];
        }

        return ['key' => 'return_filed', 'label' => 'Return Filed', 'step' => 1, 'completed' => false];
    }
}
