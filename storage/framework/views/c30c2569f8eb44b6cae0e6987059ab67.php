<div>
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
        <div>
            <h1 style="font-size:20px;font-weight:800;color:var(--gray-800);">Confirm Booking</h1>
            <p style="color:var(--gray-400);font-size:13px;margin-top:2px;">Select pending sales documents and confirm to push to Warehouse queue</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="<?php echo e(route('bookings.index')); ?>" class="btn btn-outline" style="font-size:13px;">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                All Bookings
            </a>
            <a href="<?php echo e(route('bookings.sales-document')); ?>" class="btn btn-primary" style="font-size:13px;">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Create Sales Document
            </a>
        </div>
    </div>

    <?php if($booked): ?>
    <div class="alert alert-success" style="margin-bottom:20px;">
        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        <?php echo e($bookedCount); ?> booking(s) confirmed successfully.
    </div>
    <?php endif; ?>

    
    <div class="card mb-4" style="padding:14px 16px;">
        <div style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;">
            <div style="flex:1;min-width:200px;">
                <label class="form-label" style="font-size:11px;margin-bottom:4px;">Search</label>
                <div style="position:relative;">
                    <svg style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--gray-400);" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/></svg>
                    <input wire:model.debounce.800ms="searchDr" type="text" placeholder="Search DR / SO / customer…" class="form-control" style="padding-left:32px;">
                </div>
            </div>
            <div style="min-width:160px;">
                <label class="form-label" style="font-size:11px;margin-bottom:4px;">Pillar</label>
                <select wire:model="filterPillar" class="form-control">
                    <option value="">All Pillars</option>
                    <option value="gentrade_20">Gentrade (20)</option>
                    <option value="new_market_70">New Market (70)</option>
                </select>
            </div>
            <div style="min-width:100px;">
                <label class="form-label" style="font-size:11px;margin-bottom:4px;">Rows</label>
                <select wire:model="perPage" class="form-control">
                    <option value="10">10 rows</option>
                    <option value="15">15 rows</option>
                    <option value="25">25 rows</option>
                    <option value="50">50 rows</option>
                    <option value="100">100 rows</option>
                </select>
            </div>
            <div>
                <button wire:click="clearFilters" wire:loading.attr="disabled" wire:target="clearFilters" class="btn btn-outline" style="font-size:12px;padding:7px 14px;">
                    <span wire:loading.remove wire:target="clearFilters">Clear</span>
                    <span wire:loading wire:target="clearFilters">
                        <svg class="animate-spin" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block; vertical-align:middle;">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="M12 2a10 10 0 0 1 10 10"/>
                        </svg>
                        Clearing...
                    </span>
                </button>
            </div>
        </div>
    </div>

    
    <div class="card" style="padding:0;overflow:hidden;">
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:13px; min-width:1000px;">
                <thead>
                    <tr style="background:var(--gray-50);border-bottom:2px solid var(--gray-200);">
                        <th style="padding:10px 14px;width:36px;">
                            <input type="checkbox" wire:model="selectAll" style="accent-color:var(--primary);width:15px;height:15px;">
                        </th>
                        <th class="sortable" wire:click="sortBy('so_number')" style="padding:10px 14px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--gray-500);white-space:nowrap;cursor:pointer;">
                            STAR DR #
                            <?php if($sortField === 'so_number'): ?>
                                <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('do_number')" style="padding:10px 14px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--gray-500);white-space:nowrap;cursor:pointer;">
                            SO Number
                            <?php if($sortField === 'do_number'): ?>
                                <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th style="padding:10px 14px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--gray-500);">Order Type</th>
                        <th class="sortable" wire:click="sortBy('pillar')" style="padding:10px 14px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--gray-500);cursor:pointer;">
                            Pillar
                            <?php if($sortField === 'pillar'): ?>
                                <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('sold_to')" style="padding:10px 14px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--gray-500);cursor:pointer;">
                            Sold To
                            <?php if($sortField === 'sold_to'): ?>
                                <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('storage_location')" style="padding:10px 14px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--gray-500);cursor:pointer;">
                            Storage
                            <?php if($sortField === 'storage_location'): ?>
                                <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th style="padding:10px 14px;text-align:center;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--gray-500);">Items</th>
                        <th style="padding:10px 14px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--gray-500);">Discount</th>
                        <th class="sortable" wire:click="sortBy('created_at')" style="padding:10px 14px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--gray-500);cursor:pointer;">
                            Uploaded
                            <?php if($sortField === 'created_at'): ?>
                                <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('status')" style="padding:10px 14px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--gray-500);cursor:pointer;">
                            Status
                            <?php if($sortField === 'status'): ?>
                                <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $pendingBookings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $booking): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr style="border-bottom:1px solid var(--gray-100);transition:background .1s;<?php echo e(in_array($booking->id, $selectedIds) ? 'background:#EFF6FF;' : ''); ?>" onmouseover="this.style.background='var(--gray-50)'" onmouseout="this.style.background='<?php echo e(in_array($booking->id, $selectedIds) ? '#EFF6FF' : ''); ?>'">
                        <td style="padding:10px 14px;">
                            <input type="checkbox" wire:model="selectedIds" value="<?php echo e($booking->id); ?>" style="accent-color:var(--primary);width:15px;height:15px;">
                        </td>
                        <td style="padding:10px 14px;font-weight:700;color:var(--primary);font-family:monospace;font-size:12px;white-space:nowrap;"><?php echo e($booking->so_number); ?></td>
                        <td style="padding:10px 14px;font-family:monospace;font-size:12px;color:var(--gray-400);white-space:nowrap;"><?php echo e($booking->do_number ?? '—'); ?></td>
                        <td style="padding:10px 14px;">
                            <span style="background:#EFF6FF;color:#1E40AF;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:700;"><?php echo e($booking->order_type ?? $booking->transaction_code ?? 'XFRO'); ?></span>
                        </td>
                        <td style="padding:10px 14px;font-size:12px;white-space:nowrap;">
                            <span style="background:<?php echo e($booking->pillar === 'gentrade_20' ? '#EFF6FF' : '#F0FDF4'); ?>;color:<?php echo e($booking->pillar === 'gentrade_20' ? '#1E40AF' : '#166534'); ?>;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:600;">
                                <?php echo e($booking->pillar === 'gentrade_20' ? '20 Gentrade' : '70 New Mkt'); ?>

                            </span>
                        </td>
                        <td style="padding:10px 14px;">
                            <div style="font-weight:600;font-size:13px;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?php echo e($booking->sold_to_name ?? $booking->sold_to); ?></div>
                            <?php if($booking->sold_to_name): ?>
                            <div style="font-size:11px;color:var(--gray-400);"><?php echo e($booking->sold_to); ?></div>
                            <?php endif; ?>
                        </td>
                        <td style="padding:10px 14px;font-size:12px;color:var(--gray-400);"><?php echo e($booking->storage_location); ?></td>
                        <td style="padding:10px 14px;text-align:center;">
                            <span style="background:var(--gray-100);color:var(--gray-600);padding:2px 8px;border-radius:999px;font-size:12px;font-weight:600;"><?php echo e($booking->items->count()); ?></span>
                        </td>
                        <td style="padding:10px 14px;">
                            <?php $hasDiscount = $booking->items->contains(fn($i) => ($i->discount_zds1 + $i->discount_zds2 + $i->discount_zds3) > 0); ?>
                            <?php if($hasDiscount): ?>
                            <span style="background:#FFFBEB;color:#92400E;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:600;">Applied</span>
                            <?php else: ?>
                            <span style="color:var(--gray-300);">—</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding:10px 14px;font-size:12px;color:var(--gray-400);white-space:nowrap;"><?php echo e($booking->created_at->format('M d, Y')); ?></td>
                        <td style="padding:10px 14px;">
                            <span style="background:#FFFBEB;color:#92400E;padding:3px 8px;border-radius:4px;font-size:11px;font-weight:700;"><?php echo e(ucfirst($booking->status)); ?></span>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="11" style="text-align:center;padding:48px;color:var(--gray-400);">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="36" height="36" style="margin:0 auto 10px;display:block;opacity:.3;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            No pending sales documents.
                            <a href="<?php echo e(route('bookings.sales-document')); ?>" style="color:var(--primary);text-decoration:none;font-weight:600;">Create a Sales Document</a> or
                            <a href="<?php echo e(route('bookings.upload')); ?>" style="color:var(--primary);text-decoration:none;font-weight:600;">Upload SAP scraps</a> first.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            <tr>
        </div>
        
        
        <?php if($pendingBookings->hasPages()): ?>
        <div style="padding:12px 16px;border-top:1px solid var(--gray-100); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <div style="font-size:12px; color:var(--gray-500);">
                Showing <?php echo e($pendingBookings->firstItem()); ?> to <?php echo e($pendingBookings->lastItem()); ?> of <?php echo e($pendingBookings->total()); ?> results
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <?php if($pendingBookings->onFirstPage()): ?>
                    <button class="btn btn-outline btn-sm" disabled style="opacity:0.5; cursor:not-allowed;">Previous</button>
                <?php else: ?>
                    <button wire:click="previousPage" wire:loading.attr="disabled" class="btn btn-outline btn-sm">
                        <span wire:loading.remove wire:target="previousPage">Previous</span>
                        <span wire:loading wire:target="previousPage">
                            <svg class="animate-spin" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block; vertical-align:middle;">
                                <circle cx="12" cy="12" r="10"/>
                                <path d="M12 2a10 10 0 0 1 10 10"/>
                            </svg>
                            Loading...
                        </span>
                    </button>
                <?php endif; ?>
                
                <?php $__currentLoopData = $pendingBookings->getUrlRange(max(1, $pendingBookings->currentPage() - 2), min($pendingBookings->lastPage(), $pendingBookings->currentPage() + 2)); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $page => $url): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php if($page == $pendingBookings->currentPage()): ?>
                        <button class="btn btn-primary btn-sm" style="min-width:36px;" disabled><?php echo e($page); ?></button>
                    <?php else: ?>
                        <button wire:click="gotoPage(<?php echo e($page); ?>)" wire:loading.attr="disabled" class="btn btn-outline btn-sm" style="min-width:36px;"><?php echo e($page); ?></button>
                    <?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                
                <?php if($pendingBookings->hasMorePages()): ?>
                    <button wire:click="nextPage" wire:loading.attr="disabled" class="btn btn-outline btn-sm">
                        <span wire:loading.remove wire:target="nextPage">Next</span>
                        <span wire:loading wire:target="nextPage">
                            <svg class="animate-spin" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block; vertical-align:middle;">
                                <circle cx="12" cy="12" r="10"/>
                                <path d="M12 2a10 10 0 0 1 10 10"/>
                            </svg>
                            Loading...
                        </span>
                    </button>
                <?php else: ?>
                    <button class="btn btn-outline btn-sm" disabled style="opacity:0.5; cursor:not-allowed;">Next</button>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    
    <?php if(count($selectedIds) > 0): ?>
    <div style="position:fixed;bottom:24px;left:50%;transform:translateX(-50%);background:var(--primary);border-radius:12px;padding:12px 20px;display:flex;align-items:center;gap:14px;box-shadow:0 10px 40px rgba(27,58,107,.4);z-index:50;white-space:nowrap;flex-wrap:wrap;justify-content:center;">
        <span style="font-size:13px;font-weight:600;color:#fff;">
            <span style="color:#FCD34D;font-size:16px;font-weight:800;"><?php echo e(count($selectedIds)); ?></span> selected
        </span>
        <button wire:click="openConfirmModal" wire:loading.attr="disabled" wire:target="openConfirmModal" style="background:var(--accent);color:#fff;border:none;padding:8px 16px;border-radius:7px;font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;transition:background .15s;" onmouseover="this.style.background='var(--accent-h)'" onmouseout="this.style.background='var(--accent)'">
            <span wire:loading.remove wire:target="openConfirmModal">✓ Confirm Booking</span>
            <span wire:loading wire:target="openConfirmModal">
                <svg class="animate-spin" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block; vertical-align:middle;">
                    <circle cx="12" cy="12" r="10"/>
                    <path d="M12 2a10 10 0 0 1 10 10"/>
                </svg>
                Loading...
            </span>
        </button>
        <button wire:click="$set('selectedIds', [])" wire:loading.attr="disabled" style="background:rgba(255,255,255,.12);color:rgba(255,255,255,.8);border:none;padding:8px 12px;border-radius:7px;font-size:13px;cursor:pointer;font-family:inherit;transition:background .15s;" onmouseover="this.style.background='rgba(255,255,255,.2)'" onmouseout="this.style.background='rgba(255,255,255,.12)'">
            Clear
        </button>
    </div>
    <?php endif; ?>

    
    <?php if($confirmModal): ?>
    <div style="position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:1000;display:flex;align-items:center;justify-content:center;padding:16px;" wire:click.self="cancelModal">
        <div style="background:#fff;border-radius:14px;width:100%;max-width:460px;padding:28px;box-shadow:0 20px 60px rgba(0,0,0,.2);">
            <div style="font-size:18px;font-weight:800;margin-bottom:14px;">Confirm Booking</div>
            <p style="color:var(--gray-500);font-size:14px;margin-bottom:20px;line-height:1.7;">
                You are about to confirm <strong style="color:var(--primary);"><?php echo e(count($selectedIds)); ?> sales document(s)</strong> as booked.
                Once booked, records cannot be edited — changes require cancellation and re-entry.
                <br><br>
                Confirmed records will be marked as booked and available in All Bookings.
            </p>
            <div style="display:flex;gap:10px; flex-wrap:wrap;">
                <button wire:click="confirmBooking" wire:loading.attr="disabled" wire:target="confirmBooking" class="btn btn-primary">
                    <span wire:loading.remove wire:target="confirmBooking">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        Yes, Confirm Booking
                    </span>
                    <span wire:loading wire:target="confirmBooking">
                        <svg class="animate-spin" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block; vertical-align:middle;">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="M12 2a10 10 0 0 1 10 10"/>
                        </svg>
                        Confirming...
                    </span>
                </button>
                <button wire:click="cancelModal" class="btn btn-outline">Cancel</button>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    .animate-spin {
        animation: spin 1s linear infinite;
        display: inline-block;
    }
    .sortable:hover {
        background-color: var(--gray-100);
        cursor: pointer;
    }
    button:disabled {
        opacity: 0.6;
        cursor: wait !important;
    }
    @media (max-width: 768px) {
        .sortable {
            font-size: 9px !important;
        }
    }
</style><?php /**PATH C:\xampp\htdocs\STAR_SYSTEM_updated_delivery\resources\views\livewire\booking\create-booking.blade.php ENDPATH**/ ?>