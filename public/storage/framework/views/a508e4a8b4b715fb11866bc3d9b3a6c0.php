
<div>
    
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:12px;">
        <div>
            <h1 style="font-size:20px; font-weight:800; color:var(--gray-800);">Picklists</h1>
            <p style="color:var(--gray-400); font-size:13px; margin-top:2px;">All generated picklist forms</p>
        </div>
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create-picklists')): ?>
        <a href="<?php echo e(route('picklists.create')); ?>" class="btn btn-primary">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14" style="margin-right:6px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            + Create Picklist
        </a>
        <?php endif; ?>
    </div>

    
    <div class="card mb-4" style="padding:14px 16px;">
        <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end;">
            <div style="flex:1; min-width:200px;">
                <label class="form-label" style="font-size:11px; margin-bottom:4px;">SEARCH</label>
                <div style="position:relative;">
                    <svg style="position:absolute; left:10px; top:50%; transform:translateY(-50%); color:var(--gray-400);" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/></svg>
                    <input wire:model.debounce.300ms="search" type="text" placeholder="Search picklist #, DO #..." class="form-control" style="padding-left:32px;">
                </div>
            </div>

            <div style="min-width:100px;">
                <label class="form-label" style="font-size:11px; margin-bottom:4px;">ROWS</label>
                <select wire:model="perPage" class="form-control">
                    <option value="10">10 rows</option>
                    <option value="25">25 rows</option>
                    <option value="50">50 rows</option>
                    <option value="100">100 rows</option>
                </select>
            </div>
            <div>
                <button wire:click="clearFilters" class="btn btn-outline" style="font-size:12px; padding:7px 14px;">
                    Clear
                </button>
            </div>
        </div>
    </div>

    
    <div class="card" style="padding:0; overflow:hidden;">
        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse; font-size:13px; min-width:800px;">
                <thead>
                    <tr style="background:var(--gray-50); border-bottom:1px solid var(--gray-200);">
                        <th class="sortable" wire:click="sortBy('picklist_number')" style="padding:12px 16px; text-align:left; font-size:12px; font-weight:700; color:var(--gray-600); cursor:pointer;">
                            Picklist #
                            <?php if($sortField === 'picklist_number'): ?>
                                <span style="color:var(--primary);"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('do_number')" style="padding:12px 16px; text-align:left; font-size:12px; font-weight:700; color:var(--gray-600); cursor:pointer;">
                            DO Number
                            <?php if($sortField === 'do_number'): ?>
                                <span style="color:var(--primary);"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('so_number')" style="padding:12px 16px; text-align:left; font-size:12px; font-weight:700; color:var(--gray-600); cursor:pointer;">
                            SO Number
                            <?php if($sortField === 'so_number'): ?>
                                <span style="color:var(--primary);"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th style="padding:12px 16px; text-align:left; font-size:12px; font-weight:700; color:var(--gray-600);">Sold To</th>
                        <th style="padding:12px 16px; text-align:center; font-size:12px; font-weight:700; color:var(--gray-600);">Items</th>

                        <th class="sortable" wire:click="sortBy('created_at')" style="padding:12px 16px; text-align:left; font-size:12px; font-weight:700; color:var(--gray-600); cursor:pointer; white-space:nowrap;">
                            Created
                            <?php if($sortField === 'created_at'): ?>
                                <span style="color:var(--primary);"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th style="padding:12px 16px; text-align:center; font-size:12px; font-weight:700; color:var(--gray-600);">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $picklists; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $picklist): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr style="border-bottom:1px solid var(--gray-100); transition:background .1s;" onmouseover="this.style.background='var(--gray-50)'" onmouseout="this.style.background=''">
                        <td style="padding:12px 16px; font-weight:700; font-family:monospace; font-size:13px; color:var(--primary);"><?php echo e($picklist->picklist_number); ?></td>
                        <td style="padding:12px 16px; font-family:monospace; font-size:12px; color:var(--gray-600);"><?php echo e($picklist->do_number ?? '—'); ?></td>
                        <td style="padding:12px 16px; font-family:monospace; font-size:12px; color:#F59E0B;"><?php echo e($picklist->so_number); ?></td>
                        <td style="padding:12px 16px; max-width:200px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"
                            title="<?php echo e($picklist->sold_to_name ?? $picklist->sold_to ?? '—'); ?>">
                            <?php echo e($picklist->sold_to_name ?? $picklist->sold_to ?? '—'); ?>

                        </td>

                        <td style="padding:12px 16px; text-align:center;">
                            <span style="background:var(--gray-100); color:var(--gray-600); padding:4px 8px; border-radius:4px; font-size:12px; font-weight:600;">
                                <?php echo e($picklist->items_count ?? $picklist->total_items ?? 0); ?>

                            </span>
                        </td>

                        <td style="padding:12px 16px; font-size:12px; color:var(--gray-500); white-space:nowrap;">
                            <?php echo e(\Carbon\Carbon::parse($picklist->created_at)->format('M d, Y')); ?>

                        </td>
                        <td style="padding:12px 16px;">
                            <div style="display:flex; gap:6px; justify-content:center; flex-wrap:wrap;">
                                <!-- Print DR button -->
                                <a href="<?php echo e(route('picklists.print', $picklist->id)); ?>" target="_blank" class="act-btn act-print">🖨 Print DR</a>
                                <!-- View button -->
                                <a href="<?php echo e(route('picklists.show', $picklist->id)); ?>" class="act-btn act-view">View</a>
                                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create-picklists')): ?>
                                <!-- Delete DO — resets booking so Sales Admin can rebook -->
                                <button wire:click="confirmDeleteDO(<?php echo e($picklist->id); ?>)" class="act-btn act-deletedo">Del DO</button>
                                <?php endif; ?>

                                <?php
                                $role = auth()->user()?->role?->slug;
                                ?>

                                <?php if(in_array($role, ['admin', 'dpc'], true)): ?>
                                    <button wire:click="confirmDeleteBooking(<?php echo e($picklist->id); ?>)" class="act-btn act-deletebooking">
                                        Del Booking
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="7" style="text-align:center; padding:48px; color:var(--gray-400);">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="48" height="48" style="margin:0 auto 12px; display:block; opacity:.3;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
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
        
        
        <?php if($picklists->hasPages()): ?>
        <div style="padding:14px 18px; border-top:1px solid var(--gray-100); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <div style="font-size:12px; color:var(--gray-500);">
                Showing <strong><?php echo e($picklists->firstItem()); ?></strong>–<strong><?php echo e($picklists->lastItem()); ?></strong> of <strong><?php echo e($picklists->total()); ?></strong>
            </div>
            <div style="display:flex; gap:4px; flex-wrap:wrap; align-items:center;">
                <?php if($picklists->onFirstPage()): ?>
                    <span class="pg-btn pg-disabled">‹ Prev</span>
                <?php else: ?>
                    <button wire:click="previousPage" wire:loading.attr="disabled" class="pg-btn">‹ Prev</button>
                <?php endif; ?>

                <?php
                    $cur  = $picklists->currentPage();
                    $last = $picklists->lastPage();
                    $st   = max(1, $cur - 2);
                    $en   = min($last, $cur + 2);
                ?>
                <?php if($st > 1): ?>
                    <button wire:click="gotoPage(1)" class="pg-btn">1</button>
                    <?php if($st > 2): ?><span class="pg-ellipsis">…</span><?php endif; ?>
                <?php endif; ?>
                <?php for($p = $st; $p <= $en; $p++): ?>
                    <?php if($p == $cur): ?>
                        <span class="pg-btn pg-active"><?php echo e($p); ?></span>
                    <?php else: ?>
                        <button wire:click="gotoPage(<?php echo e($p); ?>)" class="pg-btn"><?php echo e($p); ?></button>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if($en < $last): ?>
                    <?php if($en < $last - 1): ?><span class="pg-ellipsis">…</span><?php endif; ?>
                    <button wire:click="gotoPage(<?php echo e($last); ?>)" class="pg-btn"><?php echo e($last); ?></button>
                <?php endif; ?>

                <?php if($picklists->hasMorePages()): ?>
                    <button wire:click="nextPage" wire:loading.attr="disabled" class="pg-btn">Next ›</button>
                <?php else: ?>
                    <span class="pg-btn pg-disabled">Next ›</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    
    <?php if($showDeleteDOModal): ?>
    <div class="modal-backdrop" wire:click.self="closeDeleteDOModal">
        <div class="modal-box" style="max-width:440px;">
            <div style="display:flex; align-items:center; gap:12px; margin-bottom:16px;">
                <div style="width:44px; height:44px; background:#FFF3CD; border-radius:50%; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                    <svg width="22" height="22" fill="none" stroke="#F59E0B" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </div>
                <div>
                    <div class="modal-title">Delete DO Only</div>
                    <div class="modal-subtitle" style="margin:0;">Removes this picklist/DO and resets booking to <strong>Booked</strong> so Sales Admin can edit.</div>
                </div>
            </div>
            <div style="background:#EFF6FF; border:1px solid #BFDBFE; border-radius:8px; padding:10px 12px; margin-bottom:16px; font-size:12px; color:#1E40AF;">
                ℹ️ After deletion, Sales Admin can edit material, qty, and all item fields. A new DO # will be generated when re-pickisted.
            </div>
            <div class="form-group">
                <label class="form-label">Remarks / Reason <span style="color:#DC2626;">*</span></label>
                <textarea wire:model.defer="deleteDORemarks" class="form-control" rows="3" placeholder="Enter reason for deleting this DO..."></textarea>
                <?php $__errorArgs = ['deleteDORemarks'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div style="display:flex; gap:10px; margin-top:4px;">
                <button wire:click="closeDeleteDOModal" class="btn btn-outline" style="flex:1;">Cancel</button>
                <button wire:click="deleteDO" wire:loading.attr="disabled" class="btn" style="flex:1; background:#F59E0B; color:#111; font-weight:700; border:none;">
                    <span wire:loading.remove wire:target="deleteDO">Delete DO</span>
                    <span wire:loading wire:target="deleteDO"><svg class="animate-spin" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 1 10 10"/></svg></span>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if($showDeleteBookingModal): ?>
    <div class="modal-backdrop" wire:click.self="closeDeleteBookingModal">
        <div class="modal-box" style="max-width:440px;">
            <div class="modal-title">Delete Booking</div>
            <div class="modal-subtitle">
                This will delete the booking, booking items, and related picklist/DO.
            </div>

            <div style="background:#FEE2E2; border:1px solid #FCA5A5; border-radius:8px; padding:10px 12px; margin:16px 0; font-size:12px; color:#991B1B;">
                ⚠️ This action is permanent. Only Admin and DPC can perform this action.
            </div>

            <div class="form-group">
                <label class="form-label">Remarks / Reason <span style="color:#DC2626;">*</span></label>
                <textarea wire:model.defer="deleteBookingRemarks" class="form-control" rows="3" placeholder="Enter reason for deleting this booking..."></textarea>
                <?php $__errorArgs = ['deleteBookingRemarks'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>

            <div style="display:flex; gap:10px; margin-top:4px;">
                <button wire:click="closeDeleteBookingModal" class="btn btn-outline" style="flex:1;">Cancel</button>

                <button wire:click="deleteBooking" wire:loading.attr="disabled" class="btn" style="flex:1; background:#DC2626; color:#fff; font-weight:700; border:none;">
                    <span wire:loading.remove wire:target="deleteBooking">Delete Booking</span>
                    <span wire:loading wire:target="deleteBooking">Deleting...</span>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

</div>

<style>
    .sortable { user-select: none; }
    .sortable:hover { background-color: var(--gray-100); }
    .pg-btn {
        display:inline-flex; align-items:center; justify-content:center;
        min-width:34px; height:32px; padding:0 10px;
        border:1.5px solid var(--gray-200); background:#fff;
        border-radius:7px; font-size:12px; font-weight:600; color:var(--gray-700);
        cursor:pointer; font-family:inherit; transition:all .12s;
    }
    .pg-btn:hover:not(.pg-disabled):not(.pg-active) { background:var(--gray-50); border-color:var(--gray-300); }
    .pg-active  { background:var(--primary); color:#fff; border-color:var(--primary); cursor:default; }
    .pg-disabled{ opacity:.45; cursor:not-allowed; pointer-events:none; }
    .pg-ellipsis{ font-size:13px; color:var(--gray-400); padding:0 4px; line-height:32px; }
    .act-btn {
        display:inline-flex; align-items:center; justify-content:center;
        padding:4px 9px; border-radius:6px; font-size:11px; font-weight:700;
        cursor:pointer; border:none; text-decoration:none; white-space:nowrap;
        transition:opacity .15s; font-family:inherit;
    }
    .act-btn:hover { opacity:.85; }
    .act-print    { background:#F59E0B; color:#111; }
    .act-view     { background:var(--gray-100); color:var(--gray-700); border:1px solid var(--gray-200); }
    .act-deletedo { background:#FFF3CD; color:#92400E; }

    .act-deletebooking {
        background: #FEE2E2;   /* light red */
        color: #DC2626;        /* red text */
        border: 1px solid #FECACA;
    }

    .act-deletebooking:hover {
        background: #FECACA;
        color: #B91C1C;
    }
</style><?php /**PATH C:\xampp\htdocs\star_migrations\resources\views/livewire/picklist/picklist-list.blade.php ENDPATH**/ ?>