
<div class="booking-page">
    
    <div class="booking-page-header">
        <div>
            <h1 class="page-title">All Bookings</h1>
            <p>STAR DR records and sales orders</p>
        </div>
        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create-bookings')): ?>
        <div class="booking-page-actions">
            <a href="<?php echo e(route('bookings.sales-document')); ?>" wire:navigate class="btn btn-primary">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                New Booking
            </a>
        </div>
        <?php endif; ?>
    </div>

    
    <div class="booking-filter-card">
        <div class="booking-filter-row">
            <input wire:model.debounce.500ms="search"
                   type="text"
                   placeholder="Search DR, SO, Sold-To..."
                   class="form-control booking-search">

            <select wire:model="filterStatus" class="form-control booking-select">
                <option value="">All Statuses</option>
                <option value="pending">Pending</option>
                <option value="booked">Booked</option>
                <option value="picklisted">Picklisted</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
            </select>

            <select wire:model="filterPillar" class="form-control booking-select">
                <option value="">All Pillars</option>
                <?php $__currentLoopData = $pillars; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pillar): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($pillar->pillar_key); ?>"><?php echo e($pillar->pillar_name); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>

            <select wire:model="perPage" class="form-control booking-rows">
                <option value="10">10 rows</option>
                <option value="25">25 rows</option>
                <option value="50">50 rows</option>
                <option value="100">100 rows</option>
            </select>
        </div>
    </div>

    
    <div class="booking-table-card">
        <div class="booking-table-wrap">
            <table class="booking-table">
                <thead>
                    <tr style="background:var(--gray-50); border-bottom:2px solid var(--gray-200);">
                        <th class="sortable" wire:click="sortBy('so_number')" style="padding:11px 14px; text-align:left; font-size:11px; font-weight:700; color:var(--gray-500); cursor:pointer; white-space:nowrap;">
                            SO # <?php if($sortField === 'so_number'): ?><span style="color:var(--primary);"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('do_number')" style="padding:11px 14px; text-align:left; font-size:11px; font-weight:700; color:var(--gray-500); cursor:pointer; white-space:nowrap;">
                            DO # <?php if($sortField === 'do_number'): ?><span style="color:var(--primary);"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('status')" style="padding:11px 14px; text-align:left; font-size:11px; font-weight:700; color:var(--gray-500); cursor:pointer; white-space:nowrap;">
                            STATUS <?php if($sortField === 'status'): ?><span style="color:var(--primary);"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('pillar')" style="padding:11px 14px; text-align:left; font-size:11px; font-weight:700; color:var(--gray-500); cursor:pointer;">
                            PILLAR <?php if($sortField === 'pillar'): ?><span style="color:var(--primary);"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('sold_to')" style="padding:11px 14px; text-align:left; font-size:11px; font-weight:700; color:var(--gray-500); cursor:pointer;">
                            SOLD TO <?php if($sortField === 'sold_to'): ?><span style="color:var(--primary);"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                        </th>
                        <th style="padding:11px 14px; text-align:center; font-size:11px; font-weight:700; color:var(--gray-500);">ITEMS</th>
                        <th class="sortable" wire:click="sortBy('created_at')" style="padding:11px 14px; text-align:left; font-size:11px; font-weight:700; color:var(--gray-500); cursor:pointer; white-space:nowrap;">
                            DATE <?php if($sortField === 'created_at'): ?><span style="color:var(--primary);"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                        </th>
                        <th style="padding:11px 14px; text-align:center; font-size:11px; font-weight:700; color:var(--gray-500); min-width:180px;">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $bookings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $booking): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php
                        $isPicklisted = in_array($booking->status, ['picklisted', 'in_queue', 'completed']);
                    ?>
                    <tr style="border-bottom:1px solid var(--gray-100);" class="booking-row" wire:key="brow-<?php echo e($booking->id); ?>">
                        <td style="padding:11px 14px; font-weight:700; color:var(--primary); font-family:monospace; font-size:12px; white-space:nowrap;"><?php echo e($booking->so_number); ?></td>
                        <td style="padding:11px 14px; font-family:monospace; font-size:12px; color:var(--gray-600); white-space:nowrap;"><?php echo e($booking->do_number ?? '—'); ?></td>
                        <td style="padding:11px 14px;">
                            <?php
                                $sc = [
                                    'pending'    => ['#FFFBEB','#92400E'],
                                    'booked'     => ['#EFF6FF','#1E40AF'],
                                    'in_queue'   => ['#F5F3FF','#6D28D9'],
                                    'picklisted' => ['#FFF7ED','#9A3412'],
                                    'completed'  => ['#F0FDF4','#166534'],
                                    'cancelled'  => ['#F1F5F9','#475569'],
                                ][$booking->status] ?? ['#F1F5F9','#475569'];
                            ?>
                            <span style="background:<?php echo e($sc[0]); ?>; color:<?php echo e($sc[1]); ?>; padding:3px 9px; border-radius:20px; font-size:11px; font-weight:700; white-space:nowrap;">
                                <?php echo e(['booked'=>'Booked','picklisted'=>'Picklisted','completed'=>'Completed','cancelled'=>'Cancelled','pending'=>'Pending','in_queue'=>'In Queue'][$booking->status] ?? ucfirst(str_replace('_',' ',$booking->status))); ?>

                            </span>
                        </td>
                        <td style="padding:11px 14px;">
                            <?php
                                $pillarLabel = $pillars->firstWhere('pillar_key', $booking->pillar)?->pillar_name ?? $booking->pillar ?? '—';
                            ?>
                            <span style="background:var(--gray-100); color:var(--gray-600); padding:3px 8px; border-radius:4px; font-size:11px; font-weight:600; white-space:nowrap;"><?php echo e($pillarLabel); ?></span>
                        </td>
                        <td style="padding:11px 14px;">
                            <div style="font-weight:600; font-size:13px; max-width:180px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="<?php echo e($booking->sold_to_name ?? $booking->sold_to); ?>"><?php echo e($booking->sold_to_name ?? $booking->sold_to); ?></div>
                            <?php if($booking->sold_to_name): ?><div style="font-size:11px; color:var(--gray-400);"><?php echo e($booking->sold_to); ?></div><?php endif; ?>
                        </td>
                        <td style="padding:11px 14px; text-align:center;">
                            <span style="background:var(--gray-100); color:var(--gray-600); padding:3px 8px; border-radius:4px; font-size:12px; font-weight:600;"><?php echo e($booking->items_count ?? 0); ?></span>
                        </td>
                        <td style="padding:11px 14px; font-size:12px; color:var(--gray-500); white-space:nowrap;"><?php echo e($booking->created_at ? date('M d, Y', strtotime($booking->created_at)) : '—'); ?></td>
                        <td style="padding:11px 14px;">
                            <div style="display:flex; gap:5px; justify-content:center; flex-wrap:wrap; align-items:center;">
                                <a href="<?php echo e(route('picklists.print.booking', $booking->id)); ?>" target="_blank" class="act-btn act-print">🖨 Print SO</a>
                                <a href="<?php echo e(route('bookings.show', $booking->id)); ?>" class="act-btn act-view">View</a>
                                
                                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create-picklists')): ?>
                                <?php if($isPicklisted): ?>
                                <button wire:click="confirmDeleteDO(<?php echo e($booking->id); ?>)" class="act-btn act-deletedo">Del DO</button>
                                <?php endif; ?>
                                <!--  -->
                                <?php endif; ?>
                                
                                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create-bookings')): ?>
                                <?php if($booking->status === 'booked'): ?>
                                <!-- <button wire:click="openEdit(<?php echo e($booking->id); ?>)" class="act-btn act-edit">Edit</button> -->
                                <button wire:click="confirmCancel(<?php echo e($booking->id); ?>)" class="act-btn act-cancel">Cancel</button>
                                <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="8" style="text-align:center; padding:48px; color:var(--gray-400);">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="40" height="40" style="margin:0 auto 10px; display:block; opacity:.3;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            No bookings found.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        
        <?php if($bookings->hasPages()): ?>
        <div class="booking-pagination">
            <div style="font-size:12px; color:var(--gray-500);">
                Showing <strong><?php echo e($bookings->firstItem()); ?></strong>–<strong><?php echo e($bookings->lastItem()); ?></strong> of <strong><?php echo e($bookings->total()); ?></strong>
            </div>
            <div style="display:flex; gap:4px; flex-wrap:wrap; align-items:center;">
                
                <?php if($bookings->onFirstPage()): ?>
                    <span class="pg-btn pg-disabled">‹ Prev</span>
                <?php else: ?>
                    <button wire:click="previousPage" wire:loading.attr="disabled" class="pg-btn">‹ Prev</button>
                <?php endif; ?>

                
                <?php
                    $cur   = $bookings->currentPage();
                    $last  = $bookings->lastPage();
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

                
                <?php if($bookings->hasMorePages()): ?>
                    <button wire:click="nextPage" wire:loading.attr="disabled" class="pg-btn">Next ›</button>
                <?php else: ?>
                    <span class="pg-btn pg-disabled">Next ›</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    
    <?php if($showCancelModal && $cancelBooking): ?>
    <div class="modal-backdrop" wire:click.self="closeCancelModal">
        <div class="modal-box" style="max-width:440px;">
            <div style="display:flex; align-items:center; gap:12px; margin-bottom:16px;">
                <div style="width:44px; height:44px; background:#FEE2E2; border-radius:50%; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                    <svg width="22" height="22" fill="none" stroke="#DC2626" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </div>
                <div>
                    <div class="modal-title" style="color:#DC2626;">Cancel Overall Booking</div>
                    <div class="modal-subtitle" style="margin:0;">This will permanently delete the booking and all associated records.</div>
                </div>
            </div>
            <div style="background:#FEF2F2; border:1px solid #FECACA; border-radius:8px; padding:12px; margin-bottom:16px; font-size:13px;">
                <div style="font-weight:700;"><?php echo e($cancelBooking->so_number); ?></div>
                <div style="color:var(--gray-600); margin-top:2px;"><?php echo e($cancelBooking->sold_to_name ?? $cancelBooking->sold_to); ?></div>
                <div style="color:var(--gray-500); font-size:12px;">Status: <?php echo e(['booked'=>'Booked','picklisted'=>'Picklisted','completed'=>'Completed','cancelled'=>'Cancelled','pending'=>'Pending','in_queue'=>'In Queue'][$cancelBooking->status] ?? ucfirst(str_replace('_',' ',$cancelBooking->status))); ?></div>
            </div>
            <div class="form-group">
                <label class="form-label">Remarks / Reason <span style="color:#DC2626;">*</span></label>
                <textarea wire:model.defer="cancelRemarks" class="form-control" rows="3" placeholder="Enter reason for cancellation..."></textarea>
                <?php $__errorArgs = ['cancelRemarks'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div style="display:flex; gap:10px; margin-top:4px;">
                <button wire:click="closeCancelModal" class="btn btn-outline" style="flex:1;">Go Back</button>
                <button wire:click="cancelBooking" wire:loading.attr="disabled" class="btn btn-danger" style="flex:1;">
                    <span wire:loading.remove wire:target="cancelBooking">Cancel Booking</span>
                    <span wire:loading wire:target="cancelBooking"><svg class="animate-spin" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 1 10 10"/></svg></span>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    
    <?php if($showDeleteDOModal && $deleteDOBooking): ?>
    <div class="modal-backdrop" wire:click.self="closeDeleteDOModal">
        <div class="modal-box" style="max-width:440px;">
            <div style="display:flex; align-items:center; gap:12px; margin-bottom:16px;">
                <div style="width:44px; height:44px; background:#FFF3CD; border-radius:50%; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                    <svg width="22" height="22" fill="none" stroke="#F59E0B" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </div>
                <div>
                    <div class="modal-title">Delete DO Only</div>
                    <div class="modal-subtitle" style="margin:0;">Removes picklist/DO. Booking resets to <strong>Booked</strong> so Sales Admin can edit.</div>
                </div>
            </div>
            <div style="background:#FFFBEB; border:1px solid #FDE68A; border-radius:8px; padding:12px; margin-bottom:16px; font-size:13px;">
                <div style="font-weight:700;"><?php echo e($deleteDOBooking->so_number); ?></div>
                <div style="color:var(--gray-600); margin-top:2px;">DO: <?php echo e($deleteDOBooking->do_number ?? '—'); ?></div>
                <div style="color:var(--gray-500); font-size:12px;">Sold To: <?php echo e($deleteDOBooking->sold_to_name ?? $deleteDOBooking->sold_to); ?></div>
            </div>
            <div style="background:#EFF6FF; border:1px solid #BFDBFE; border-radius:8px; padding:10px 12px; margin-bottom:16px; font-size:12px; color:#1E40AF;">
                ℹ️ After deleting the DO, Sales Admin will be able to edit material, quantity, and all item fields. A new DO number will be generated when re-pickisted.
            </div>
            <div class="form-group">
                <label class="form-label">Remarks / Reason <span style="color:#DC2626;">*</span></label>
                <textarea wire:model.defer="deleteDORemarks" class="form-control" rows="3" placeholder="Enter reason for deleting DO..."></textarea>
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

    
    <?php if($showEditModal && $editBookingId): ?>
    <div class="modal-backdrop" wire:click.self="closeEditModal">
        <div class="modal-box" style="max-width:700px; max-height:90vh; overflow-y:auto;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                <div>
                    <div class="modal-title">Edit Booking</div>
                    <div class="modal-subtitle">Modify items, quantities, and customer details. A new DO # will be generated on save.</div>
                </div>
                <button wire:click="closeEditModal" style="background:none; border:none; cursor:pointer; color:var(--gray-400); padding:4px;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            
            <div class="grid-2" style="gap:12px; margin-bottom:16px;">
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

            
            <div style="font-weight:700; font-size:13px; margin-bottom:8px; color:var(--gray-700);">Items (<?php echo e(count($editItems)); ?>)</div>
            <div style="overflow-x:auto; border:1px solid var(--gray-200); border-radius:8px; margin-bottom:16px;">
                <table style="width:100%; border-collapse:collapse; font-size:12px; min-width:600px;">
                    <thead>
                        <tr style="background:var(--gray-50);">
                            <th style="padding:9px 10px; text-align:left; font-weight:700; color:var(--gray-500); font-size:11px;">#</th>
                            <th style="padding:9px 10px; text-align:left; font-weight:700; color:var(--gray-500); font-size:11px;">MATERIAL CODE</th>
                            <th style="padding:9px 10px; text-align:left; font-weight:700; color:var(--gray-500); font-size:11px;">DESCRIPTION</th>
                            <th style="padding:9px 10px; text-align:right; font-weight:700; color:var(--gray-500); font-size:11px;">QTY</th>
                            <th style="padding:9px 10px; text-align:left; font-weight:700; color:var(--gray-500); font-size:11px;">UOM</th>
                            <th style="padding:9px 10px; text-align:right; font-weight:700; color:var(--gray-500); font-size:11px;">UNIT PRICE</th>
                            <th style="padding:9px 10px; text-align:right; font-weight:700; color:var(--gray-500); font-size:11px;">TOTAL</th>
                            <th style="padding:9px 10px; text-align:center; font-weight:700; color:var(--gray-500); font-size:11px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__currentLoopData = $editItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $idx => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr style="border-top:1px solid var(--gray-100);">
                            <td style="padding:8px 10px; color:var(--gray-500);"><?php echo e($idx + 1); ?></td>
                            <td style="padding:6px 8px;">
                                <input wire:change="updateEditItem(<?php echo e($idx); ?>, 'material_code', $event.target.value)" value="<?php echo e($item['material_code']); ?>" type="text" class="form-control" style="font-size:12px; padding:5px 8px; font-family:monospace; width:120px;">
                            </td>
                            <td style="padding:6px 8px;">
                                <input wire:change="updateEditItem(<?php echo e($idx); ?>, 'material_description', $event.target.value)" value="<?php echo e($item['material_description']); ?>" type="text" class="form-control" style="font-size:12px; padding:5px 8px; min-width:160px;">
                            </td>
                            <td style="padding:6px 8px;">
                                <input wire:change="updateEditItem(<?php echo e($idx); ?>, 'quantity', $event.target.value)" value="<?php echo e($item['quantity']); ?>" type="number" min="0" class="form-control" style="font-size:12px; padding:5px 8px; width:70px; text-align:right;">
                            </td>
                            <td style="padding:6px 8px;">
                                <input wire:change="updateEditItem(<?php echo e($idx); ?>, 'unit_of_measure', $event.target.value)" value="<?php echo e($item['unit_of_measure']); ?>" type="text" class="form-control" style="font-size:12px; padding:5px 8px; width:60px;">
                            </td>
                            <td style="padding:6px 8px;">
                                <input wire:change="updateEditItem(<?php echo e($idx); ?>, 'unit_price', $event.target.value)" value="<?php echo e($item['unit_price']); ?>" type="number" min="0" step="0.01" class="form-control" style="font-size:12px; padding:5px 8px; width:90px; text-align:right;">
                            </td>
                            <td style="padding:8px 10px; text-align:right; font-weight:700; white-space:nowrap;">₱<?php echo e(number_format($item['total_amount'], 2)); ?></td>
                            <td style="padding:6px 8px; text-align:center;">
                                <button wire:click="removeEditItem(<?php echo e($idx); ?>)" style="background:#FEE2E2; border:none; color:#DC2626; border-radius:6px; padding:4px 8px; cursor:pointer; font-size:11px; font-weight:700;">✕</button>
                            </td>
                        </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                    <tfoot>
                        <tr style="background:var(--gray-50); border-top:2px solid var(--gray-200);">
                            <td colspan="6" style="padding:10px; text-align:right; font-weight:700; font-size:13px;">Grand Total:</td>
                            <td style="padding:10px; text-align:right; font-weight:800; color:var(--primary); font-size:13px;">₱<?php echo e(number_format(collect($editItems)->sum('total_amount'), 2)); ?></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div style="background:#EFF6FF; border:1px solid #BFDBFE; border-radius:8px; padding:10px 12px; font-size:12px; color:#1E40AF; margin-bottom:16px;">
                💡 A <strong>new DO number</strong> will be auto-generated when you save.
            </div>

            <div style="display:flex; gap:10px;">
                <button wire:click="closeEditModal" class="btn btn-outline" style="flex:1;">Cancel</button>
                <button wire:click="saveEdit" wire:loading.attr="disabled" class="btn btn-primary" style="flex:2;">
                    <span wire:loading.remove wire:target="saveEdit">Save & Generate New DO</span>
                    <span wire:loading wire:target="saveEdit"><svg class="animate-spin" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 1 10 10"/></svg> Saving...</span>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

</div>

<style>
.booking-page {
    padding: 4px 0;
}

.booking-page-header {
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

.booking-page-header h1 {
    margin: 0;
    font-size: 22px;
    font-weight: 800;
    color: #0F172A;
}

.booking-page-header p {
    margin: 4px 0 0;
    color: #64748B;
    font-size: 14px;
}

.booking-page-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.booking-page-actions .btn {
    height: 36px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.booking-filter-card {
    background: #fff;
    border: 1px solid #E2E8F0;
    border-radius: 18px;
    padding: 24px;
    margin-bottom: 18px;
    box-shadow: 0 12px 30px rgba(15,23,42,.04);
}

.booking-filter-row {
    display: flex;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
}

.booking-search { width: 330px; }
.booking-select { width: 240px; }
.booking-rows { width: 155px; }

.booking-filter-row .form-control {
    height: 42px;
    border-radius: 11px;
    border: 1px solid #D7E2F1;
    font-size: 14px;
    color: #0F172A;
    box-shadow: none;
}

.booking-filter-row .form-control:focus {
    border-color: #2563EB;
    box-shadow: 0 0 0 3px rgba(37,99,235,.12);
    outline: none;
}

.booking-table-card {
    background: #fff;
    border: 1px solid #E2E8F0;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 16px 35px rgba(15,23,42,.06);
}

.booking-table-wrap {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

.booking-table {
    width: 100%;
    min-width: 900px;
    border-collapse: collapse;
    font-size: 13px;
}

.booking-table thead tr {
    background: #F8FAFC !important;
    border-bottom: 1px solid #DDE6F3 !important;
}

.booking-table th {
    padding: 13px 16px !important;
    font-size: 11px !important;
    font-weight: 800 !important;
    color: #52677F !important;
    text-align: left;
    white-space: nowrap;
}

.booking-table td {
    padding: 13px 16px !important;
    border-bottom: 1px solid #EEF2F7;
    vertical-align: middle;
}

.booking-row:hover { background: #F8FAFC; }

.sortable {
    user-select: none;
}

.sortable:hover {
    background: #EFF6FF !important;
    color: #1D4ED8 !important;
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

.act-print { background: #FEF3C7; color: #92400E; border-color: #FDE68A; }
.act-view { background: #fff; color: #1E3A8A; border-color: #D7E2F1; }
.act-cancel { background: #DC143C; color: #fff; }
.act-deletedo { background: #FFF7ED; color: #9A3412; border-color: #FED7AA; }
.act-edit { background: #EFF6FF; color: #1E40AF; border-color:#BFDBFE; }

.booking-pagination {
    padding: 14px 18px;
    border-top: 1px solid #EEF2F7;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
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

.pg-active { background: #1E3A8A; color: #fff; border-color: #1E3A8A; }
.pg-disabled { opacity: .45; cursor: not-allowed; pointer-events: none; }
.pg-ellipsis { font-size: 13px; color: #94A3B8; padding: 0 4px; line-height: 32px; }

@media (max-width: 768px) {
    .booking-page-header {
        flex-direction: column;
        align-items: stretch;
    }

    .booking-page-actions .btn {
        width: 100%;
        justify-content: center;
    }

    .booking-filter-row {
        flex-direction: column;
        align-items: stretch;
    }

    .booking-search,
    .booking-select,
    .booking-rows {
        width: 100%;
    }
}
</style>
<?php /**PATH C:\xampp\htdocs\star_migrations_with_history\resources\views/livewire/booking/booking-list.blade.php ENDPATH**/ ?>