
<div class="picklist-page">

    
    <div class="bk-header">
        <div>
            <h1 class="bk-title">Picklists</h1>
            <p class="bk-sub">All generated picklist forms</p>
        </div>
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create-picklists')): ?>
        <a href="<?php echo e(route('picklists.create')); ?>" class="btn btn-primary bk-new-btn">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="13" height="13"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
            Create Picklist
        </a>
        <?php endif; ?>
    </div>

    
    <div class="bk-filters">
        <div class="bk-filter-inner">
            
            <div class="bk-field bk-field--search">
                <svg class="bk-field-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z"/></svg>
                <input wire:model.debounce.800ms="search" type="text" placeholder="Search picklist #, DO #…" class="bk-input">
            </div>

            
            <div class="bk-daterange">
                <input wire:model.debounce.800ms="dateFrom" type="date" max="<?php echo e(now()->toDateString()); ?>" class="bk-date" title="From date">
                <span class="bk-date-sep">→</span>
                <input wire:model.debounce.800ms="dateTo" type="date" max="<?php echo e(now()->toDateString()); ?>" class="bk-date" title="To date">
            </div>

            
            <select wire:model="perPage" class="bk-select bk-select--rows">
                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>

            
            <button wire:click="exportExcel" wire:loading.attr="disabled" class="bk-export-btn" title="Export to Excel">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                Export
            </button>
        </div>
    </div>

    
    <div class="bk-table-card">
        <div class="bk-table-wrap">
            <table class="bk-table">
                <thead>
                    <tr>
                        <th class="sortable" wire:click="sortBy('picklist_number')">
                            Picklist # <?php if($sortField==='picklist_number'): ?><span class="sort-arrow"><?php echo $sortDirection==='asc'?'↑':'↓'; ?></span><?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('do_number')">
                            DO # <?php if($sortField==='do_number'): ?><span class="sort-arrow"><?php echo $sortDirection==='asc'?'↑':'↓'; ?></span><?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('so_number')">
                            SO # <?php if($sortField==='so_number'): ?><span class="sort-arrow"><?php echo $sortDirection==='asc'?'↑':'↓'; ?></span><?php endif; ?>
                        </th>
                        <th>Sold To</th>
                        <th style="text-align:center;">Items</th>
                        <th class="sortable" wire:click="sortBy('created_at')">
                            Created <?php if($sortField==='created_at'): ?><span class="sort-arrow"><?php echo $sortDirection==='asc'?'↑':'↓'; ?></span><?php endif; ?>
                        </th>
                        <th style="text-align:center; min-width:200px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $picklists; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $picklist): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="bk-row" wire:key="pl-<?php echo e($picklist->id); ?>">
                        <td><span class="bk-mono bk-primary"><?php echo e($picklist->picklist_number); ?></span></td>
                        <td><span class="bk-mono bk-muted"><?php echo e($picklist->do_number ?? '—'); ?></span></td>
                        <td><span class="bk-mono" style="color:#F59E0B; font-weight:700;"><?php echo e($picklist->so_number); ?></span></td>
                        <td>
                            <div class="bk-sold-name" title="<?php echo e($picklist->sold_to_name ?? $picklist->sold_to ?? '—'); ?>">
                                <?php echo e($picklist->sold_to_name ?? $picklist->sold_to ?? '—'); ?>

                            </div>
                            <?php if($picklist->sold_to_name && $picklist->sold_to): ?>
                                <div class="bk-sold-code"><?php echo e($picklist->sold_to); ?></div>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:center;">
                            <span class="bk-pill"><?php echo e($picklist->item_count ?? 0); ?></span>
                        </td>
                        <td class="bk-date-cell"><?php echo e(\Carbon\Carbon::parse($picklist->created_at)->format('M d, Y')); ?></td>
                        <td>
                            <div class="bk-actions">
                                <a href="<?php echo e(route('picklists.print', $picklist->id)); ?>" target="_blank" class="act-btn act-print">🖨 Print DR</a>
                                <a href="<?php echo e(route('picklists.show', $picklist->id)); ?>" class="act-btn act-view">View</a>
                                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create-picklists')): ?>
                                    <button wire:click="confirmDeleteDO(<?php echo e($picklist->id); ?>)" class="act-btn act-deletedo">Void DO</button>
                                <?php endif; ?>
                                <?php $role = auth()->user()?->role?->slug; ?>
                                <?php if(in_array($role, ['admin', 'dpc'], true)): ?>
                                    <button wire:click="confirmDeleteBooking(<?php echo e($picklist->id); ?>)" class="act-btn act-deletebooking">Void Booking</button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="7" class="bk-empty">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="32" height="32"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            No picklists found.
                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create-picklists')): ?>
                            <div style="margin-top:12px;">
                                <a href="<?php echo e(route('picklists.create')); ?>" class="btn btn-primary btn-sm">Create Picklist</a>
                            </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- {-- Pagination --} -->
        <?php if($picklists->hasPages()): ?>
        <div style="padding:10px 16px;border-top:0.5px solid var(--gray-100);background:#fff;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <div style="font-size:11px;color:var(--gray-400);">
                Showing <?php echo e($picklists->firstItem()); ?>–<?php echo e($picklists->lastItem()); ?> of <?php echo e($picklists->total()); ?> result<?php echo e($picklists->total() > 1 ? 's' : ''); ?>

            </div>
            <div style="display:flex;align-items:center;gap:6px;">
                <button type="button" wire:click="previousPage" wire:loading.attr="disabled" <?php if($picklists->onFirstPage()): echo 'disabled'; endif; ?>
                    style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:<?php echo e($picklists->onFirstPage() ? 'var(--gray-50)' : '#fff'); ?>;color:<?php echo e($picklists->onFirstPage() ? 'var(--gray-300)' : 'var(--gray-600)'); ?>;font-size:11px;font-weight:500;cursor:<?php echo e($picklists->onFirstPage() ? 'not-allowed' : 'pointer'); ?>;">
                    Prev
                </button>

                <?php for($page = 1; $page <= $picklists->lastPage(); $page++): ?>
                    <?php if($page === 1 || $page === $picklists->lastPage() || abs($page - $picklists->currentPage()) <= 1): ?>
                        <button type="button" wire:click="gotoPage(<?php echo e($page); ?>)" wire:loading.attr="disabled"
                            style="min-width:28px;padding:5px 8px;border:0.5px solid <?php echo e($page === $picklists->currentPage() ? 'var(--primary)' : 'var(--gray-200)'); ?>;border-radius:6px;background:<?php echo e($page === $picklists->currentPage() ? 'var(--primary)' : '#fff'); ?>;color:<?php echo e($page === $picklists->currentPage() ? '#fff' : 'var(--gray-600)'); ?>;font-size:11px;font-weight:500;cursor:pointer;">
                            <?php echo e($page); ?>

                        </button>
                    <?php elseif($page === 2 || $page === $picklists->lastPage() - 1): ?>
                        <span style="font-size:11px;color:var(--gray-300);padding:0 2px;">…</span>
                    <?php endif; ?>
                <?php endfor; ?>

                <button type="button" wire:click="nextPage" wire:loading.attr="disabled" <?php if(!$picklists->hasMorePages()): echo 'disabled'; endif; ?>
                    style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:<?php echo e(!$picklists->hasMorePages() ? 'var(--gray-50)' : '#fff'); ?>;color:<?php echo e(!$picklists->hasMorePages() ? 'var(--gray-300)' : 'var(--gray-600)'); ?>;font-size:11px;font-weight:500;cursor:<?php echo e(!$picklists->hasMorePages() ? 'not-allowed' : 'pointer'); ?>;">
                    Next
                </button>
            </div>
        </div>
        <?php endif; ?>
    </div>

    
    <?php if($showDeleteDOModal): ?>
    <?php if (isset($component)) { $__componentOriginal2cfaf2d8c559a20e3495c081df2d0b10 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal2cfaf2d8c559a20e3495c081df2d0b10 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.confirm-modal','data' => ['close' => 'closeDeleteDOModal','title' => 'Void DO Only','subtitle' => 'Removes this picklist/DO and resets booking to <strong>Booked</strong> so Sales Admin can edit.','iconBg' => '#FEF3C7','maxWidth' => '440px']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? (array) $attributes->getIterator() : [])); ?>
<?php $component->withName('confirm-modal'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag && $constructor = (new ReflectionClass(Illuminate\View\AnonymousComponent::class))->getConstructor()): ?>
<?php $attributes = $attributes->except(collect($constructor->getParameters())->map->getName()->all()); ?>
<?php endif; ?>
<?php $component->withAttributes(['close' => 'closeDeleteDOModal','title' => 'Void DO Only','subtitle' => 'Removes this picklist/DO and resets booking to <strong>Booked</strong> so Sales Admin can edit.','icon-bg' => '#FEF3C7','max-width' => '440px']); ?>
         <?php $__env->slot('icon', null, []); ?> 
            <svg width="20" height="20" fill="none" stroke="#D97706" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
         <?php $__env->endSlot(); ?>

        <div class="modal-notice">
            ℹ️ After voiding, Sales Admin can edit material, qty, and all item fields. A new DO # will be generated when re-picklisted.
        </div>
        <div class="form-group" style="margin-top:14px;">
            <label class="form-label">Remarks / Reason <span style="color:#DC2626;">*</span></label>
            <textarea wire:model.defer="deleteDORemarks" class="form-control" rows="3" placeholder="Enter reason for deleting this DO…"></textarea>
            <?php $__errorArgs = ['deleteDORemarks'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

         <?php $__env->slot('footer', null, []); ?> 
            <button wire:click="closeDeleteDOModal" class="btn btn-outline">Cancel</button>
            <button wire:click="deleteDO" wire:loading.attr="disabled" class="btn" style="flex:1;background:#F59E0B;color:#111;font-weight:700;border:none;">
                <span wire:loading.remove wire:target="deleteDO">Void DO</span>
                <span wire:loading wire:target="deleteDO">
                    <svg class="animate-spin" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 1 10 10"/></svg>
                </span>
            </button>
         <?php $__env->endSlot(); ?>
     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal2cfaf2d8c559a20e3495c081df2d0b10)): ?>
