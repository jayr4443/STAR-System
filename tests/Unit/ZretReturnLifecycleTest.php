<?php

use App\Services\ZretReturnLifecycle;

it('derives the filed and pullout stages from linked documents', function () {
    expect(ZretReturnLifecycle::resolve(['status' => 'filed'])['key'])->toBe('return_filed')
        ->and(ZretReturnLifecycle::resolve(['status' => 'poa_created', 'poa_id' => 10])['key'])->toBe('awaiting_pullout')
        ->and(ZretReturnLifecycle::resolve(['status' => 'poa_created', 'poa_id' => 10, 'actual_pullout_at' => '2026-08-15 10:00:00'])['key'])->toBe('in_transit');
});

it('derives receiving and credit memo stages from GRS and memo records', function () {
    expect(ZretReturnLifecycle::resolve(['status' => 'poa_created', 'poa_id' => 10, 'grs_id' => 20, 'grs_status' => 'draft'])['key'])->toBe('receiving')
        ->and(ZretReturnLifecycle::resolve(['status' => 'received', 'grs_id' => 20, 'grs_status' => 'completed'])['key'])->toBe('ready_for_credit_memo')
        ->and(ZretReturnLifecycle::resolve(['status' => 'received', 'credit_memo_id' => 30, 'credit_memo_status' => 'draft'])['key'])->toBe('credit_memo_draft')
        ->and(ZretReturnLifecycle::resolve(['status' => 'received', 'credit_memo_id' => 30, 'credit_memo_status' => 'completed'])['key'])->toBe('completed');
});

it('always prioritizes a cancelled return', function () {
    $stage = ZretReturnLifecycle::resolve([
        'status' => 'cancelled',
        'credit_memo_id' => 30,
        'credit_memo_status' => 'completed',
    ]);

    expect($stage['key'])->toBe('cancelled')->and($stage['step'])->toBe(0);
});
