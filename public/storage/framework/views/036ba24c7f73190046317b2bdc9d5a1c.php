
<div class="picklist-page">
    
    <div class="picklist-page-header">
        <div>
            <h1>Picklists</h1>
            <p>All generated picklist forms</p>
        </div>

        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create-picklists')): ?>
        <div class="picklist-page-actions">
            <a href="<?php echo e(route('picklists.create')); ?>" class="btn btn-primary">
                + Create Picklist
            </a>
        </div>
        <?php endif; ?>
    </div>

    
    <div class="picklist-filter-card">
        <div class="picklist-filter-row">
            <input wire:model.debounce.300ms="search"
                   type="text"
                   placeholder="Search picklist #, DO #..."
                   class="form-control picklist-search">

            <select wire:model="perPage" class="form-control picklist-rows">
                <option value="10">10 rows</option>
                <option value="25">25 rows</option>
                <option value="50">50 rows</option>
                <option value="100">100 rows</option>
            </select>

            <!-- <button wire:click="clearFilters" class="btn btn-outline picklist-clear-btn">
                Clear
            </button> -->
        </div>
    </div>

    
    <div class="picklist-table-card">
        <div class="picklist-table-wrap">
            <table class="picklist-table">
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
        <div class="picklist-pagination">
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
    .picklist-page {
        padding: 4px 0;
    }

    .picklist-page-header {
        background: linear-gradient(135deg, #EEF5FF, #F8FBFF);
        border: 1px solid #D7E2F1;
        border-radius: 18px;
        padding: 22px 24px;
        margin-bottom: 20px;
        box-shadow: 0 12px 30px rgba(15,23,42,.05);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
    }

    .picklist-page-header h1 {
        margin: 0;
        font-size: 22px;
        font-weight: 800;
        color: #0F172A;
        letter-spacing: -.02em;
    }

    .picklist-page-header p {
        margin: 4px 0 0;
        color: #64748B;
        font-size: 14px;
    }

    .picklist-page-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .picklist-filter-card {
        background: #fff;
        border: 1px solid #E2E8F0;
        border-radius: 18px;
        padding: 24px;
        margin-bottom: 18px;
        box-shadow: 0 12px 30px rgba(15,23,42,.04);
    }

    .picklist-filter-row {
        display: flex;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
    }

    .picklist-search {
        width: 360px;
    }

    .picklist-rows {
        width: 155px;
    }

    .picklist-clear-btn {
        height: 42px;
        padding: 0 18px;
        border-radius: 11px;
        font-weight: 700;
    }

    .picklist-filter-row .form-control {
        height: 42px;
        border-radius: 11px;
        border: 1px solid #D7E2F1;
        font-size: 14px;
        color: #0F172A;
        box-shadow: none;
    }

    .picklist-filter-row .form-control:focus {
        border-color: #2563EB;
        box-shadow: 0 0 0 3px rgba(37,99,235,.12);
    }

    .picklist-table-card {
        background: #fff;
        border: 1px solid #E2E8F0;
        border-radius: 18px;
        overflow: hidden;
        box-shadow: 0 16px 35px rgba(15,23,42,.06);
    }

    .picklist-table-wrap {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .picklist-table {
        width: 100%;
        min-width: 900px;
        border-collapse: collapse;
        font-size: 13px;
    }

    .picklist-table thead tr {
        background: #F8FAFC !important;
        border-bottom: 1px solid #DDE6F3 !important;
    }

    .picklist-table th {
        padding: 13px 16px !important;
        font-size: 11px !important;
        font-weight: 800 !important;
        color: #52677F !important;
        text-align: left;
        white-space: nowrap;
    }

    .picklist-table td {
        padding: 13px 16px !important;
        border-bottom: 1px solid #EEF2F7;
        vertical-align: middle;
    }

    .picklist-table tbody tr {
        transition: background .15s ease;
    }

    .picklist-table tbody tr:hover {
        background: #F8FAFC !important;
    }

    .sortable {
        user-select: none;
        cursor: pointer;
    }

    .sortable:hover {
        background: #EFF6FF !important;
        color: #1D4ED8 !important;
    }

    .picklist-pagination {
        padding: 14px 18px;
        border-top: 1px solid #EEF2F7;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        background: #fff;
    }

    .pg-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 34px;
        height: 32px;
        padding: 0 10px;
        border: 1px solid #D7E2F1;
        background: #fff;
        border-radius: 9px;
        font-size: 12px;
        font-weight: 700;
        color: #334155;
        cursor: pointer;
        font-family: inherit;
        transition: all .12s;
        text-decoration: none;
    }

    .pg-btn:hover:not(.pg-disabled):not(.pg-active) {
        background: #F8FAFC;
        border-color: #94A3B8;
    }

    .pg-active {
        background: #1E3A8A;
        color: #fff;
        border-color: #1E3A8A;
        cursor: default;
    }

    .pg-disabled {
        opacity: .45;
        cursor: not-allowed;
        pointer-events: none;
    }

    .pg-ellipsis {
        font-size: 13px;
        color: #94A3B8;
        padding: 0 4px;
        line-height: 32px;
    }

    .act-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 30px;
        padding: 6px 11px;
        border-radius: 10px;
        font-size: 12px;
        font-weight: 800;
        cursor: pointer;
        border: 1px solid transparent;
        text-decoration: none;
        white-space: nowrap;
        transition: .15s ease;
        font-family: inherit;
    }

    .act-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 8px 16px rgba(15,23,42,.10);
    }

    .act-print {
        background: #FEF3C7;
        color: #92400E;
        border-color: #FDE68A;
    }

    .act-view {
        background: #fff;
        color: #1E3A8A;
        border-color: #D7E2F1;
    }

    .act-deletedo {
        background: #FFF7ED;
        color: #9A3412;
        border-color: #FED7AA;
    }

    .act-deletebooking {
        background: #FEE2E2;
        color: #DC2626;
        border: 1px solid #FECACA;
    }

    .act-deletebooking:hover {
        background: #FECACA;
        color: #B91C1C;
    }

    .modal-box {
        border-radius: 18px !important;
        box-shadow: 0 24px 80px rgba(15,23,42,.28) !important;
    }

    @media (max-width: 768px) {
        .picklist-page-header {
            flex-direction: column;
            align-items: stretch;
        }

        .picklist-page-actions .btn {
            width: 100%;
            justify-content: center;
        }

        .picklist-filter-row {
            flex-direction: column;
            align-items: stretch;
        }

        .picklist-search,
        .picklist-rows,
        .picklist-clear-btn {
            width: 100%;
        }

        .picklist-pagination {
            justify-content: center;
        }
    }
</style><?php /**PATH C:\xampp\htdocs\star_migrations_with_history\resources\views/livewire/picklist/picklist-list.blade.php ENDPATH**/ ?>