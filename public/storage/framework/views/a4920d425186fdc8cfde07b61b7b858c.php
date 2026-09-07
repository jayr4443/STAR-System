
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
                <input wire:model.debounce.300ms="search" type="text" placeholder="Search picklist #, DO #…" class="bk-input">
            </div>

            
            <div class="bk-daterange">
                <input wire:model.lazy="dateFrom" type="date" max="<?php echo e(now()->toDateString()); ?>" class="bk-date" title="From date">
                <span class="bk-date-sep">→</span>
                <input wire:model.lazy="dateTo" type="date" max="<?php echo e(now()->toDateString()); ?>" class="bk-date" title="To date">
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
                            <span class="bk-pill"><?php echo e($picklist->items_count ?? $picklist->total_items ?? 0); ?></span>
                        </td>
                        <td class="bk-date-cell"><?php echo e(\Carbon\Carbon::parse($picklist->created_at)->format('M d, Y')); ?></td>
                        <td>
                            <div class="bk-actions">
                                <a href="<?php echo e(route('picklists.print', $picklist->id)); ?>" target="_blank" class="act-btn act-print">🖨 Print DR</a>
                                <a href="<?php echo e(route('picklists.show', $picklist->id)); ?>" class="act-btn act-view">View</a>
                                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create-picklists')): ?>
                                    <button wire:click="confirmDeleteDO(<?php echo e($picklist->id); ?>)" class="act-btn act-deletedo">Del DO</button>
                                <?php endif; ?>
                                <?php $role = auth()->user()?->role?->slug; ?>
                                <?php if(in_array($role, ['admin', 'dpc'], true)): ?>
                                    <button wire:click="confirmDeleteBooking(<?php echo e($picklist->id); ?>)" class="act-btn act-deletebooking">Del Booking</button>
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

        
        <?php if($picklists->hasPages()): ?>
        <div class="bk-pagination">
            <span class="bk-page-info"><?php echo e($picklists->firstItem()); ?>–<?php echo e($picklists->lastItem()); ?> of <?php echo e($picklists->total()); ?></span>
            <div class="bk-page-btns">
                <?php if($picklists->onFirstPage()): ?>
                    <span class="pg-btn pg-disabled">‹</span>
                <?php else: ?>
                    <button wire:click="previousPage" wire:loading.attr="disabled" class="pg-btn">‹</button>
                <?php endif; ?>

                <?php
                    $cur  = $picklists->currentPage();
                    $last = $picklists->lastPage();
                    $start = max(1, $cur - 2);
                    $end   = min($last, $cur + 2);
                ?>
                <?php if($start > 1): ?>
                    <button wire:click="gotoPage(1)" class="pg-btn">1</button>
                    <?php if($start > 2): ?><span class="pg-ellipsis">…</span><?php endif; ?>
                <?php endif; ?>
                <?php for($p = $start; $p <= $end; $p++): ?>
                    <?php if($p == $cur): ?>
                        <span class="pg-btn pg-active"><?php echo e($p); ?></span>
                    <?php else: ?>
                        <button wire:click="gotoPage(<?php echo e($p); ?>)" class="pg-btn"><?php echo e($p); ?></button>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if($end < $last): ?>
                    <?php if($end < $last - 1): ?><span class="pg-ellipsis">…</span><?php endif; ?>
                    <button wire:click="gotoPage(<?php echo e($last); ?>)" class="pg-btn"><?php echo e($last); ?></button>
                <?php endif; ?>
                <?php if($picklists->hasMorePages()): ?>
                    <button wire:click="nextPage" wire:loading.attr="disabled" class="pg-btn">›</button>
                <?php else: ?>
                    <span class="pg-btn pg-disabled">›</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    
    <?php if($showDeleteDOModal): ?>
    <div class="modal-backdrop" wire:click.self="closeDeleteDOModal">
        <div class="modal-box" style="max-width:440px;">
            <div class="modal-icon-row">
                <div class="modal-icon" style="background:#FEF3C7;">
                    <svg width="20" height="20" fill="none" stroke="#D97706" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </div>
                <div>
                    <div class="modal-title">Delete DO Only</div>
                    <div class="modal-subtitle">Removes this picklist/DO and resets booking to <strong>Booked</strong> so Sales Admin can edit.</div>
                </div>
            </div>
            <div class="modal-notice">
                ℹ️ After deletion, Sales Admin can edit material, qty, and all item fields. A new DO # will be generated when re-picklisted.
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
            <div class="modal-footer">
                <button wire:click="closeDeleteDOModal" class="btn btn-outline">Cancel</button>
                <button wire:click="deleteDO" wire:loading.attr="disabled" class="btn" style="flex:1;background:#F59E0B;color:#111;font-weight:700;border:none;">
                    <span wire:loading.remove wire:target="deleteDO">Delete DO</span>
                    <span wire:loading wire:target="deleteDO">
                        <svg class="animate-spin" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 1 10 10"/></svg>
                    </span>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    
    <?php if($showDeleteBookingModal): ?>
    <div class="modal-backdrop" wire:click.self="closeDeleteBookingModal">
        <div class="modal-box" style="max-width:440px;">
            <div class="modal-icon-row">
                <div class="modal-icon" style="background:#FEE2E2;">
                    <svg width="20" height="20" fill="none" stroke="#DC2626" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </div>
                <div>
                    <div class="modal-title" style="color:#DC2626;">Delete Booking</div>
                    <div class="modal-subtitle">This will delete the booking, booking items, and related picklist/DO.</div>
                </div>
            </div>
            <div class="modal-info modal-info--red">
                ⚠️ This action is permanent. Only Admin and DPC can perform this action.
            </div>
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
            <div class="modal-footer">
                <button wire:click="closeDeleteBookingModal" class="btn btn-outline">Cancel</button>
                <button wire:click="deleteBooking" wire:loading.attr="disabled" class="btn btn-danger" style="flex:1;">
                    <span wire:loading.remove wire:target="deleteBooking">Delete Booking</span>
                    <span wire:loading wire:target="deleteBooking">
                        <svg class="animate-spin" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 1 10 10"/></svg>
                        Deleting…
                    </span>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

