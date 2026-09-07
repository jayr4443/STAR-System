<div class="replacement-page">
    <div class="replacement-header">
        <div>
            <div class="replacement-eyebrow">After Sales · ZSER</div>
            <h1>Replacements</h1>
            <p>View replacement transactions from the original DR/SI through POA and warehouse receipt.</p>
        </div>
        <a wire:navigate href="<?php echo e(route('replacements.create')); ?>" class="btn btn-primary replacement-new">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            New Replacement
        </a>
    </div>

    <?php if(session()->has('success')): ?><div class="replacement-alert success"><?php echo e(session('success')); ?></div><?php endif; ?>
    <?php if(session()->has('error')): ?><div class="replacement-alert error"><?php echo e(session('error')); ?></div><?php endif; ?>

    <div class="replacement-workflow">
        <div class="active"><span>1</span><strong>Create Replacement</strong><small>ZSER + scrap upload</small></div><i></i>
        <div><span>2</span><strong>Print POA</strong><small>Customer pullout</small></div><i></i>
        <div><span>3</span><strong>Receive GRS</strong><small>Warehouse receipt</small></div>
    </div>

    <div class="replacement-tabs">
        <button type="button" wire:click="setTab('awaiting')" class="<?php echo e($tab === 'awaiting' ? 'active' : ''); ?>">For Pullout / GRS <span><?php echo e($counts['awaiting']); ?></span></button>
        <button type="button" wire:click="setTab('receiving')" class="<?php echo e($tab === 'receiving' ? 'active' : ''); ?>">GRS Drafts <span><?php echo e($counts['receiving']); ?></span></button>
        <button type="button" wire:click="setTab('completed')" class="<?php echo e($tab === 'completed' ? 'active' : ''); ?>">Completed <span><?php echo e($counts['completed']); ?></span></button>
    </div>

    <div class="card replacement-filters">
        <div class="replacement-search"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg><input wire:model.debounce.400ms="search" type="search" class="form-control" placeholder="Search replacement, original DR/SI, customer, POA or GRS..."></div>
        <select wire:model="perPage" class="form-control"><option value="10">10 rows</option><option value="25">25 rows</option><option value="50">50 rows</option></select>
        <button type="button" wire:click="clearFilters" class="btn btn-outline">Clear</button>
    </div>

    <div class="card replacement-table-card">
        <div class="replacement-table-scroll">
            <table class="replacement-table">
                <thead><tr><th>Replacement</th><th>Original Document</th><th>Customer</th><th>Items</th><th>Reason / Charging</th><th>POA / GRS</th><th>Status</th><th class="text-center">Action</th></tr></thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $records; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $record): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr wire:key="replacement-<?php echo e($record->id); ?>">
                            <td><strong class="replacement-number"><?php echo e($record->replacement_number); ?></strong><div class="replacement-secondary">SO <?php echo e($record->so_number ?: '—'); ?></div><div class="replacement-secondary">DO <?php echo e($record->do_number ?: '—'); ?></div></td>
                            <td><strong>SO <?php echo e($record->original_so_number ?: '—'); ?></strong><div class="replacement-secondary">DO <?php echo e($record->original_do_number ?: '—'); ?></div></td>
                            <td><strong><?php echo e($record->customer_name ?: 'N/A'); ?></strong><?php if($record->bp_code): ?><div class="replacement-secondary">BP <?php echo e(str_pad((string)$record->bp_code, 10, '0', STR_PAD_LEFT)); ?></div><?php endif; ?></td>
                            <td><strong><?php echo e(number_format((float)$record->replacement_quantity, 3)); ?> unit(s)</strong><div class="replacement-secondary"><?php echo e($record->item_count); ?> material(s)</div></td>
                            <td><strong><?php echo e($record->pull_out_reason_code ?: '—'); ?></strong><div class="replacement-secondary"><?php echo e($record->reason_description ?: 'No description'); ?></div><div class="replacement-secondary">Charge: <?php echo e($record->charging_department ?: '—'); ?></div></td>
                            <td><?php if($record->poa_id): ?><a href="<?php echo e(route('poa.print', $record->poa_id)); ?>" target="_blank" rel="noopener" class="replacement-link"><?php echo e($record->poa_number); ?></a><?php else: ?><span class="replacement-muted">No POA</span><?php endif; ?><div class="replacement-secondary">GRS <?php echo e($record->grs_number ?: 'pending'); ?></div></td>
                            <td><span class="replacement-status <?php echo e($record->grs_status ?: 'awaiting'); ?>"><?php echo e($record->grs_status === 'completed' ? 'Completed' : ($record->grs_status === 'draft' ? 'GRS Draft' : 'Awaiting GRS')); ?></span></td>
                            <td class="text-center"><div class="replacement-actions"><?php if($record->replacement_booking_id): ?><a href="<?php echo e(route('picklists.print.booking', $record->replacement_booking_id)); ?>" target="_blank" rel="noopener">Print SO</a><?php endif; ?> <?php if($record->poa_id): ?><a href="<?php echo e(route('poa.print', $record->poa_id)); ?>" target="_blank" rel="noopener">Print POA</a><?php endif; ?> <?php if($record->grs_status === 'completed'): ?><a href="<?php echo e(route('grs.print', $record->grs_id)); ?>" target="_blank" rel="noopener">Print GRS</a><?php endif; ?></div></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="8"><div class="replacement-empty"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M7 7h10M7 7l3-3M7 7l3 3m7 10H7m10 0l-3-3m3 3l-3 3"/></svg><strong>No replacements in this stage</strong><span>Create a replacement from an original DR or SI.</span></div></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if($records->hasPages()): ?><div class="replacement-pagination"><?php echo e($records->links()); ?></div><?php endif; ?>
    </div>
</div>

<?php if (! $__env->hasRenderedOnce('abac8495-75f0-4b64-9605-0a5573d371b1')): $__env->markAsRenderedOnce('abac8495-75f0-4b64-9605-0a5573d371b1'); ?>
<?php $__env->startPush('styles'); ?>
    <?php echo app('Illuminate\Foundation\Vite')('resources/css/pages/replacement-list.css'); ?>
<?php $__env->stopPush(); ?>
<?php endif; ?>
<?php /**PATH C:\xampp8.2\htdocs\star_dr\CBK-STAR\resources\views/livewire/replacement/replacement-list.blade.php ENDPATH**/ ?>