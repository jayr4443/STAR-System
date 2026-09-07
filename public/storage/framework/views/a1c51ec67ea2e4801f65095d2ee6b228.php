<div class="grs-page">
    <div class="grs-page-header">
        <div>
            <h1>Goods Return Slips</h1>
            <p>Receive pulled-out items, reconcile warehouse quantities, and generate the GRS.</p>
        </div>
    </div>

    <?php if(session()->has('success')): ?>
        <div class="grs-alert grs-alert-success"><?php echo e(session('success')); ?></div>
    <?php endif; ?>

    <?php if(session()->has('error')): ?>
        <div class="grs-alert grs-alert-error"><?php echo e(session('error')); ?></div>
    <?php endif; ?>

    <div class="grs-tabs" role="tablist" aria-label="Goods return slip status">
        <button type="button" wire:click="setTab('awaiting')" class="grs-tab <?php echo e($tab === 'awaiting' ? 'active' : ''); ?>">
            Awaiting Receipt <span><?php echo e($counts['awaiting']); ?></span>
        </button>
        <button type="button" wire:click="setTab('draft')" class="grs-tab <?php echo e($tab === 'draft' ? 'active' : ''); ?>">
            Drafts <span><?php echo e($counts['draft']); ?></span>
        </button>
        <button type="button" wire:click="setTab('completed')" class="grs-tab <?php echo e($tab === 'completed' ? 'active' : ''); ?>">
            Completed <span><?php echo e($counts['completed']); ?></span>
        </button>
    </div>

    <div class="card grs-filter-card">
        <div class="grs-search-wrap">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input wire:model.debounce.500ms="search" type="search" class="form-control" placeholder="Search POA, GRS, SO, DO or customer...">
        </div>

        <?php if($tab !== 'awaiting'): ?>
            <select wire:model="warehouseFilter" class="form-control grs-warehouse-filter">
                <option value="">All warehouses</option>
                <?php $__currentLoopData = $warehouses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $warehouseOption): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($warehouseOption); ?>"><?php echo e($warehouseOption); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        <?php endif; ?>

        <select wire:model="perPage" class="form-control grs-row-filter">
            <option value="10">10 rows</option>
            <option value="25">25 rows</option>
            <option value="50">50 rows</option>
        </select>

        <button type="button" wire:click="clearFilters" class="btn btn-outline">Clear</button>
    </div>

    <div class="card grs-table-card">
        <div class="grs-table-scroll">
            <table class="grs-table">
                <thead>
                    <tr>
                        <th><?php echo e($tab === 'completed' ? 'GRS / POA Number' : 'POA Number'); ?></th>
                        <th>Source SO / DO</th>
                        <th>Returned From</th>
                        <th>Pullout</th>
                        <th class="text-right">Expected</th>
                        <?php if($tab !== 'awaiting'): ?>
                            <th class="text-right">Received</th>
                        <?php endif; ?>
                        <th>Warehouse</th>
                        <th>Status</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $records; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $record): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr wire:key="grs-row-<?php echo e($record->poa_id); ?>">
                            <td>
                                <?php if($record->grs_number): ?>
                                    <div class="grs-number"><?php echo e($record->grs_number); ?></div>
                                <?php endif; ?>
                                <div class="grs-poa-number"><?php echo e($record->poa_number); ?></div>
                            </td>
                            <td>
                                <div class="grs-so-number"><?php echo e($record->replacement_so_number ?: '—'); ?></div>
                                <div class="grs-secondary"><?php echo e($record->replacement_do_number ?: 'No DO number'); ?></div>
                            </td>
                            <td>
                                <strong><?php echo e($record->customer_name ?: 'N/A'); ?></strong>
                                <?php if($record->bp_code): ?>
                                    <div class="grs-secondary">BP <?php echo e(str_pad((string) $record->bp_code, 10, '0', STR_PAD_LEFT)); ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div><?php echo e($record->actual_pullout_at ? \Illuminate\Support\Carbon::parse($record->actual_pullout_at)->format('M d, Y') : 'Not recorded'); ?></div>
                                <div class="grs-secondary"><?php echo e($record->scheduled_pullout_date ? 'Scheduled ' . \Illuminate\Support\Carbon::parse($record->scheduled_pullout_date)->format('M d, Y') : 'Warehouse to confirm'); ?></div>
                            </td>
                            <td class="text-right grs-quantity"><?php echo e(number_format((float) ($record->expected_quantity ?? 0), 3)); ?></td>
                            <?php if($tab !== 'awaiting'): ?>
                                <td class="text-right grs-quantity"><?php echo e(number_format((float) ($record->received_quantity ?? 0), 3)); ?></td>
                            <?php endif; ?>
                            <td><?php echo e($record->warehouse ?: 'To be selected'); ?></td>
                            <td>
                                <?php if($tab === 'completed'): ?>
                                    <span class="grs-status <?php echo e($record->has_exceptions ? ($record->receipt_outcome ?: 'exception') : 'completed'); ?>"><i></i><?php echo e($record->has_exceptions ? ucfirst($record->receipt_outcome ?: 'Exception') : 'Completed'); ?></span>
                                <?php elseif($tab === 'draft'): ?>
                                    <span class="grs-status draft"><i></i>Draft receipt</span>
                                <?php else: ?>
                                    <span class="grs-status awaiting"><i></i>Awaiting receipt</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if($tab === 'completed'): ?>
                                    <a href="<?php echo e(route('grs.print', $record->grs_id)); ?>" target="_blank" rel="noopener" class="grs-action-btn print">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2m-10-4h12v8H6v-8z"/></svg>
                                        Print GRS
                                    </a>
                                <?php else: ?>
                                    <button type="button" wire:click="openReceiving(<?php echo e($record->poa_id); ?>)" class="grs-action-btn receive">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5-3.5L12 2 4 6.5v5c0 5 3.4 8.7 8 10.5 4.6-1.8 8-5.5 8-10.5v-5z"/></svg>
                                        <?php echo e($tab === 'draft' ? 'Continue Draft' : 'Receive Items'); ?>

                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="<?php echo e($tab === 'awaiting' ? 8 : 9); ?>" class="grs-empty-state">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7h-9m9 0l-3-3m3 3l-3 3M4 17h9m-9 0l3-3m-3 3l3 3M5 4h6a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2z"/></svg>
                                <strong>No <?php echo e(str_replace('_', ' ', $tab)); ?> GRS records found.</strong>
                                <span>Try another tab or clear the current filters.</span>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if($records->hasPages()): ?>
            <div class="grs-pagination"><?php echo e($records->links()); ?></div>
        <?php endif; ?>
    </div>

    <?php if($showReceivingModal): ?>
        <div class="grs-modal-backdrop" wire:key="grs-receiving-modal">
            <div class="grs-modal" role="dialog" aria-modal="true" aria-labelledby="grs-modal-title">
                <div class="grs-modal-header">
                    <div>
                        <h2 id="grs-modal-title">Receive Items and Create GRS</h2>
                        <p>Confirm the quantities physically received by the warehouse.</p>
                    </div>
                    <button type="button" wire:click="closeReceiving" class="grs-modal-close" aria-label="Close">&times;</button>
                </div>

                <div class="grs-modal-body">
                    <div class="grs-meta-grid">
                        <div><span>POA Number</span><strong class="grs-poa-number"><?php echo e($selectedPoa['poa_number'] ?? ''); ?></strong></div>
                        <div><span>Source SO</span><strong><?php echo e($selectedPoa['replacement_so_number'] ?? '—'); ?></strong></div>
                        <div><span>Source DO</span><strong><?php echo e($selectedPoa['replacement_do_number'] ?? '—'); ?></strong></div>
                        <div><span>Returned From</span><strong><?php echo e($selectedPoa['customer_name'] ?? 'N/A'); ?></strong></div>
                    </div>

                    <div class="grs-modal-section-title">Item Reconciliation</div>
                    <div class="grs-table-scroll grs-receiving-scroll">
                        <table class="grs-table grs-receiving-table">
                            <thead>
                                <tr>
                                    <th>Material</th>
                                    <th>Description</th>
                                    <th>UoM</th>
                                    <th class="text-right">POA Qty</th>
                                    <th>Received Qty</th>
                                    <th>Condition</th>
                                    <th>Disposition</th>
                                    <th class="text-right">Variance</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <tr wire:key="grs-item-<?php echo e($item['poa_item_id']); ?>">
                                        <td class="grs-so-number"><?php echo e($item['material_code']); ?></td>
                                        <td class="grs-item-description"><?php echo e($item['material_description']); ?></td>
                                        <td><?php echo e($item['unit_of_measure']); ?></td>
                                        <td class="text-right grs-quantity"><?php echo e(number_format((float) $item['expected_quantity'], 3)); ?></td>
                                        <td>
                                            <input wire:model.debounce.400ms="items.<?php echo e($index); ?>.received_quantity" type="number" min="0" max="<?php echo e($item['expected_quantity']); ?>" step="0.001" class="form-control grs-qty-input">
                                            <?php $__errorArgs = ["items.$index.received_quantity"];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="grs-field-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                        </td>
                                        <td>
                                            <select wire:model.defer="items.<?php echo e($index); ?>.item_condition" class="form-control grs-item-select">
                                                <?php $__currentLoopData = $conditionOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $condition): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <option value="<?php echo e($condition); ?>"><?php echo e($condition); ?></option>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            </select>
                                        </td>
                                        <td>
                                            <select wire:model.defer="items.<?php echo e($index); ?>.disposition" class="form-control grs-item-select">
                                                <?php $__currentLoopData = $dispositionOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $disposition): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <option value="<?php echo e($disposition); ?>"><?php echo e($disposition); ?></option>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            </select>
                                        </td>
                                        <td class="text-right grs-quantity">
                                            <?php echo e(number_format((float) $item['received_quantity'] - (float) $item['expected_quantity'], 3)); ?>

                                        </td>
                                    </tr>
                                    <tr class="grs-item-remarks-row">
                                        <td colspan="8">
                                            <input wire:model.defer="items.<?php echo e($index); ?>.remarks" type="text" class="form-control" placeholder="Required for shortages, damage, rejection, or non-standard disposition">
                                            <?php $__errorArgs = ["items.$index.remarks"];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="grs-field-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </tbody>
                        </table>
                    </div>
                    <?php $__errorArgs = ['items'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="grs-form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

                    <div class="grs-modal-section-title">Receiving Information</div>
                    <div class="grs-form-grid">
                        <div>
                            <label>Warehouse</label>
                            <input wire:model.defer="warehouse" type="text" class="form-control" placeholder="e.g. Tambo Warehouse">
                            <?php $__errorArgs = ['warehouse'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="grs-field-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                        <div>
                            <label>Received By</label>
                            <input wire:model.defer="receivedBy" type="text" class="form-control">
                            <?php $__errorArgs = ['receivedBy'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="grs-field-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                        <div>
                            <label>Received Date</label>
                            <input wire:model.defer="receivedDate" type="date" max="<?php echo e(now()->toDateString()); ?>" class="form-control">
                            <?php $__errorArgs = ['receivedDate'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="grs-field-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                        <div>
                            <label>Warehouse Reference</label>
                            <input wire:model.defer="warehouseReference" type="text" class="form-control" placeholder="Gate pass / receiving no.">
                            <?php $__errorArgs = ['warehouseReference'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="grs-field-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                        <div class="grs-form-wide">
                            <label>Receiving Remarks</label>
                            <textarea wire:model.defer="remarks" class="form-control" rows="2" placeholder="Overall receipt or discrepancy remarks..."></textarea>
                            <?php $__errorArgs = ['remarks'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="grs-field-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>
                    </div>
                </div>

                <div class="grs-modal-footer">
                    <div class="grs-modal-summary">
                        <span><?php echo e(count($items)); ?> item<?php echo e(count($items) === 1 ? '' : 's'); ?></span>
                        <strong><?php echo e(number_format(collect($items)->sum('received_quantity'), 3)); ?> of <?php echo e(number_format(collect($items)->sum('expected_quantity'), 3)); ?> received</strong>
                        <?php ($remainingQuantity = max(0, (float) collect($items)->sum('expected_quantity') - (float) collect($items)->sum('received_quantity'))); ?>
                        <small><?php echo e($remainingQuantity > 0 ? number_format($remainingQuantity, 3).' unit(s) will be recorded as a shortage.' : 'Confirming locks the receipt and makes it available for Credit Memo processing.'); ?></small>
                    </div>
                    <div class="grs-modal-actions">
                        <button type="button" wire:click="closeReceiving" class="btn btn-outline">Cancel</button>
                        <button type="button" wire:click="saveDraft" wire:loading.attr="disabled" wire:target="saveDraft,completeGrs" class="btn btn-outline">
                            Save Draft
                        </button>
                        <button type="button" wire:click="completeGrs" wire:loading.attr="disabled" wire:target="saveDraft,completeGrs" class="btn btn-primary">
                            <span wire:loading.remove wire:target="completeGrs">Confirm Receipt &amp; Create GRS</span>
                            <span wire:loading wire:target="completeGrs">Creating GRS...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if (! $__env->hasRenderedOnce('b9c1d8fb-92b3-46f2-984f-2ec5d2ab06c0')): $__env->markAsRenderedOnce('b9c1d8fb-92b3-46f2-984f-2ec5d2ab06c0'); ?>
<?php $__env->startPush('styles'); ?>
    <?php echo app('Illuminate\Foundation\Vite')('resources/css/pages/goods-return-slip-list.css'); ?>
<?php $__env->stopPush(); ?>
<?php endif; ?>
<?php /**PATH C:\xampp8.2\htdocs\star_dr\CBK-STAR\resources\views/livewire/document/goods-return-slip-list.blade.php ENDPATH**/ ?>