<div class="cm-page">
    <header class="cm-page-header">
        <div><div class="cm-eyebrow">DPC · After Sales</div><h1>Credit Memos</h1><p>Prepare customer credits only after warehouse receipt and GRS completion.</p></div>
    </header>

    <?php if(session()->has('success')): ?><div class="cm-alert success"><?php echo e(session('success')); ?></div><?php endif; ?>
    <?php if(session()->has('error')): ?><div class="cm-alert error"><?php echo e(session('error')); ?></div><?php endif; ?>

    <div class="cm-tabs" role="tablist" aria-label="Credit Memo status">
        <button type="button" wire:click="setTab('ready')" class="<?php echo e($tab === 'ready' ? 'active' : ''); ?>">Ready to Process <span><?php echo e($counts['ready']); ?></span></button>
        <button type="button" wire:click="setTab('draft')" class="<?php echo e($tab === 'draft' ? 'active' : ''); ?>">Drafts <span><?php echo e($counts['draft']); ?></span></button>
        <button type="button" wire:click="setTab('completed')" class="<?php echo e($tab === 'completed' ? 'active' : ''); ?>">Completed <span><?php echo e($counts['completed']); ?></span></button>
    </div>

    <div class="card cm-filter-card">
        <div class="cm-search"><span aria-hidden="true">⌕</span><input wire:model.debounce.400ms="search" type="search" class="form-control" placeholder="Search Credit Memo, ZRET, GRS, SAP reference or customer..."></div>
        <select wire:model="perPage" class="form-control cm-per-page"><option value="10">10 rows</option><option value="25">25 rows</option><option value="50">50 rows</option></select>
        <button type="button" wire:click="clearFilters" class="btn btn-outline">Clear</button>
    </div>

    <div class="card cm-table-card">
        <div class="cm-table-scroll">
            <table class="cm-table">
                <thead><tr><th>Credit Memo / Return</th><th>Customer</th><th>GRS Receipt</th><th>Items</th><th>Receipt Result</th><th>Amount</th><th>Status</th><th class="text-center">Action</th></tr></thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $records; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $record): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr wire:key="cm-row-<?php echo e($record->zret_id); ?>">
                            <td>
                                <?php if($record->credit_memo_number): ?><strong class="cm-number"><?php echo e($record->credit_memo_number); ?></strong><?php endif; ?>
                                <a href="<?php echo e(route('zret.show', $record->zret_id)); ?>" class="cm-return-link"><?php echo e($record->zret_number); ?></a>
                                <div class="cm-secondary"><?php echo e($record->reference_type); ?> <?php echo e($record->reference_number); ?></div>
                            </td>
                            <td><strong><?php echo e($record->customer_name ?: 'N/A'); ?></strong><?php if($record->bp_code): ?><div class="cm-secondary">BP <?php echo e(str_pad((string) $record->bp_code, 10, '0', STR_PAD_LEFT)); ?></div><?php endif; ?><div class="cm-secondary">Owner: <?php echo e($record->owner_name ?: 'Unassigned'); ?></div></td>
                            <td><strong><?php echo e($record->grs_number); ?></strong><div class="cm-secondary"><?php echo e(\Illuminate\Support\Carbon::parse($record->grs_completed_at)->format('M d, Y')); ?></div><div class="cm-secondary">POA <?php echo e($record->poa_number); ?></div></td>
                            <td><strong><?php echo e($record->item_count); ?> item(s)</strong><div class="cm-secondary"><?php echo e(number_format((float) $record->received_quantity, 3)); ?> received</div></td>
                            <td><span class="cm-outcome <?php echo e($record->receipt_outcome ?: 'complete'); ?>"><?php echo e(ucfirst($record->receipt_outcome ?: 'Complete')); ?></span><?php if($record->has_exceptions): ?><div class="cm-secondary exception">Review discrepancies</div><?php endif; ?></td>
                            <td><?php if($record->credit_memo_id): ?><strong>₱<?php echo e(number_format((float) $record->credit_memo_amount, 2)); ?></strong><?php else: ?><strong>To calculate</strong><div class="cm-secondary">Based on received items</div><?php endif; ?> <?php if($record->credit_memo_status === 'completed' && $record->sap_reference_number): ?><div class="cm-secondary">SAP <?php echo e($record->sap_reference_number); ?></div><?php endif; ?></td>
                            <td><span class="cm-status <?php echo e($record->credit_memo_status ?: 'ready'); ?>"><?php echo e($record->credit_memo_status ? ucfirst($record->credit_memo_status) : 'Ready'); ?></span></td>
                            <td class="text-center">
                                <?php if($record->credit_memo_status === 'completed'): ?>
                                    <a href="<?php echo e(route('credit-memos.print', $record->credit_memo_id)); ?>" target="_blank" rel="noopener" class="cm-action">Print</a>
                                <?php else: ?>
                                    <button type="button" wire:click="openMemo(<?php echo e($record->zret_id); ?>)" class="cm-action primary"><?php echo e($record->credit_memo_id ? 'Continue Draft' : 'Create Credit Memo'); ?></button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="8"><div class="cm-empty"><strong>No Credit Memos in this stage</strong><span>Completed GRS returns automatically enter the Ready to Process queue.</span></div></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if($records->hasPages()): ?><div class="cm-pagination"><?php echo e($records->links()); ?></div><?php endif; ?>
    </div>

    <?php if($showMemoModal): ?>
        <div class="cm-modal-backdrop" wire:click.self="closeMemo">
            <div class="cm-modal" role="dialog" aria-modal="true" aria-labelledby="cm-modal-title">
                <div class="cm-modal-header"><div><span>Credit Memo processing</span><h2 id="cm-modal-title"><?php echo e($selectedReturn['credit_memo_number'] ?? 'Create Credit Memo'); ?></h2><p><?php echo e($selectedReturn['zret_number'] ?? ''); ?> · <?php echo e($selectedReturn['customer_name'] ?? ''); ?></p></div><button type="button" wire:click="closeMemo" aria-label="Close">×</button></div>
                <div class="cm-modal-body">
                    <?php if(!empty($selectedReturn['has_exceptions'])): ?><div class="cm-exception-note"><strong>Receipt exception requires review.</strong><span><?php echo e($selectedReturn['exception_summary'] ?? 'Check all quantities and exclude rejected items before completion.'); ?></span></div><?php endif; ?>
                    <div class="cm-summary-grid"><div><span>GRS</span><strong><?php echo e($selectedReturn['grs_number'] ?? ''); ?></strong></div><div><span>Source</span><strong><?php echo e($selectedReturn['reference_type'] ?? ''); ?> <?php echo e($selectedReturn['reference_number'] ?? ''); ?></strong></div><div><span>Credit Total</span><strong>₱<?php echo e(number_format(collect($items)->sum(fn($item) => (float)$item['credit_quantity'] * (float)$item['unit_value']), 2)); ?></strong></div></div>

                    <div class="cm-section-title">Creditable Items</div>
                    <div class="cm-item-scroll"><table class="cm-item-table"><thead><tr><th>Material</th><th class="num">Received</th><th>Condition</th><th>Disposition</th><th>Credit Quantity</th><th class="num">Unit Value</th><th class="num">Amount</th><th>Remarks</th></tr></thead><tbody>
                        <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr wire:key="cm-item-<?php echo e($item['zret_return_item_id']); ?>">
                                <td><strong><?php echo e($item['material_code']); ?></strong><span><?php echo e($item['material_description']); ?></span><small><?php echo e($item['unit_of_measure']); ?></small></td>
                                <td class="num"><?php echo e(number_format((float)$item['received_quantity'], 3)); ?></td><td><?php echo e($item['item_condition']); ?></td><td><?php echo e($item['disposition']); ?></td>
                                <td><input wire:model.debounce.300ms="items.<?php echo e($index); ?>.credit_quantity" type="number" min="0" max="<?php echo e($item['received_quantity']); ?>" step="0.001" class="form-control cm-qty"><?php $__errorArgs = ["items.$index.credit_quantity"];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="cm-field-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></td>
                                <td class="num">₱<?php echo e(number_format((float)$item['unit_value'], 2)); ?></td><td class="num strong">₱<?php echo e(number_format((float)$item['credit_quantity'] * (float)$item['unit_value'], 2)); ?></td>
                                <td><input wire:model.defer="items.<?php echo e($index); ?>.remarks" type="text" class="form-control" placeholder="Required for credit adjustments"><?php $__errorArgs = ["items.$index.remarks"];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="cm-field-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody></table></div>
                    <?php $__errorArgs = ['items'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="cm-form-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

                    <div class="cm-section-title">Memo Information</div>
                    <div class="cm-form-grid">
                        <div><label>Memo Date</label><input wire:model.defer="memoDate" type="date" max="<?php echo e(now()->toDateString()); ?>" class="form-control"><?php $__errorArgs = ['memoDate'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="cm-field-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></div>
                        <div><label>SAP Credit Memo No. <span>Required to complete</span></label><input wire:model.defer="sapReferenceNumber" type="text" class="form-control" placeholder="Enter SAP document number"><?php $__errorArgs = ['sapReferenceNumber'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="cm-field-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></div>
                        <div class="wide"><label>Internal Notes</label><textarea wire:model.defer="notes" rows="2" class="form-control" placeholder="Approval or processing notes..."></textarea><?php $__errorArgs = ['notes'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="cm-field-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></div>
                    </div>
                </div>
                <div class="cm-modal-footer"><div><span><?php echo e(count($items)); ?> item(s)</span><strong>₱<?php echo e(number_format(collect($items)->sum(fn($item) => (float)$item['credit_quantity'] * (float)$item['unit_value']), 2)); ?> total credit</strong></div><div><button type="button" wire:click="closeMemo" class="btn btn-outline">Cancel</button><button type="button" wire:click="saveDraft" wire:loading.attr="disabled" wire:target="saveDraft,completeMemo" class="btn btn-outline">Save Draft</button><button type="button" wire:click="completeMemo" wire:loading.attr="disabled" wire:target="saveDraft,completeMemo" class="btn btn-primary"><span wire:loading.remove wire:target="completeMemo">Complete Credit Memo</span><span wire:loading wire:target="completeMemo">Completing...</span></button></div></div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if (! $__env->hasRenderedOnce('752b6123-82f4-44d7-98d4-9939aca22046')): $__env->markAsRenderedOnce('752b6123-82f4-44d7-98d4-9939aca22046'); ?>
<?php $__env->startPush('styles'); ?>
    <?php echo app('Illuminate\Foundation\Vite')('resources/css/pages/credit-memo-list.css'); ?>
<?php $__env->stopPush(); ?>
<?php endif; ?>
<?php /**PATH C:\xampp8.2\htdocs\star_dr\CBK-STAR\resources\views\livewire\dpc\credit-memo-list.blade.php ENDPATH**/ ?>