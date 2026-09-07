
<div class="booking-page">

    
    <div class="bk-header">
        <div>
            <h1 class="bk-title">All Bookings</h1>
            <p class="bk-sub">STAR DR records and sales orders</p>
        </div>
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create-bookings')): ?>
        <a href="<?php echo e(route('bookings.sales-document')); ?>" wire:navigate class="btn btn-primary bk-new-btn">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="13" height="13"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
            New Booking
        </a>
        <?php endif; ?>
    </div>

    
    <div class="bk-filters">
        <div class="bk-filter-inner">
            
            <div class="bk-field bk-field--search">
                <svg class="bk-field-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z"/></svg>
                <input wire:model.debounce.500ms="search" type="text" placeholder="Search SO, DR, Sold-To…" class="bk-input">
            </div>

            
            <select wire:model="filterStatus" class="bk-select">
                <option value="">All Statuses</option>
                <option value="pending">Pending</option>
                <option value="booked">Booked</option>
                <option value="picklisted">Picklisted</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
            </select>

            
            <select wire:model="filterPillar" class="bk-select">
                <option value="">All Pillars</option>
                <?php $__currentLoopData = $pillars; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pillar): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($pillar->pillar_key); ?>"><?php echo e($pillar->pillar_name); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>

            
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
                        <th class="sortable" wire:click="sortBy('so_number')">
                            SO # <?php if($sortField==='so_number'): ?><span class="sort-arrow"><?php echo $sortDirection==='asc'?'↑':'↓'; ?></span><?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('do_number')">
                            DO # <?php if($sortField==='do_number'): ?><span class="sort-arrow"><?php echo $sortDirection==='asc'?'↑':'↓'; ?></span><?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('status')">
                            Status <?php if($sortField==='status'): ?><span class="sort-arrow"><?php echo $sortDirection==='asc'?'↑':'↓'; ?></span><?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('pillar')">
                            Pillar <?php if($sortField==='pillar'): ?><span class="sort-arrow"><?php echo $sortDirection==='asc'?'↑':'↓'; ?></span><?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('sold_to')">
                            Sold To <?php if($sortField==='sold_to'): ?><span class="sort-arrow"><?php echo $sortDirection==='asc'?'↑':'↓'; ?></span><?php endif; ?>
                        </th>
                        <th style="text-align:center;">Items</th>
                        <th class="sortable" wire:click="sortBy('created_at')">
                            Date <?php if($sortField==='created_at'): ?><span class="sort-arrow"><?php echo $sortDirection==='asc'?'↑':'↓'; ?></span><?php endif; ?>
                        </th>
                        <th style="text-align:center; min-width:170px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $bookings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $booking): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php
                        $isPicklisted = in_array($booking->status, ['picklisted', 'in_queue', 'completed']);
                        $sc = [
                            'pending'    => ['#FFFBEB','#92400E'],
                            'booked'     => ['#EFF6FF','#1E40AF'],
                            'in_queue'   => ['#F5F3FF','#6D28D9'],
                            'picklisted' => ['#FFF7ED','#9A3412'],
                            'completed'  => ['#F0FDF4','#166534'],
                            'cancelled'  => ['#FEF2F2','#B91C1C'],
                        ][$booking->status] ?? ['#F1F5F9','#475569'];
                        $statusLabel = ['booked'=>'Booked','picklisted'=>'Picklisted','completed'=>'Completed','cancelled'=>'Cancelled','pending'=>'Pending','in_queue'=>'In Queue'][$booking->status] ?? ucfirst(str_replace('_',' ',$booking->status));
                        $pillarLabel = $pillars->firstWhere('pillar_key', $booking->pillar)?->pillar_name ?? $booking->pillar ?? '—';
                    ?>
                    <tr class="bk-row" wire:key="brow-<?php echo e($booking->id); ?>">
                        <td><span class="bk-mono bk-primary"><?php echo e($booking->so_number); ?></span></td>
                        <td><span class="bk-mono bk-muted"><?php echo e($booking->do_number ?? '—'); ?></span></td>
                        <td>
                            <span class="bk-badge" style="background:<?php echo e($sc[0]); ?>;color:<?php echo e($sc[1]); ?>;"><?php echo e($statusLabel); ?></span>
                        </td>
                        <td><span class="bk-pill"><?php echo e($pillarLabel); ?></span></td>
                        <td>
                            <div class="bk-sold-name" title="<?php echo e($booking->sold_to_name ?? $booking->sold_to); ?>"><?php echo e($booking->sold_to_name ?? $booking->sold_to); ?></div>
                            <?php if($booking->sold_to_name): ?><div class="bk-sold-code"><?php echo e($booking->sold_to); ?></div><?php endif; ?>
                        </td>
                        <td style="text-align:center;"><span class="bk-pill"><?php echo e($booking->items_count ?? 0); ?></span></td>
                        <td class="bk-date-cell"><?php echo e($booking->created_at ? date('M d, Y', strtotime($booking->created_at)) : '—'); ?></td>
                        <td>
                            <div class="bk-actions">
                                <a href="<?php echo e(route('picklists.print.booking', $booking->id)); ?>" target="_blank" class="act-btn act-print">🖨 Print SO</a>
                                <a href="<?php echo e(route('bookings.show', $booking->id)); ?>" class="act-btn act-view">View</a>
                                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create-picklists')): ?>
                                    <?php if($isPicklisted): ?>
                                    <button wire:click="confirmDeleteDO(<?php echo e($booking->id); ?>)" class="act-btn act-deletedo">Del DO</button>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create-bookings')): ?>
                                    <?php if($booking->status === 'booked'): ?>
                                    <button wire:click="confirmCancel(<?php echo e($booking->id); ?>)" class="act-btn act-cancel">Cancel</button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="8" class="bk-empty">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="32" height="32"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            No bookings found.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        
        <?php if($bookings->hasPages()): ?>
        <div class="bk-pagination">
            <span class="bk-page-info"><?php echo e($bookings->firstItem()); ?>–<?php echo e($bookings->lastItem()); ?> of <?php echo e($bookings->total()); ?></span>
            <div class="bk-page-btns">
                <?php if($bookings->onFirstPage()): ?>
                    <span class="pg-btn pg-disabled">‹</span>
                <?php else: ?>
                    <button wire:click="previousPage" class="pg-btn">‹</button>
                <?php endif; ?>

                <?php
                    $cur=$bookings->currentPage(); $last=$bookings->lastPage();
                    $start=max(1,$cur-2); $end=min($last,$cur+2);
                ?>
                <?php if($start>1): ?>
                    <button wire:click="gotoPage(1)" class="pg-btn">1</button>
                    <?php if($start>2): ?><span class="pg-ellipsis">…</span><?php endif; ?>
                <?php endif; ?>
                <?php for($p=$start;$p<=$end;$p++): ?>
                    <?php if($p==$cur): ?>
                        <span class="pg-btn pg-active"><?php echo e($p); ?></span>
                    <?php else: ?>
                        <button wire:click="gotoPage(<?php echo e($p); ?>)" class="pg-btn"><?php echo e($p); ?></button>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if($end<$last): ?>
                    <?php if($end<$last-1): ?><span class="pg-ellipsis">…</span><?php endif; ?>
                    <button wire:click="gotoPage(<?php echo e($last); ?>)" class="pg-btn"><?php echo e($last); ?></button>
                <?php endif; ?>

                <?php if($bookings->hasMorePages()): ?>
                    <button wire:click="nextPage" class="pg-btn">›</button>
                <?php else: ?>
                    <span class="pg-btn pg-disabled">›</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    
    <?php if($showCancelModal && $cancelBooking): ?>
    <div class="modal-backdrop" wire:click.self="closeCancelModal">
        <div class="modal-box" style="max-width:420px;">
            <div class="modal-icon-row">
                <div class="modal-icon" style="background:#FEE2E2;">
                    <svg width="20" height="20" fill="none" stroke="#DC2626" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </div>
                <div>
                    <div class="modal-title" style="color:#DC2626;">Cancel Booking</div>
                    <div class="modal-subtitle">This will permanently delete the booking and all associated records.</div>
                </div>
            </div>
            <div class="modal-info modal-info--red">
                <div style="font-weight:700;"><?php echo e($cancelBooking->so_number); ?></div>
                <div><?php echo e($cancelBooking->sold_to_name ?? $cancelBooking->sold_to); ?></div>
            </div>
            <div class="form-group">
                <label class="form-label">Reason <span style="color:#DC2626;">*</span></label>
                <textarea wire:model.defer="cancelRemarks" class="form-control" rows="3" placeholder="Enter reason for cancellation…"></textarea>
                <?php $__errorArgs = ['cancelRemarks'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div class="modal-footer">
                <button wire:click="closeCancelModal" class="btn btn-outline">Go Back</button>
                <button wire:click="cancelBooking" wire:loading.attr="disabled" class="btn btn-danger">
                    <span wire:loading.remove wire:target="cancelBooking">Cancel Booking</span>
                    <span wire:loading wire:target="cancelBooking">
                        <svg class="animate-spin" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 1 10 10"/></svg>
                    </span>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    
    <?php if($showDeleteDOModal && $deleteDOBooking): ?>
    <div class="modal-backdrop" wire:click.self="closeDeleteDOModal">
        <div class="modal-box" style="max-width:420px;">
            <div class="modal-icon-row">
                <div class="modal-icon" style="background:#FEF3C7;">
                    <svg width="20" height="20" fill="none" stroke="#D97706" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </div>
                <div>
                    <div class="modal-title">Delete DO Only</div>
                    <div class="modal-subtitle">Booking resets to <strong>Booked</strong> so Sales Admin can edit.</div>
                </div>
            </div>
            <div class="modal-info modal-info--yellow">
                <div style="font-weight:700;"><?php echo e($deleteDOBooking->so_number); ?></div>
                <div>DO: <?php echo e($deleteDOBooking->do_number ?? '—'); ?></div>
                <div>Sold To: <?php echo e($deleteDOBooking->sold_to_name ?? $deleteDOBooking->sold_to); ?></div>
            </div>
            <div class="modal-notice">
                ℹ️ A new DO number will be generated when re-picklisted.
            </div>
            <div class="form-group">
                <label class="form-label">Reason <span style="color:#DC2626;">*</span></label>
                <textarea wire:model.defer="deleteDORemarks" class="form-control" rows="3" placeholder="Enter reason for deleting DO…"></textarea>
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
                <button wire:click="deleteDO" wire:loading.attr="disabled" class="btn" style="background:#F59E0B;color:#111;font-weight:700;border:none;">
                    <span wire:loading.remove wire:target="deleteDO">Delete DO</span>
                    <span wire:loading wire:target="deleteDO">
                        <svg class="animate-spin" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 1 10 10"/></svg>
                    </span>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    
    <?php if($showEditModal && $editBookingId): ?>
    <div class="modal-backdrop" wire:click.self="closeEditModal">
        <div class="modal-box" style="max-width:700px; max-height:90vh; overflow-y:auto;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
                <div>
                    <div class="modal-title">Edit Booking</div>
                    <div class="modal-subtitle">Modify items, quantities, and customer details. A new DO # will be generated on save.</div>
                </div>
                <button wire:click="closeEditModal" class="modal-close-btn">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="grid-2" style="gap:12px;margin-bottom:16px;">
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Sold To Code</label>
                    <input wire:model.defer="editSoldTo" type="text" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Sold To Name</label>
                    <input wire:model.defer="editSoldToName" type="text" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Ship To</label>
                    <input wire:model.defer="editShipTo" type="text" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Notes</label>
                    <input wire:model.defer="editNotes" type="text" class="form-control">
                </div>
            </div>
            <div style="font-weight:700;font-size:13px;margin-bottom:8px;color:var(--gray-700);">Items (<?php echo e(count($editItems)); ?>)</div>
            <div style="overflow-x:auto;border:1px solid var(--gray-200);border-radius:8px;margin-bottom:16px;">
                <table style="width:100%;border-collapse:collapse;font-size:12px;min-width:600px;">
                    <thead>
                        <tr style="background:var(--gray-50);">
                            <th style="padding:9px 10px;text-align:left;font-weight:700;color:var(--gray-500);font-size:11px;">#</th>
                            <th style="padding:9px 10px;text-align:left;font-weight:700;color:var(--gray-500);font-size:11px;">MATERIAL CODE</th>
                            <th style="padding:9px 10px;text-align:left;font-weight:700;color:var(--gray-500);font-size:11px;">DESCRIPTION</th>
                            <th style="padding:9px 10px;text-align:right;font-weight:700;color:var(--gray-500);font-size:11px;">QTY</th>
                            <th style="padding:9px 10px;text-align:left;font-weight:700;color:var(--gray-500);font-size:11px;">UOM</th>
                            <th style="padding:9px 10px;text-align:right;font-weight:700;color:var(--gray-500);font-size:11px;">UNIT PRICE</th>
                            <th style="padding:9px 10px;text-align:right;font-weight:700;color:var(--gray-500);font-size:11px;">TOTAL</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__currentLoopData = $editItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $idx => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr style="border-top:1px solid var(--gray-100);">
                            <td style="padding:8px 10px;color:var(--gray-500);"><?php echo e($idx+1); ?></td>
                            <td style="padding:6px 8px;"><input wire:model="editItems.<?php echo e($idx); ?>.material_code" wire:change="updateEditItem(<?php echo e($idx); ?>, 'material_code', $event.target.value)" type="text" class="form-control" style="font-size:12px;padding:5px 8px;font-family:monospace;width:120px;"></td>
                            <td style="padding:6px 8px;"><input wire:model="editItems.<?php echo e($idx); ?>.material_description" type="text" class="form-control" style="font-size:12px;padding:5px 8px;min-width:160px;"></td>
                            <td style="padding:6px 8px;"><input wire:model="editItems.<?php echo e($idx); ?>.quantity" wire:change="updateEditItem(<?php echo e($idx); ?>, 'quantity', $event.target.value)" type="number" min="0" class="form-control" style="font-size:12px;padding:5px 8px;width:70px;text-align:right;"></td>
                            <td style="padding:6px 8px;"><input wire:model="editItems.<?php echo e($idx); ?>.unit_of_measure" type="text" class="form-control" style="font-size:12px;padding:5px 8px;width:60px;"></td>
                            <td style="padding:6px 8px;"><input wire:model="editItems.<?php echo e($idx); ?>.unit_price" wire:change="updateEditItem(<?php echo e($idx); ?>, 'unit_price', $event.target.value)" type="number" min="0" step="0.01" class="form-control" style="font-size:12px;padding:5px 8px;width:90px;text-align:right;"></td>
                            <td style="padding:8px 10px;text-align:right;font-weight:700;white-space:nowrap;">₱<?php echo e(number_format($item['total_amount'],2)); ?></td>
                            <td style="padding:6px 8px;text-align:center;"><button wire:click="removeEditItem(<?php echo e($idx); ?>)" style="background:#FEE2E2;border:none;color:#DC2626;border-radius:6px;padding:4px 8px;cursor:pointer;font-size:11px;font-weight:700;">✕</button></td>
                        </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                    <tfoot>
                        <tr style="background:var(--gray-50);border-top:2px solid var(--gray-200);">
                            <td colspan="6" style="padding:10px;text-align:right;font-weight:700;font-size:13px;">Grand Total:</td>
                            <td style="padding:10px;text-align:right;font-weight:800;color:var(--primary);font-size:13px;">₱<?php echo e(number_format(collect($editItems)->sum('total_amount'),2)); ?></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="modal-notice" style="margin-bottom:16px;">
                💡 A <strong>new DO number</strong> will be auto-generated when you save.
            </div>
            <div class="modal-footer">
                <button wire:click="closeEditModal" class="btn btn-outline">Cancel</button>
                <button wire:click="saveEdit" wire:loading.attr="disabled" class="btn btn-primary" style="flex:2;">
                    <span wire:loading.remove wire:target="saveEdit">Save & Generate New DO</span>
                    <span wire:loading wire:target="saveEdit">
                        <svg class="animate-spin" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 1 10 10"/></svg> Saving…
                    </span>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

</div>

<style>
/* ─── Base ─────────────────────────────────────────────────────────────── */
.booking-page { padding: 4px 0; }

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

/* Search field with icon */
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

/* Selects */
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

/* Date range */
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
.bk-date-sep {
    font-size: 11px;
    color: #94A3B8;
    flex-shrink: 0;
}

/* Export button */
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
.bk-export-btn:hover   { background: #15803D; }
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

/* Cell helpers */
.bk-mono     { font-family: monospace; font-size: 12px; }
.bk-primary  { color: #1E3A8A; font-weight: 700; }
.bk-muted    { color: #64748B; }
.bk-badge {
    display: inline-block;
    padding: 2px 9px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}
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
    max-width: 180px;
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

/* Actions */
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
.act-print    { background: #FEF9C3; color: #854D0E; border-color: #FDE047; }
.act-view     { background: #F8FAFC; color: #1E3A8A; border-color: #CBD5E1; }
.act-cancel   { background: #DC2626; color: #fff; }
.act-deletedo { background: #FFF7ED; color: #9A3412; border-color: #FED7AA; }
.act-edit     { background: #EFF6FF; color: #1E40AF; border-color: #BFDBFE; }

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
.modal-info--red    { background: #FEF2F2; border: 1px solid #FECACA; color: #7F1D1D; }
.modal-info--yellow { background: #FFFBEB; border: 1px solid #FDE68A; color: #78350F; }
.modal-notice    { background: #EFF6FF; border: 1px solid #BFDBFE; border-radius: 8px; padding: 9px 12px; font-size: 12px; color: #1E40AF; }
.modal-footer    { display: flex; gap: 8px; margin-top: 14px; }
.modal-footer .btn { flex: 1; }
.modal-close-btn { background: none; border: none; cursor: pointer; color: #94A3B8; padding: 4px; border-radius: 6px; }
.modal-close-btn:hover { color: #475569; background: #F1F5F9; }

/* ─── Responsive ───────────────────────────────────────────────────────── */
@media (max-width: 768px) {
    .bk-header         { flex-direction: column; align-items: stretch; }
    .bk-new-btn        { justify-content: center; }
    .bk-filter-inner   { flex-direction: column; align-items: stretch; }
    .bk-field--search,
    .bk-select,
    .bk-daterange,
    .bk-export-btn,
    .bk-select--rows   { flex: 1 1 100%; width: 100%; }
    .bk-daterange      { padding: 0 10px; }
    .bk-date           { width: 100%; }
}
</style><?php /**PATH C:\Users\joshua.rolloque\Downloads\STAR_SYSTEM_updated_delivery\resources\views/livewire/booking/booking-list.blade.php ENDPATH**/ ?>