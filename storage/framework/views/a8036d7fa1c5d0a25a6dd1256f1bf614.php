<div class="zret-page">
    <div class="zret-page-header">
        <div>
            <div class="zret-eyebrow">DPC · ZRET</div>
            <h1>Customer Returns</h1>
            <p>View and manage returns from the original DR or SI through POA, warehouse receipt, and credit memo.</p>
        </div>
        <button type="button" wire:click="openReturnModal" class="btn btn-primary zret-new-button">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            New Return
        </button>
    </div>

    <?php if(session()->has('success')): ?>
        <div class="zret-alert success"><?php echo e(session('success')); ?></div>
    <?php endif; ?>
    <?php if(session()->has('error')): ?>
        <div class="zret-alert error"><?php echo e(session('error')); ?></div>
    <?php endif; ?>

    <?php
        $workflowStage = match ($tab) {
            'poa_created' => 3,
            'received' => 4,
            default => 1,
        };
        $workflowSteps = [
            1 => ['Return Filed', 'DR or SI return recorded'],
            2 => ['POA Created', 'Customer pullout authorized'],
            3 => ['Warehouse Receipt / GRS', 'Items pulled out and received'],
            4 => ['Credit Memo', 'Ready for DPC processing'],
        ];
    ?>
    <div class="zret-workflow" aria-label="Customer return workflow">
        <div class="zret-workflow-header">
            <div><span>Return workflow</span><strong>From filing to customer credit</strong></div>
            <small>Current stage: <b><?php echo e($workflowSteps[$workflowStage][0]); ?></b></small>
        </div>
        <div class="zret-workflow-grid">
            <?php $__currentLoopData = $workflowSteps; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $number => [$label, $description]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    $stepState = $number < $workflowStage ? 'completed' : ($number === $workflowStage ? 'current' : 'upcoming');
                ?>
                <div class="zret-workflow-step <?php echo e($stepState); ?>" <?php if($stepState === 'current'): ?> aria-current="step" <?php endif; ?>>
                    <span class="zret-workflow-marker" aria-hidden="true"><?php echo e($stepState === 'completed' ? '✓' : $number); ?></span>
                    <div class="zret-workflow-copy">
                        <small>Step <?php echo e($number); ?></small>
                        <strong><?php echo e($label); ?></strong>
                        <p><?php echo e($description); ?></p>
                    </div>
                    <em><?php echo e($stepState === 'completed' ? 'Complete' : ($stepState === 'current' ? 'Current' : 'Upcoming')); ?></em>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>

    <div class="zret-tabs" role="tablist" aria-label="Customer return status">
        <button type="button" wire:click="setTab('filed')" class="zret-tab <?php echo e($tab === 'filed' ? 'active' : ''); ?>">Return Filed <span><?php echo e($counts['filed']); ?></span></button>
        <button type="button" wire:click="setTab('poa_created')" class="zret-tab <?php echo e($tab === 'poa_created' ? 'active' : ''); ?>">Awaiting Pullout <span><?php echo e($counts['poa_created']); ?></span></button>
        <button type="button" wire:click="setTab('received')" class="zret-tab <?php echo e($tab === 'received' ? 'active' : ''); ?>">Ready for Credit Memo <span><?php echo e($counts['received']); ?></span></button>
    </div>

    <div class="card zret-filter-card">
        <div class="zret-search">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input wire:model.debounce.400ms="search" type="search" class="form-control" placeholder="Search ZRET, DR, SI, customer, POA or GRS...">
        </div>
        <select wire:model="perPage" class="form-control zret-per-page">
            <option value="10">10 rows</option>
            <option value="25">25 rows</option>
            <option value="50">50 rows</option>
        </select>
        <button type="button" wire:click="clearFilters" class="btn btn-outline">Clear</button>
    </div>

    <div class="card zret-table-card">
        <div class="zret-table-scroll">
            <table class="zret-table">
                <thead>
                    <tr>
                        <th>Return No.</th>
                        <th>Customer</th>
                        <th>Reference SI/DR</th>
                        <th>Items</th>
                        <th>Filed Date</th>
                        <th>Current Status</th>
                        <th>Owner</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $records; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $record): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php ($lifecycle = \App\Services\ZretReturnLifecycle::resolve($record)); ?>
                        <tr wire:key="zret-<?php echo e($record->id); ?>">
                            <td>
                                <a href="<?php echo e(route('zret.show', $record->id)); ?>" class="zret-number"><?php echo e($record->zret_number); ?></a>
                                <div class="zret-secondary"><?php echo e($record->pull_out_reason_code ?: 'No reason code'); ?></div>
                            </td>
                            <td>
                                <strong><?php echo e($record->customer_name ?: 'N/A'); ?></strong>
                                <?php if($record->bp_code): ?><div class="zret-secondary">BP <?php echo e(str_pad((string) $record->bp_code, 10, '0', STR_PAD_LEFT)); ?></div><?php endif; ?>
                            </td>
                            <td>
                                <strong><?php echo e($record->reference_type); ?> <?php echo e($record->reference_number); ?></strong>
                                <div class="zret-secondary">SO <?php echo e($record->so_number ?: '—'); ?></div>
                                <?php if($record->do_number): ?><div class="zret-secondary">DO <?php echo e($record->do_number); ?></div><?php endif; ?>
                            </td>
                            <td>
                                <strong><?php echo e($record->item_count); ?> item(s)</strong>
                                <div class="zret-secondary"><?php echo e(number_format((float) $record->return_quantity, 3)); ?> unit(s)</div>
                                <div class="zret-secondary">₱<?php echo e(number_format((float) $record->return_value, 2)); ?></div>
                            </td>
                            <td>
                                <strong><?php echo e(\Illuminate\Support\Carbon::parse($record->return_date)->format('M d, Y')); ?></strong>
                                <?php if($record->filed_at): ?><div class="zret-secondary"><?php echo e(\Illuminate\Support\Carbon::parse($record->filed_at)->format('h:i A')); ?></div><?php endif; ?>
                            </td>
                            <td>
                                <span class="zret-status <?php echo e(str_replace('_', '-', $lifecycle['key'])); ?>">
                                    <?php echo e($lifecycle['label']); ?>

                                </span>
                                <?php if($record->poa_number): ?>
                                    <div class="zret-status-doc"><a href="<?php echo e(route('poa.print', $record->poa_id)); ?>" target="_blank" rel="noopener">POA <?php echo e($record->poa_number); ?></a></div>
                                <?php endif; ?>
                                <?php if($record->grs_number): ?>
                                    <div class="zret-secondary">GRS <?php echo e($record->grs_number); ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong class="zret-filed-by"><?php echo e($record->assigned_to_name ?: 'Unassigned'); ?></strong>
                                <div class="zret-secondary">Filed by <?php echo e($record->filed_by_name ?: 'Unknown'); ?></div>
                            </td>
                            <td class="text-center">
                                <div class="zret-row-actions">
                                    <?php if($record->status === \App\Models\ZretReturn::STATUS_FILED): ?>
                                        <button type="button" wire:click="openPoaModal(<?php echo e($record->id); ?>)" class="zret-action primary">Create POA</button>
                                    <?php elseif($record->status === \App\Models\ZretReturn::STATUS_POA_CREATED): ?>
                                        <?php if(empty($record->actual_pullout_at)): ?>
                                            <a href="<?php echo e(route('zret.show', $record->id)); ?>" class="zret-action primary">Confirm Pullout</a>
                                        <?php else: ?>
                                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('manage-grs')): ?>
                                                <a href="<?php echo e(route('grs.index', ['tab' => $record->grs_id ? 'draft' : 'awaiting', 'search' => $record->poa_number])); ?>" class="zret-action primary"><?php echo e($record->grs_id ? 'Continue GRS' : 'Receive Items'); ?></a>
                                            <?php else: ?>
                                                <a href="<?php echo e(route('poa.print', $record->poa_id)); ?>" target="_blank" rel="noopener" class="zret-action primary">Print POA</a>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    <?php elseif($record->status === \App\Models\ZretReturn::STATUS_RECEIVED): ?>
                                        <?php if($record->credit_memo_status === 'completed'): ?>
                                            <a href="<?php echo e(route('credit-memos.print', $record->credit_memo_id)); ?>" target="_blank" rel="noopener" class="zret-action primary">Print Credit Memo</a>
                                        <?php else: ?>
                                            <a href="<?php echo e(route('credit-memos.index', ['tab' => $record->credit_memo_id ? 'draft' : 'ready', 'search' => $record->zret_number])); ?>" class="zret-action primary"><?php echo e($record->credit_memo_id ? 'Continue Credit Memo' : 'Process Credit Memo'); ?></a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="zret-muted">No action available</span>
                                    <?php endif; ?>

                                    <?php if($record->poa_id && ($record->status !== \App\Models\ZretReturn::STATUS_POA_CREATED || auth()->user()->can('manage-grs'))): ?>
                                        <details class="zret-action-menu">
                                            <summary aria-label="More actions for <?php echo e($record->zret_number); ?>" title="More actions">•••</summary>
                                            <div>
                                                <a href="<?php echo e(route('poa.print', $record->poa_id)); ?>" target="_blank" rel="noopener">Print POA</a>
                                                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('manage-grs')): ?>
                                                    <?php if($record->grs_id && $record->grs_completed_at): ?>
                                                        <a href="<?php echo e(route('grs.print', $record->grs_id)); ?>" target="_blank" rel="noopener">Print GRS</a>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        </details>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="8">
                            <div class="zret-empty">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M9 7h6m-6 4h6m-6 4h3M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z"/></svg>
                                <strong>No returns in this stage</strong>
                                <span><?php echo e($tab === 'filed' ? 'Use “New Return” to start from a completed DR or SI.' : 'Records move here automatically as the return progresses.'); ?></span>
                            </div>
                        </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if($records->hasPages()): ?><div class="zret-pagination"><?php echo e($records->links()); ?></div><?php endif; ?>
    </div>

    <?php if($showReturnModal): ?>
        <div class="zret-modal-backdrop" wire:click.self="closeReturnModal">
            <div class="zret-modal zret-return-modal" role="dialog" aria-modal="true" aria-labelledby="zret-modal-title">
                <div class="zret-modal-header">
                    <div><span class="zret-modal-kicker">ZRET filing</span><h2 id="zret-modal-title">Create Customer Return</h2></div>
                    <button type="button" wire:click="closeReturnModal" class="zret-modal-close" aria-label="Close">×</button>
                </div>

                <div class="zret-form-progress">
                    <?php $__currentLoopData = [1 => 'Find document', 2 => 'Select items', 3 => 'Return details']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $number => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <button type="button" wire:click="backToStep(<?php echo e($number); ?>)" class="<?php echo e($formStep === $number ? 'active' : ''); ?> <?php echo e($formStep > $number ? 'done' : ''); ?>" <?php echo e($number > $formStep ? 'disabled' : ''); ?>>
                            <span><?php echo e($formStep > $number ? '✓' : $number); ?></span><?php echo e($label); ?>

                        </button>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>

                <div class="zret-modal-body">
                    <?php if($formStep === 1): ?>
                        <section class="zret-step-panel zret-lookup-panel">
                            <div class="zret-step-heading"><strong>Which document is being returned?</strong><span>Use the exact SAP document number.</span></div>
                            <div class="zret-reference-types">
                                <button type="button" wire:click="chooseReferenceType('DR')" class="<?php echo e($referenceType === 'DR' ? 'active' : ''); ?>"><strong>DR</strong><span>Delivery Receipt / DO</span></button>
                                <button type="button" wire:click="chooseReferenceType('SI')" class="<?php echo e($referenceType === 'SI' ? 'active' : ''); ?>"><strong>SI</strong><span>Sales Invoice / SO</span></button>
                            </div>
                            <label class="zret-field-label"><?php echo e($referenceType); ?> number</label>
                            <div class="zret-lookup-control">
                                <input wire:model.defer="referenceNumber" wire:keydown.enter="lookupReference" type="text" class="form-control" placeholder="<?php echo e($referenceType === 'DR' ? 'Enter DR or DO number' : 'Enter SI or SO number'); ?>" autofocus>
                                <button type="button" wire:click="lookupReference" wire:loading.attr="disabled" wire:target="lookupReference" class="btn btn-primary">
                                    <span wire:loading.remove wire:target="lookupReference">Find document</span><span wire:loading wire:target="lookupReference">Searching...</span>
                                </button>
                            </div>
                            <?php $__errorArgs = ['referenceNumber'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="zret-field-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            <div class="zret-lookup-tip"><strong>Tip:</strong> You can use the system-generated DR/SI number or the linked DO/SO number.</div>
                        </section>
                    <?php elseif($formStep === 2): ?>
                        <section class="zret-step-panel">
                            <div class="zret-document-summary">
                                <div><span>Customer</span><strong><?php echo e($documentSummary['customer_name'] ?? 'N/A'); ?></strong><small><?php echo e(!empty($documentSummary['bp_code']) ? 'BP '.str_pad((string) $documentSummary['bp_code'], 10, '0', STR_PAD_LEFT) : ''); ?></small></div>
                                <div><span>Sales document</span><strong>SI / SO <?php echo e($documentSummary['so_number'] ?? '—'); ?></strong><small>DR / DO <?php echo e($documentSummary['do_number'] ?? '—'); ?></small></div>
                                <div><span>Completed</span><strong><?php echo e($documentSummary['completed_at'] ?? '—'); ?></strong><small><?php echo e($documentSummary['pillar'] ?? ''); ?></small></div>
                            </div>
                            <div class="zret-step-heading inline"><div><strong>Select the items being returned</strong><span>Available quantity already subtracts earlier ZRET filings.</span></div><button type="button" wire:click="backToStep(1)" class="zret-text-button">Change document</button></div>
                            <?php $__errorArgs = ['items'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="zret-field-error block"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            <div class="zret-item-table-wrap">
                                <table class="zret-item-table">
                                    <thead><tr><th>Material</th><th class="num">Sold</th><th class="num">Previously filed</th><th class="num">Available</th><th class="return-col">Return quantity</th><th>Item remarks</th></tr></thead>
                                    <tbody>
                                        <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <tr wire:key="zret-form-item-<?php echo e($item['booking_item_id']); ?>">
                                                <td><strong><?php echo e($item['material_code']); ?></strong><span><?php echo e($item['material_description']); ?></span><small><?php echo e($item['unit_of_measure']); ?></small></td>
                                                <td class="num"><?php echo e(number_format($item['original_quantity'], 3)); ?></td>
                                                <td class="num"><?php echo e(number_format($item['returned_quantity'], 3)); ?></td>
                                                <td class="num available"><?php echo e(number_format($item['available_quantity'], 3)); ?></td>
                                                <td class="return-col">
                                                    <div class="zret-qty-control"><input wire:model.defer="items.<?php echo e($index); ?>.return_quantity" type="number" min="0" max="<?php echo e($item['available_quantity']); ?>" step="0.001" class="form-control"><button type="button" wire:click="useFullAvailableQuantity(<?php echo e($index); ?>)">All</button><button type="button" wire:click="clearItemQuantity(<?php echo e($index); ?>)">×</button></div>
                                                    <?php $__errorArgs = ["items.$index.return_quantity"];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="zret-field-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                                </td>
                                                <td><input wire:model.defer="items.<?php echo e($index); ?>.remarks" type="text" class="form-control" placeholder="Optional line reason"></td>
                                            </tr>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    <?php else: ?>
                        <section class="zret-step-panel">
                            <div class="zret-review-banner"><span>Ready to file</span><strong><?php echo e(collect($items)->filter(fn($item) => (float)($item['return_quantity'] ?? 0) > 0)->count()); ?> item(s) · <?php echo e(number_format(collect($items)->sum(fn($item) => (float)($item['return_quantity'] ?? 0)), 3)); ?> unit(s)</strong><small><?php echo e($referenceType); ?> <?php echo e($referenceNumber); ?> · <?php echo e($documentSummary['customer_name'] ?? ''); ?></small></div>
                            <div class="zret-form-grid">
                                <div><label>Pullout Reason <em>*</em></label><select wire:model.defer="pullOutReasonId" class="form-control"><option value="">Select a reason</option><?php $__currentLoopData = $reasons; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reason): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($reason->id); ?>"><?php echo e($reason->pull_out_reason_code); ?> — <?php echo e($reason->description); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select><?php $__errorArgs = ['pullOutReasonId'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="zret-field-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></div>
                                <div><label>Return Filing Date <em>*</em></label><input wire:model.defer="returnDate" type="date" max="<?php echo e(now()->toDateString()); ?>" class="form-control"><?php $__errorArgs = ['returnDate'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="zret-field-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></div>
                                <div class="wide"><label>Customer-facing Return Notes</label><textarea wire:model.defer="customerNotes" rows="3" class="form-control" placeholder="Reason or details that may appear on return documents..."></textarea><?php $__errorArgs = ['customerNotes'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="zret-field-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></div>
                                <div class="wide"><label>Internal DPC Notes</label><textarea wire:model.defer="internalNotes" rows="2" class="form-control" placeholder="Internal coordination notes (not for customer printouts)..."></textarea><?php $__errorArgs = ['internalNotes'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="zret-field-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></div>
                            </div>
                            <div class="zret-info-note"><strong>ZRET and POA stay separate.</strong> Filing this return records the request. You will create the POA from the queue after pullout scheduling is confirmed.</div>
                        </section>
                    <?php endif; ?>
                </div>

                <div class="zret-modal-footer">
                    <button type="button" wire:click="closeReturnModal" class="btn btn-outline">Cancel</button>
                    <div>
                        <?php if($formStep > 1): ?><button type="button" wire:click="backToStep(<?php echo e($formStep - 1); ?>)" class="btn btn-outline">Back</button><?php endif; ?>
                        <?php if($formStep === 2): ?><button type="button" wire:click="continueToDetails" class="btn btn-primary">Continue to details</button><?php endif; ?>
                        <?php if($formStep === 3): ?><button type="button" wire:click="fileReturn" wire:loading.attr="disabled" wire:target="fileReturn" class="btn btn-primary"><span wire:loading.remove wire:target="fileReturn">File Return (ZRET)</span><span wire:loading wire:target="fileReturn">Filing return...</span></button><?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if($showPoaModal): ?>
        <div class="zret-modal-backdrop" wire:click.self="closePoaModal">
            <div class="zret-modal zret-poa-modal" role="dialog" aria-modal="true">
                <div class="zret-modal-header"><div><span class="zret-modal-kicker">Next workflow step</span><h2>Create Pullout Authorization</h2></div><button type="button" wire:click="closePoaModal" class="zret-modal-close">×</button></div>
                <div class="zret-modal-body">
                    <div class="zret-poa-summary"><span>ZRET</span><strong><?php echo e($selectedZret['zret_number'] ?? ''); ?></strong><small><?php echo e($selectedZret['reference_type'] ?? ''); ?> <?php echo e($selectedZret['reference_number'] ?? ''); ?> · <?php echo e($selectedZret['customer_name'] ?? ''); ?></small></div>
                    <div class="zret-form-grid one-column"><div><label>Scheduled Pullout Date <span class="zret-optional">Optional</span></label><input wire:model.defer="scheduledPulloutDate" type="date" min="<?php echo e(now()->toDateString()); ?>" class="form-control"><?php $__errorArgs = ['scheduledPulloutDate'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="zret-field-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></div></div>
                    <?php $__errorArgs = ['selectedZretId'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="zret-field-error block"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    <div class="zret-info-note"><strong>What happens next?</strong> The POA will use the filed ZRET items and quantities, appear in the warehouse GRS queue, and open in a print-ready window.</div>
                </div>
                <div class="zret-modal-footer"><button type="button" wire:click="closePoaModal" class="btn btn-outline">Cancel</button><button type="button" wire:click="createPoa" wire:loading.attr="disabled" wire:target="createPoa" class="btn btn-primary"><span wire:loading.remove wire:target="createPoa">Create &amp; Open POA</span><span wire:loading wire:target="createPoa">Creating POA...</span></button></div>
            </div>
        </div>
    <?php endif; ?>

    <script>
        document.addEventListener('livewire:load', function () {
            window.addEventListener('open-poa-print', function (event) {
                window.open(event.detail.url, '_blank', 'noopener');
            });
        });
    </script>
</div>

<?php if (! $__env->hasRenderedOnce('0421086d-08ce-4f61-ba71-c531b1214ac2')): $__env->markAsRenderedOnce('0421086d-08ce-4f61-ba71-c531b1214ac2'); ?>
<?php $__env->startPush('styles'); ?>
    <?php echo app('Illuminate\Foundation\Vite')('resources/css/pages/zret-return-list.css'); ?>
<?php $__env->stopPush(); ?>
<?php endif; ?>
<?php /**PATH C:\xampp8.2\htdocs\star_dr\CBK-STAR\resources\views\livewire\dpc\zret-return-list.blade.php ENDPATH**/ ?>