<?php
    $workflowSteps = [
        1 => ['Return Filed', 'DR or SI recorded'],
        2 => ['POA Created', 'Pullout authorized'],
        3 => ['Pulled Out', 'Released to warehouse'],
        4 => ['Warehouse / GRS', 'Items reconciled'],
        5 => ['Credit Memo', 'DPC processing'],
    ];
    $itemCount = count($items);
    $returnQuantity = collect($items)->sum(fn($item) => (float) $item['return_quantity']);
    $receivedQuantity = collect($items)->sum(fn($item) => (float) $item['received_quantity']);
    $returnValue = collect($items)->sum(fn($item) => (float) $item['total_amount']);
?>

<div class="zret-show-page">
    <?php if(session()->has('success')): ?><div class="zret-show-alert success"><?php echo e(session('success')); ?></div><?php endif; ?>
    <?php if(session()->has('error')): ?><div class="zret-show-alert error"><?php echo e(session('error')); ?></div><?php endif; ?>

    <a href="<?php echo e(route('zret.index')); ?>" class="zret-show-back">
        <span aria-hidden="true">←</span> Customer Returns
    </a>

    <header class="zret-show-header">
        <div>
            <div class="zret-show-eyebrow">Customer Return · ZRET</div>
            <div class="zret-show-title-row">
                <h1><?php echo e($return['zret_number']); ?></h1>
                <span class="zret-show-status <?php echo e(str_replace(' ', '-', strtolower($displayStatus))); ?>"><?php echo e($displayStatus); ?></span>
            </div>
            <p><?php echo e($return['customer_name'] ?: 'Unknown customer'); ?> · <?php echo e($return['reference_type']); ?> <?php echo e($return['reference_number']); ?></p>
        </div>

        <div class="zret-show-primary-action">
            <?php if($lifecycleKey === 'completed'): ?>
                <a href="<?php echo e(route('credit-memos.print', $return['credit_memo_id'])); ?>" target="_blank" rel="noopener" class="btn btn-primary">Print Credit Memo</a>
            <?php elseif($lifecycleKey === 'credit_memo_draft'): ?>
                <a href="<?php echo e(route('credit-memos.index', ['tab' => 'draft', 'search' => $return['credit_memo_number']])); ?>" class="btn btn-primary">Continue Credit Memo</a>
            <?php elseif($currentStage === 0): ?>
                <span class="zret-show-no-action">This return is cancelled</span>
            <?php elseif(empty($return['poa_id'])): ?>
                <a href="<?php echo e(route('zret.index', ['tab' => 'filed', 'search' => $return['zret_number']])); ?>" class="btn btn-primary">Create POA in Queue</a>
            <?php elseif(empty($return['actual_pullout_at'])): ?>
                <button type="button" wire:click="openPulloutConfirmation" class="btn btn-primary">Confirm Pullout</button>
            <?php elseif(empty($return['grs_id'])): ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('manage-grs')): ?>
                    <a href="<?php echo e(route('grs.index', ['tab' => 'awaiting', 'search' => $return['poa_number']])); ?>" class="btn btn-primary">Receive Items</a>
                <?php else: ?>
                    <a href="<?php echo e(route('poa.print', $return['poa_id'])); ?>" target="_blank" rel="noopener" class="btn btn-primary">Print POA</a>
                <?php endif; ?>
            <?php elseif(empty($return['grs_completed_at'])): ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('manage-grs')): ?>
                    <a href="<?php echo e(route('grs.index', ['tab' => 'draft', 'search' => $return['poa_number']])); ?>" class="btn btn-primary">Continue GRS</a>
                <?php else: ?>
                    <span class="zret-show-no-action">Warehouse receiving in progress</span>
                <?php endif; ?>
            <?php else: ?>
                <a href="<?php echo e(route('credit-memos.index', ['search' => $return['zret_number']])); ?>" class="btn btn-primary">Process Credit Memo</a>
            <?php endif; ?>
        </div>
    </header>

    <section class="zret-show-workflow" aria-label="Progress for <?php echo e($return['zret_number']); ?>">
        <?php $__currentLoopData = $workflowSteps; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $number => [$label, $description]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php
                $state = $currentStage === 0 ? 'cancelled' : ($number < $currentStage ? 'completed' : ($number === $currentStage ? 'current' : 'upcoming'));
            ?>
            <div class="zret-show-step <?php echo e($state); ?>" <?php if($state === 'current'): ?> aria-current="step" <?php endif; ?>>
                <span aria-hidden="true"><?php echo e($state === 'completed' ? '✓' : $number); ?></span>
                <div><strong><?php echo e($label); ?></strong><small><?php echo e($description); ?></small></div>
            </div>
            <?php if(!$loop->last): ?><div class="zret-show-line <?php echo e($number < $currentStage ? 'completed' : ''); ?>" aria-hidden="true"></div><?php endif; ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </section>

    <section class="zret-show-summary" aria-label="Return summary">
        <article><span>Source Document</span><strong><?php echo e($return['reference_type']); ?> <?php echo e($return['reference_number']); ?></strong><small>SO <?php echo e($return['so_number'] ?: '—'); ?> <?php if($return['do_number']): ?> · DO <?php echo e($return['do_number']); ?> <?php endif; ?></small></article>
        <article><span>Returned Items</span><strong><?php echo e($itemCount); ?> item(s) · <?php echo e(number_format($returnQuantity, 3)); ?> units</strong><small>₱<?php echo e(number_format($returnValue, 2)); ?> return value</small></article>
        <article><span>Pullout Reason</span><strong><?php echo e($return['pull_out_reason_code'] ?: 'Not specified'); ?></strong><small><?php echo e($return['reason_description'] ?: 'No description'); ?></small></article>
        <article><span>Filed</span><strong><?php echo e(\Illuminate\Support\Carbon::parse($return['return_date'])->format('M d, Y')); ?></strong><small>By <?php echo e($return['filed_by_name'] ?: 'Unknown user'); ?></small></article>
    </section>

    <?php if(!empty($return['has_exceptions'])): ?>
        <div class="zret-show-exception">
            <strong>Warehouse receipt has exceptions</strong>
            <span><?php echo e($return['exception_summary'] ?: 'Review the received quantities, condition, and disposition before processing the Credit Memo.'); ?></span>
        </div>
    <?php endif; ?>

    <div class="zret-show-layout">
        <main class="zret-show-main">
            <section class="card zret-show-section">
                <div class="zret-show-section-header">
                    <div><h2>Returned Items</h2><p>Compare the filed quantity with the warehouse receipt.</p></div>
                    <span><?php echo e(number_format($receivedQuantity, 3)); ?> / <?php echo e(number_format($returnQuantity, 3)); ?> received</span>
                </div>
                <div class="zret-show-table-wrap">
                    <table class="zret-show-table">
                        <thead><tr><th>Material</th><th class="num">Original Qty</th><th class="num">Return Qty</th><th class="num">Received Qty</th><th>Condition</th><th>Disposition</th></tr></thead>
                        <tbody>
                            <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <td><strong><?php echo e($item['material_code']); ?></strong><span><?php echo e($item['material_description']); ?></span><small><?php echo e($item['unit_of_measure']); ?> <?php if($item['remarks']): ?> · <?php echo e($item['remarks']); ?> <?php endif; ?></small></td>
                                    <td class="num"><?php echo e(number_format((float) $item['original_quantity'], 3)); ?></td>
                                    <td class="num return-qty"><?php echo e(number_format((float) $item['return_quantity'], 3)); ?></td>
                                    <td class="num received-qty"><?php echo e(number_format((float) $item['received_quantity'], 3)); ?></td>
                                    <td><?php echo e($item['condition'] ?: 'Pending receipt'); ?></td>
                                    <td><?php echo e($item['disposition'] ?: 'Pending receipt'); ?></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card zret-show-section">
                <div class="zret-show-section-header"><div><h2>Return Information</h2><p>Customer, destination, and filing notes.</p></div></div>
                <dl class="zret-show-details">
                    <div><dt>Customer</dt><dd><?php echo e($return['customer_name'] ?: 'N/A'); ?></dd></div>
                    <div><dt>BP Code</dt><dd><?php echo e($return['bp_code'] ? str_pad((string) $return['bp_code'], 10, '0', STR_PAD_LEFT) : 'N/A'); ?></dd></div>
                    <div><dt>Ship To</dt><dd><?php echo e($return['ship_to_name'] ?: $return['customer_name'] ?: 'N/A'); ?></dd></div>
                    <div><dt>Scheduled Pullout</dt><dd><?php echo e($return['scheduled_pullout_date'] ? \Illuminate\Support\Carbon::parse($return['scheduled_pullout_date'])->format('M d, Y') : 'Not scheduled'); ?></dd></div>
                    <div class="wide"><dt>Customer Notes</dt><dd><?php echo e($return['customer_notes'] ?: 'No customer-facing notes.'); ?></dd></div>
                    <div class="wide"><dt>Internal Notes</dt><dd><?php echo e($return['internal_notes'] ?: 'No internal notes.'); ?></dd></div>
                </dl>
            </section>
        </main>

        <aside class="zret-show-sidebar">
            <section class="card zret-show-section">
                <div class="zret-show-section-header"><div><h2>Documents</h2><p>Documents linked to this return.</p></div></div>
                <div class="zret-show-documents">
                    <article class="available"><div><span>Source <?php echo e($return['reference_type']); ?></span><strong><?php echo e($return['reference_number']); ?></strong></div><small>Original transaction</small></article>
                    <article class="<?php echo e($return['poa_id'] ? 'available' : ''); ?>">
                        <div><span>Pullout Authorization</span><strong><?php echo e($return['poa_number'] ?: 'Not created'); ?></strong></div>
                        <?php if($return['poa_id']): ?><a href="<?php echo e(route('poa.print', $return['poa_id'])); ?>" target="_blank" rel="noopener">Open</a><?php else: ?><small>Upcoming</small><?php endif; ?>
                    </article>
                    <article class="<?php echo e($return['grs_completed_at'] ? 'available' : ''); ?>">
                        <div><span>Goods Return Slip</span><strong><?php echo e($return['grs_number'] ?: ($return['grs_id'] ? 'Draft' : 'Not created')); ?></strong></div>
                        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('manage-grs')): ?>
                            <?php if($return['grs_completed_at']): ?><a href="<?php echo e(route('grs.print', $return['grs_id'])); ?>" target="_blank" rel="noopener">Open</a><?php else: ?><small><?php echo e($return['grs_id'] ? 'In progress' : 'Upcoming'); ?></small><?php endif; ?>
                        <?php else: ?>
                            <small><?php echo e($return['grs_completed_at'] ? 'Completed' : ($return['grs_id'] ? 'In progress' : 'Upcoming')); ?></small>
                        <?php endif; ?>
                    </article>
                    <article class="<?php echo e($return['credit_memo_id'] ? 'available' : ''); ?>"><div><span>Credit Memo</span><strong><?php echo e($return['credit_memo_number'] ?: 'Not created'); ?></strong></div><?php if($return['credit_memo_status'] === 'completed'): ?><a href="<?php echo e(route('credit-memos.print', $return['credit_memo_id'])); ?>" target="_blank" rel="noopener">Open</a><?php elseif($return['credit_memo_id']): ?><a href="<?php echo e(route('credit-memos.index', ['tab' => 'draft', 'search' => $return['credit_memo_number']])); ?>">Continue</a><?php else: ?><small><?php echo e($return['grs_completed_at'] ? 'Ready to process' : 'Upcoming'); ?></small><?php endif; ?></article>
                </div>
            </section>

            <section class="card zret-show-section">
                <div class="zret-show-section-header"><div><h2>Return Owner</h2><p>Person responsible for the next handoff.</p></div></div>
                <div class="zret-show-assignment">
                    <label for="zret-owner">Assigned To</label>
                    <select id="zret-owner" wire:model.defer="assignedTo" class="form-control">
                        <option value="">Unassigned</option>
                        <?php $__currentLoopData = $assignees; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $assignee): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($assignee['id']); ?>"><?php echo e($assignee['name']); ?><?php echo e($assignee['department'] ? ' · '.$assignee['department'] : ''); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <?php $__errorArgs = ['assignedTo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="zret-show-field-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    <button type="button" wire:click="updateAssignment" wire:loading.attr="disabled" wire:target="updateAssignment" class="btn btn-outline">Save Owner</button>
                    <?php if(!empty($return['assigned_at'])): ?>
                        <small>Last assigned <?php echo e(\Illuminate\Support\Carbon::parse($return['assigned_at'])->format('M d, Y · h:i A')); ?><?php if($return['assigned_by_name']): ?> by <?php echo e($return['assigned_by_name']); ?><?php endif; ?></small>
                    <?php endif; ?>
                </div>
            </section>

            <section class="card zret-show-section">
                <div class="zret-show-section-header"><div><h2>Activity</h2><p>Recorded workflow events.</p></div></div>
                <ol class="zret-show-activity">
                    <?php $__currentLoopData = $activity; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $event): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li><span aria-hidden="true"></span><div><strong><?php echo e($event['title']); ?></strong><p><?php echo e($event['description']); ?></p><time><?php echo e(\Illuminate\Support\Carbon::parse($event['timestamp'])->format('M d, Y · h:i A')); ?></time></div></li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ol>
            </section>
        </aside>
    </div>

    <?php if($showPulloutModal): ?>
        <div class="zret-show-modal-backdrop" wire:click.self="closePulloutConfirmation">
            <div class="zret-show-modal" role="dialog" aria-modal="true" aria-labelledby="pullout-modal-title">
                <div class="zret-show-modal-header">
                    <div><span>Workflow handoff</span><h2 id="pullout-modal-title">Confirm Customer Pullout</h2></div>
                    <button type="button" wire:click="closePulloutConfirmation" aria-label="Close">×</button>
                </div>
                <div class="zret-show-modal-body">
                    <p>Confirm that the items covered by <strong><?php echo e($return['poa_number']); ?></strong> were physically pulled out and released for delivery to the warehouse.</p>
                    <label for="actual-pullout-at">Actual Pullout Date and Time</label>
                    <input id="actual-pullout-at" wire:model.defer="actualPulloutAt" type="datetime-local" max="<?php echo e(now()->format('Y-m-d\TH:i')); ?>" class="form-control">
                    <?php $__errorArgs = ['actualPulloutAt'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="zret-show-field-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div class="zret-show-modal-footer">
                    <button type="button" wire:click="closePulloutConfirmation" class="btn btn-outline">Cancel</button>
                    <button type="button" wire:click="confirmPullout" wire:loading.attr="disabled" wire:target="confirmPullout" class="btn btn-primary">
                        <span wire:loading.remove wire:target="confirmPullout">Confirm Pullout</span><span wire:loading wire:target="confirmPullout">Confirming...</span>
                    </button>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if (! $__env->hasRenderedOnce('409f001b-fea4-439b-9ece-e5a9881b35e9')): $__env->markAsRenderedOnce('409f001b-fea4-439b-9ece-e5a9881b35e9'); ?>
<?php $__env->startPush('styles'); ?>
    <?php echo app('Illuminate\Foundation\Vite')('resources/css/pages/zret-return-show.css'); ?>
<?php $__env->stopPush(); ?>
<?php endif; ?>
<?php /**PATH C:\xampp8.2\htdocs\star_dr\CBK-STAR\resources\views/livewire/dpc/zret-return-show.blade.php ENDPATH**/ ?>