</div>

<style>
/* ─── Base ─────────────────────────────────────────────────────────────── */
.picklist-page { padding: 4px 0; }

/* ─── Header ───────────────────────────────────────────────────────────── */
.bk-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 18px 22px;
    margin-bottom: 14px;
    background: #fff;
    border: 1px solid #E8EDF4;
    border-radius: 14px;
    box-shadow: 0 1px 4px rgba(15,23,42,.05);
}
.bk-title { margin: 0; font-size: 20px; font-weight: 800; color: #0F172A; }
.bk-sub   { margin: 3px 0 0; font-size: 13px; color: #64748B; }
.bk-new-btn {
    display: inline-flex; align-items: center; gap: 6px;
    height: 36px; padding: 0 16px; border-radius: 10px;
    font-size: 13px; font-weight: 700; white-space: nowrap;
    flex-shrink: 0;
}

/* ─── Filters ──────────────────────────────────────────────────────────── */
.bk-filters {
    background: #fff;
    border: 1px solid #E8EDF4;
    border-radius: 14px;
    padding: 14px 16px;
    margin-bottom: 14px;
    box-shadow: 0 1px 4px rgba(15,23,42,.04);
}
.bk-filter-inner {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.bk-field {
    position: relative;
    display: flex;
    align-items: center;
}
.bk-field-icon {
    position: absolute;
    left: 10px;
    color: #94A3B8;
    pointer-events: none;
    flex-shrink: 0;
}
.bk-field--search { flex: 1 1 200px; min-width: 160px; }
.bk-input {
    width: 100%;
    height: 36px;
    padding: 0 10px 0 32px;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    font-size: 13px;
    color: #0F172A;
    background: #F8FAFC;
    outline: none;
    transition: border-color .15s, box-shadow .15s;
    box-sizing: border-box;
}
.bk-input:focus {
    border-color: #2563EB;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(37,99,235,.1);
}
.bk-select {
    height: 36px;
    padding: 0 28px 0 10px;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    font-size: 13px;
    color: #0F172A;
    background: #F8FAFC url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6' viewBox='0 0 10 6'%3E%3Cpath d='M1 1l4 4 4-4' stroke='%2394A3B8' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E") no-repeat right 10px center;
    appearance: none;
    -webkit-appearance: none;
    outline: none;
    cursor: pointer;
    transition: border-color .15s;
    flex: 1 1 130px;
    min-width: 0;
}
.bk-select:focus { border-color: #2563EB; background-color: #fff; box-shadow: 0 0 0 3px rgba(37,99,235,.1); }
.bk-select--rows { flex: 0 0 72px; min-width: 72px; }
.bk-daterange {
    display: flex;
    align-items: center;
    gap: 4px;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    background: #F8FAFC;
    padding: 0 8px;
    height: 36px;
    flex: 0 0 auto;
    transition: border-color .15s, box-shadow .15s;
}
.bk-daterange:focus-within {
    border-color: #2563EB;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(37,99,235,.1);
}
.bk-date {
    border: none;
    background: transparent;
    font-size: 12px;
    color: #0F172A;
    outline: none;
    width: 128px;
    height: 100%;
    padding: 0;
    cursor: pointer;
}
.bk-date-sep { font-size: 11px; color: #94A3B8; flex-shrink: 0; }
.bk-export-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    height: 36px;
    padding: 0 14px;
    border: 1px solid #16A34A;
    background: #16A34A;
    color: #fff;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
    flex-shrink: 0;
    transition: background .15s;
    font-family: inherit;
}
.bk-export-btn:hover    { background: #15803D; }
.bk-export-btn:disabled { opacity: .6; cursor: not-allowed; }

/* ─── Table card ───────────────────────────────────────────────────────── */
.bk-table-card {
    background: #fff;
    border: 1px solid #E8EDF4;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 1px 6px rgba(15,23,42,.06);
}
.bk-table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
.bk-table {
    width: 100%;
    min-width: 860px;
    border-collapse: collapse;
    font-size: 13px;
}
.bk-table thead tr {
    background: #F8FAFC;
    border-bottom: 1px solid #E8EDF4;
}
.bk-table th {
    padding: 11px 14px;
    font-size: 11px;
    font-weight: 700;
    color: #64748B;
    text-align: left;
    white-space: nowrap;
    letter-spacing: .4px;
    text-transform: uppercase;
}
.bk-table td {
    padding: 11px 14px;
    border-bottom: 1px solid #F1F5F9;
    vertical-align: middle;
}
.bk-row:last-child td { border-bottom: none; }
.bk-row:hover { background: #FAFBFD; }
.sortable { cursor: pointer; user-select: none; }
.sortable:hover { color: #1D4ED8; background: #EFF6FF; }
.sort-arrow { color: #2563EB; margin-left: 2px; }

/* ─── Cell helpers ─────────────────────────────────────────────────────── */
.bk-mono    { font-family: monospace; font-size: 12px; }
.bk-primary { color: #1E3A8A; font-weight: 700; }
.bk-muted   { color: #64748B; }
.bk-pill {
    display: inline-block;
    background: #F1F5F9;
    color: #475569;
    padding: 2px 8px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}
.bk-sold-name {
    font-weight: 600;
    font-size: 13px;
    max-width: 200px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.bk-sold-code { font-size: 11px; color: #94A3B8; margin-top: 1px; }
.bk-date-cell { font-size: 12px; color: #64748B; white-space: nowrap; }
.bk-empty {
    text-align: center;
    padding: 52px 24px;
    color: #94A3B8;
}
.bk-empty svg { display: block; margin: 0 auto 10px; opacity: .35; }

/* ─── Actions ──────────────────────────────────────────────────────────── */
.bk-actions {
    display: flex;
    gap: 4px;
    justify-content: center;
    flex-wrap: wrap;
    align-items: center;
}
.act-btn {
    display: inline-flex; align-items: center; justify-content: center;
    min-height: 28px; padding: 4px 10px;
    border-radius: 7px; font-size: 11px; font-weight: 700;
    cursor: pointer; border: 1px solid transparent;
    text-decoration: none; white-space: nowrap;
    transition: .12s ease; font-family: inherit;
}
.act-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 10px rgba(15,23,42,.1); }
.act-print       { background: #FEF9C3; color: #854D0E; border-color: #FDE047; }
.act-view        { background: #F8FAFC; color: #1E3A8A; border-color: #CBD5E1; }
.act-deletedo    { background: #FFF7ED; color: #9A3412; border-color: #FED7AA; }
.act-deletebooking { background: #FEE2E2; color: #DC2626; border-color: #FECACA; }
.act-deletebooking:hover { background: #FECACA; color: #B91C1C; }

/* ─── Pagination ───────────────────────────────────────────────────────── */
.bk-pagination {
    padding: 12px 16px;
    border-top: 1px solid #F1F5F9;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}
.bk-page-info { font-size: 12px; color: #64748B; }
.bk-page-btns { display: flex; gap: 3px; flex-wrap: wrap; align-items: center; }
.pg-btn {
    display: inline-flex; align-items: center; justify-content: center;
    min-width: 30px; height: 30px; padding: 0 8px;
    border: 1px solid #E2E8F0; background: #fff;
    border-radius: 7px; font-size: 12px; font-weight: 700;
    color: #334155; cursor: pointer; font-family: inherit;
    transition: all .1s; text-decoration: none;
}
.pg-btn:hover:not(.pg-disabled):not(.pg-active) { background: #F8FAFC; border-color: #94A3B8; }
.pg-active   { background: #1E3A8A; color: #fff; border-color: #1E3A8A; }
.pg-disabled { opacity: .4; cursor: not-allowed; pointer-events: none; }
.pg-ellipsis { font-size: 12px; color: #94A3B8; padding: 0 3px; line-height: 30px; }

/* ─── Modals ───────────────────────────────────────────────────────────── */
.modal-icon-row  { display: flex; align-items: flex-start; gap: 12px; margin-bottom: 14px; }
.modal-icon      { width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.modal-title     { font-size: 15px; font-weight: 800; color: #0F172A; margin: 0 0 2px; }
.modal-subtitle  { font-size: 12px; color: #64748B; margin: 0; }
.modal-info      { border-radius: 8px; padding: 10px 12px; margin-bottom: 14px; font-size: 13px; }
.modal-info--red { background: #FEF2F2; border: 1px solid #FECACA; color: #7F1D1D; }
.modal-notice    { background: #EFF6FF; border: 1px solid #BFDBFE; border-radius: 8px; padding: 9px 12px; font-size: 12px; color: #1E40AF; }
.modal-footer    { display: flex; gap: 8px; margin-top: 14px; }
.modal-footer .btn { flex: 1; }

/* ─── Responsive ───────────────────────────────────────────────────────── */
@media (max-width: 768px) {
    .bk-header       { flex-direction: column; align-items: stretch; }
    .bk-new-btn      { justify-content: center; }
    .bk-filter-inner { flex-direction: column; align-items: stretch; }
    .bk-field--search,
    .bk-select,
    .bk-daterange,
    .bk-export-btn,
    .bk-select--rows { flex: 1 1 100%; width: 100%; }
    .bk-daterange    { padding: 0 10px; }
    .bk-date         { width: 100%; }
}
</style><?php /**PATH C:\xampp\htdocs\star_migrations_with_history_analytics\resources\views/livewire/picklist/picklist-list.blade.php ENDPATH**/ ?>