<?php $attributes = $__attributesOriginal2cfaf2d8c559a20e3495c081df2d0b10; ?>
<?php unset($__attributesOriginal2cfaf2d8c559a20e3495c081df2d0b10); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal2cfaf2d8c559a20e3495c081df2d0b10)): ?>
<?php $component = $__componentOriginal2cfaf2d8c559a20e3495c081df2d0b10; ?>
<?php unset($__componentOriginal2cfaf2d8c559a20e3495c081df2d0b10); ?>
<?php endif; ?>
    <?php endif; ?>

    
    <?php if($showDeleteBookingModal): ?>
    <?php if (isset($component)) { $__componentOriginal2cfaf2d8c559a20e3495c081df2d0b10 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal2cfaf2d8c559a20e3495c081df2d0b10 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.confirm-modal','data' => ['close' => 'closeDeleteBookingModal','title' => 'Void Booking','titleColor' => '#DC2626','subtitle' => 'This will void the booking, booking items, and related picklist/DO.','iconBg' => '#FEE2E2','maxWidth' => '440px']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? (array) $attributes->getIterator() : [])); ?>
<?php $component->withName('confirm-modal'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag && $constructor = (new ReflectionClass(Illuminate\View\AnonymousComponent::class))->getConstructor()): ?>
<?php $attributes = $attributes->except(collect($constructor->getParameters())->map->getName()->all()); ?>
<?php endif; ?>
<?php $component->withAttributes(['close' => 'closeDeleteBookingModal','title' => 'Void Booking','title-color' => '#DC2626','subtitle' => 'This will void the booking, booking items, and related picklist/DO.','icon-bg' => '#FEE2E2','max-width' => '440px']); ?>
         <?php $__env->slot('icon', null, []); ?> 
            <svg width="20" height="20" fill="none" stroke="#DC2626" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
         <?php $__env->endSlot(); ?>
         <?php $__env->slot('info', null, ['variant' => 'red']); ?> 
            ⚠️ This action is permanent. Only Admin and DPC can perform this action.
         <?php $__env->endSlot(); ?>

        <div class="form-group">
            <label class="form-label">Remarks / Reason <span style="color:#DC2626;">*</span></label>
            <textarea wire:model.defer="deleteBookingRemarks" class="form-control" rows="3" placeholder="Enter reason for deleting this booking…"></textarea>
            <?php $__errorArgs = ['deleteBookingRemarks'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

         <?php $__env->slot('footer', null, []); ?> 
            <button wire:click="closeDeleteBookingModal" class="btn btn-outline">Cancel</button>
            <button wire:click="deleteBooking" wire:loading.attr="disabled" class="btn btn-danger" style="flex:1;">
                <span wire:loading.remove wire:target="deleteBooking">Void Booking</span>
                <span wire:loading wire:target="deleteBooking">
                    <svg class="animate-spin" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 1 10 10"/></svg>
                    Voiding…
                </span>
            </button>
         <?php $__env->endSlot(); ?>
     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal2cfaf2d8c559a20e3495c081df2d0b10)): ?>
<?php $attributes = $__attributesOriginal2cfaf2d8c559a20e3495c081df2d0b10; ?>
<?php unset($__attributesOriginal2cfaf2d8c559a20e3495c081df2d0b10); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal2cfaf2d8c559a20e3495c081df2d0b10)): ?>
<?php $component = $__componentOriginal2cfaf2d8c559a20e3495c081df2d0b10; ?>
<?php unset($__componentOriginal2cfaf2d8c559a20e3495c081df2d0b10); ?>
<?php endif; ?>
    <?php endif; ?>

</div>

<?php if (! $__env->hasRenderedOnce('e64b0361-aaec-42ab-863a-87d8d7c493b1')): $__env->markAsRenderedOnce('e64b0361-aaec-42ab-863a-87d8d7c493b1'); ?>
    <?php $__env->startPush('styles'); ?>
        <?php echo app('Illuminate\Foundation\Vite')('resources/css/pages/picklist-list.css'); ?>
    <?php $__env->stopPush(); ?>
<?php endif; ?><?php /**PATH C:\Users\joshua.rolloque\Downloads\CBK-STAR-main\resources\views/livewire/picklist/picklist-list.blade.php ENDPATH**/ ?>