<div class="aging-page">

    
    <div class="ag-header">
        <div>
            <h1 class="ag-title">Accounts Receivable Aging</h1>
            <p class="ag-sub">CMCU — Credit Management & Collections Unit</p>
        </div>
        <div class="ag-actions">
            <!-- <button class="btn btn-outline" wire:click="rebuildFromBookings" wire:loading.attr="disabled" wire:target="rebuildFromBookings" title="Re-sync aging rows from every completed booking">
                <svg wire:loading.remove wire:target="rebuildFromBookings" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                Sync from Bookings
            </button> -->
            <button class="btn btn-outline" wire:click="$set('showImportModal', true)">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                Import Excel
            </button>
            <button class="btn btn-primary" wire:click="openCreate">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                Add Manual Record
            </button>
        </div>
    </div>

    <?php if(session('error')): ?>
        <div style="background:#FEF2F2;border:1px solid #FECACA;color:#991B1B;padding:10px 14px;border-radius:10px;font-size:13px;font-weight:600;margin-bottom:14px;">
            <?php echo e(session('error')); ?>

        </div>
    <?php endif; ?>

    
    <div class="ag-bucket-grid">
        <?php $__currentLoopData = \App\Models\Aging::BUCKETS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $bucket): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php $bucketTotal = $summary->where('aging_bucket', $bucket)->sum('total_amount'); ?>
            <div class="ag-bucket-card">
                <div class="ag-bucket-label"><?php echo e($bucket); ?></div>
                <div class="ag-bucket-amount">₱<?php echo e(number_format($bucketTotal, 2)); ?></div>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    
    <div class="ag-filters">
        <div class="ag-filter-inner">
            
            <div class="ag-field ag-field--search">
                <svg class="ag-field-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z"/></svg>
                <input wire:model.debounce.800ms="search" type="text" placeholder="Search customer, invoice, BP code..." class="ag-input">
            </div>

            
            <select wire:model="filterBucket" class="ag-select">
                <option value="">All Buckets</option>
                <?php $__currentLoopData = \App\Models\Aging::BUCKETS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $bucket): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($bucket); ?>"><?php echo e($bucket); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>

            
            <select wire:model="filterPillar" class="ag-select">
                <option value="">All Pillars</option>
                <?php $__currentLoopData = $pillars; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($p->pillar_name); ?>"><?php echo e($p->pillar_name); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>

            
            <select wire:model="filterSource" class="ag-select">
                <option value="">All Sources</option>
                <option value="booking">From Bookings</option>
                <option value="manual">Manual Entry</option>
                <option value="import">Excel Import</option>
            </select>

            
            <div class="hk-daterange" title="Filter by Invoice / DR Date">
                <input wire:model.debounce.800ms="dateFrom" type="date" max="<?php echo e(now()->toDateString()); ?>" class="hk-date" title="From date">
                <span class="hk-date-sep">→</span>
                <input wire:model.debounce.800ms="dateTo" type="date" max="<?php echo e(now()->toDateString()); ?>" class="hk-date" title="To date">
            </div>

            
            <select wire:model="perPage" class="ag-select" style="min-width:100px;">
                <option value="10">10 rows</option>
                <option value="20">20 rows</option>
                <option value="50">50 rows</option>
                <option value="100">100 rows</option>
            </select>

            <div style="display:flex;gap:8px;">
                <button wire:click="clearFilters" class="btn btn-outline" style="font-size:12px;padding:7px 14px;">
                    Clear
                </button>
                <button wire:click="exportExcel" wire:loading.attr="disabled" wire:target="exportExcel" class="hk-export-btn" title="Export to Excel">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/>
                    </svg>
                    Export
                </button>
            </div>
        </div>
    </div>

    
    <div class="ag-table-card">
        <div class="ag-table-wrap">
            <table class="ag-table">
                <thead>
                    <tr>
                        <th>Source</th>
                        <th class="sortable" wire:click="sortBy('bp_code')">
                            BP Code
                            <?php if($sortField === 'bp_code'): ?>
                                <span class="ag-sort-arrow"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('customer_name')">
                            Customer
                            <?php if($sortField === 'customer_name'): ?>
                                <span class="ag-sort-arrow"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('invoice_no')">
                            Invoice/DR No.
                            <?php if($sortField === 'invoice_no'): ?>
                                <span class="ag-sort-arrow"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('invoice_date')">
                            Invoice Date
                            <?php if($sortField === 'invoice_date'): ?>
                                <span class="ag-sort-arrow"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('terms_days')">
                            Terms
                            <?php if($sortField === 'terms_days'): ?>
                                <span class="ag-sort-arrow"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th>Due Date</th>
                        <th class="sortable" wire:click="sortBy('days_over')">
                            Days Over (live)
                            <?php if($sortField === 'days_over'): ?>
                                <span class="ag-sort-arrow"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th>Delivery</th>
                        <th class="sortable" wire:click="sortBy('aging_bucket')">
                            Bucket
                            <?php if($sortField === 'aging_bucket'): ?>
                                <span class="ag-sort-arrow"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th class="sortable" style="text-align:right;" wire:click="sortBy('remaining_amount')">
                            Remaining Amount
                            <?php if($sortField === 'remaining_amount'): ?>
                                <span class="ag-sort-arrow"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th class="sortable" style="text-align:right;" wire:click="sortBy('original_invoice_amount')">
                            Original Price
                            <?php if($sortField === 'original_invoice_amount'): ?>
                                <span class="ag-sort-arrow"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th style="text-align:center; min-width:160px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php
                            $originDueAt = \Illuminate\Support\Carbon::parse($r->invoice_date)
                                ->addDays((int) $r->terms_days)
                                ->startOfDay();

                            $displayDueAt = $r->is_delivered && $r->delivered_at
                                ? \Illuminate\Support\Carbon::parse($r->delivered_at)->startOfDay()
                                : $originDueAt;
                        ?>

                        <tr class="ag-row" wire:key="aging-<?php echo e($r->id); ?>">
                            <td>
                                <?php if($r->source === 'booking'): ?>
                                    <span class="ag-source-tag ag-source-booking" title="<?php echo e($r->so_number); ?><?php echo e($r->booking_status ? ' · '.ucfirst(str_replace('_',' ',$r->booking_status)) : ''); ?>">📄 Booking</span>
                                <?php elseif($r->source === 'import'): ?>
                                    <span class="ag-source-tag ag-source-import">⬆ Import</span>
                                <?php else: ?>
                                    <span class="ag-source-tag ag-source-manual">✎ Manual</span>
                                <?php endif; ?>
                            </td>

                            <td><span class="ag-mono"><?php echo e($r->bp_code); ?></span></td>

                            <td>
                                <div class="ag-customer-name"><?php echo e($r->customer_name); ?></div>
                            </td>

                            <td><span class="ag-mono ag-primary"><?php echo e($r->invoice_no); ?></span></td>

                            <td class="ag-date-cell"><?php echo e($r->invoice_date); ?></td>

                            <td><span class="ag-pill"><?php echo e($r->terms_days); ?>d</span></td>

                            <td>
                                <div style="font-weight:700;color:var(--gray-700);white-space:nowrap;">
                                    <?php echo e($displayDueAt->format('M d, Y')); ?>

                                </div>

                                <?php if($r->is_delivered && $r->delivered_at): ?>
                                    <div style="font-size:10px;color:#64748B;white-space:nowrap;">
                                        Origin: <?php echo e($originDueAt->format('M d, Y')); ?>

                                    </div>
                                <?php else: ?>
                                    <div style="font-size:10px;color:#64748B;white-space:nowrap;">
                                        Based on <?php echo e($r->terms_days); ?> day(s) terms
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span
                                    class="ag-days-badge ag-live-age"
                                    data-due="<?php echo e($displayDueAt->toIso8601String()); ?>"
                                    title="Origin due date: <?php echo e($originDueAt->format('M d, Y')); ?>"
                                    style="background:<?php echo e($r->days_over > 90 ? '#FEF2F2' : ($r->days_over > 60 ? '#FFFBEB' : ($r->days_over > 30 ? '#FEFCE8' : '#F8FAFC'))); ?>;color:<?php echo e($r->days_over > 90 ? '#DC2626' : ($r->days_over > 60 ? '#D97706' : ($r->days_over > 30 ? '#A16207' : '#475569'))); ?>;"
                                >
                                    <?php echo e($r->days_over); ?>d
                                </span>
                            </td>

                            <td>
                                <?php if($r->is_delivered): ?>
                                    <span class="ag-delivered-tag" title="<?php echo e($r->delivered_by_name ? 'Tagged by '.$r->delivered_by_name : ''); ?>">
                                        🚚 <?php echo e(\Illuminate\Support\Carbon::parse($r->delivered_at)->format('M d, Y')); ?>

                                    </span>
                                <?php else: ?>
                                    <span class="ag-not-delivered-tag">Not tagged</span>
                                <?php endif; ?>
                            </td>

                            <td><span class="ag-bucket-tag"><?php echo e($r->aging_bucket); ?></span></td>

                            <td style="text-align:right;font-weight:700;">₱<?php echo e(number_format($r->remaining_amount, 2)); ?></td>

                            <td style="text-align:right;">₱<?php echo e(number_format($r->original_invoice_amount, 2)); ?></td>

                            <td>
                                <div class="ag-actions-cell">
                                    <button class="act-btn act-view" wire:click="$set('viewId', <?php echo e($r->id); ?>)">View</button>
                                    <button class="act-btn act-edit" wire:click="openEdit(<?php echo e($r->id); ?>)">Edit</button>
                                    <?php if(!$r->is_delivered): ?>
                                        <button class="act-btn act-deliver" wire:click="askTagDelivered(<?php echo e($r->id); ?>)">
                                            🚚 Tag Delivered
                                        </button>
                                    <?php else: ?>
                                        <button class="act-btn"
                                            style="background:#F1F5F9;color:#64748B;border:1px solid #CBD5E1;cursor:not-allowed;"
                                            disabled>
                                            ✓ Delivered
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="13" class="ag-empty">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="32" height="32"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                No aging records found.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

                <!-- {-- Pagination --} -->
        <?php if($rows->hasPages()): ?>
        <div style="padding:10px 16px;border-top:0.5px solid var(--gray-100);background:#fff;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <div style="font-size:11px;color:var(--gray-400);">
                Showing <?php echo e($rows->firstItem()); ?>–<?php echo e($rows->lastItem()); ?> of <?php echo e($rows->total()); ?> result<?php echo e($rows->total() > 1 ? 's' : ''); ?>

            </div>
            <div style="display:flex;align-items:center;gap:6px;">
                <button type="button" wire:click="previousPage" wire:loading.attr="disabled" <?php if($rows->onFirstPage()): echo 'disabled'; endif; ?>
                    style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:<?php echo e($rows->onFirstPage() ? 'var(--gray-50)' : '#fff'); ?>;color:<?php echo e($rows->onFirstPage() ? 'var(--gray-300)' : 'var(--gray-600)'); ?>;font-size:11px;font-weight:500;cursor:<?php echo e($rows->onFirstPage() ? 'not-allowed' : 'pointer'); ?>;">
                    Prev
                </button>

                <?php for($page = 1; $page <= $rows->lastPage(); $page++): ?>
                    <?php if($page === 1 || $page === $rows->lastPage() || abs($page - $rows->currentPage()) <= 1): ?>
                        <button type="button" wire:click="gotoPage(<?php echo e($page); ?>)" wire:loading.attr="disabled"
                            style="min-width:28px;padding:5px 8px;border:0.5px solid <?php echo e($page === $rows->currentPage() ? 'var(--primary)' : 'var(--gray-200)'); ?>;border-radius:6px;background:<?php echo e($page === $rows->currentPage() ? 'var(--primary)' : '#fff'); ?>;color:<?php echo e($page === $rows->currentPage() ? '#fff' : 'var(--gray-600)'); ?>;font-size:11px;font-weight:500;cursor:pointer;">
                            <?php echo e($page); ?>

                        </button>
                    <?php elseif($page === 2 || $page === $rows->lastPage() - 1): ?>
                        <span style="font-size:11px;color:var(--gray-300);padding:0 2px;">…</span>
                    <?php endif; ?>
                <?php endfor; ?>

                <button type="button" wire:click="nextPage" wire:loading.attr="disabled" <?php if(!$rows->hasMorePages()): echo 'disabled'; endif; ?>
                    style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:<?php echo e(!$rows->hasMorePages() ? 'var(--gray-50)' : '#fff'); ?>;color:<?php echo e(!$rows->hasMorePages() ? 'var(--gray-300)' : 'var(--gray-600)'); ?>;font-size:11px;font-weight:500;cursor:<?php echo e(!$rows->hasMorePages() ? 'not-allowed' : 'pointer'); ?>;">
                    Next
                </button>
            </div>
        </div>
        <?php endif; ?>
    </div>

    
    <?php if($viewRow): ?>
    <div class="modal-backdrop" wire:click.self="$set('viewId', null)">
        <div class="modal-box" style="max-width:720px;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:18px;">
                <div>
                    <div class="modal-title">Invoice Details</div>
                    <div class="modal-subtitle"><?php echo e($viewRow->invoice_no); ?> · <?php echo e($viewRow->customer_name); ?></div>
                </div>
                <button wire:click="$set('viewId', null)" class="modal-close-btn">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <?php if($viewRow->source === 'booking'): ?>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;background:#EFF6FF;border:1px solid #BFDBFE;border-radius:10px;padding:12px 14px;margin-bottom:16px;flex-wrap:wrap;">
                    <div style="font-size:12.5px;color:#1E40AF;">
                        📄 Reflected live from booking <strong><?php echo e($viewRow->so_number); ?></strong>
                        <?php if($viewRow->booking_do_number): ?> · DO <?php echo e($viewRow->booking_do_number); ?> <?php endif; ?>
                        <?php if($viewRow->booking_status): ?> · <span style="text-transform:capitalize;"><?php echo e(str_replace('_',' ',$viewRow->booking_status)); ?></span> <?php endif; ?>
                        <?php if($viewRow->completed_at): ?> · Completed <?php echo e(\Illuminate\Support\Carbon::parse($viewRow->completed_at)->format('M d, Y h:i A')); ?> <?php endif; ?>
                    </div>
                    <?php if($viewRow->booking_id): ?>
                        <a href="<?php echo e(route('bookings.show', $viewRow->booking_id)); ?>" class="btn btn-outline" style="font-size:11.5px;height:28px;padding:0 10px;text-decoration:none;">View Booking →</a>
                    <?php endif; ?>
                </div>
            <?php elseif($viewRow->source === 'import'): ?>
                <div style="background:#F0FDF4;border:1px solid #BBF7D0;border-radius:10px;padding:10px 14px;margin-bottom:16px;font-size:12.5px;color:#166534;">
                    ⬆ Imported from the aging Excel upload (invoice does not exist as a booking in this system).
                </div>
            <?php else: ?>
                <div style="background:#FFFBEB;border:1px solid #FDE68A;border-radius:10px;padding:10px 14px;margin-bottom:16px;font-size:12.5px;color:#92400E;">
                    ✎ Entered manually by CMCU (invoice does not exist as a booking in this system).
                </div>
            <?php endif; ?>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px 24px;font-size:13px;margin-bottom:16px;">
                <div><span style="color:var(--gray-400);">Customer</span><br><strong><?php echo e($viewRow->customer_name); ?></strong> <span style="color:var(--gray-400);font-size:12px;">(BP <?php echo e($viewRow->bp_code); ?>)</span></div>
                <div><span style="color:var(--gray-400);">Pillar</span><br><strong><?php echo e($viewRow->pillar_name ?? '—'); ?></strong></div>
                <div><span style="color:var(--gray-400);">Invoice Date</span><br><strong><?php echo e($viewRow->invoice_date); ?></strong></div>
                <div><span style="color:var(--gray-400);">Terms</span><br><strong><?php echo e($viewRow->terms_days); ?> days</strong></div>
                <div>
                    <?php
                        $viewOriginDueAt = \Illuminate\Support\Carbon::parse($viewRow->invoice_date)
                            ->addDays((int) $viewRow->terms_days)
                            ->startOfDay();

                        $viewDisplayDueAt = $viewRow->is_delivered && $viewRow->delivered_at
                            ? \Illuminate\Support\Carbon::parse($viewRow->delivered_at)->startOfDay()
                            : $viewOriginDueAt;
                    ?>

                    <span style="color:var(--gray-400);">Due Date</span><br>
                    <strong><?php echo e($viewDisplayDueAt->format('M d, Y')); ?></strong>

                    <?php if($viewRow->is_delivered && $viewRow->delivered_at): ?>
                        <div style="font-size:11px;color:var(--gray-400);margin-top:2px;">
                            Origin due date: <?php echo e($viewOriginDueAt->format('M d, Y')); ?>

                        </div>
                    <?php else: ?>
                        <div style="font-size:11px;color:var(--gray-400);margin-top:2px;">
                            Based on <?php echo e($viewRow->terms_days); ?> day(s) terms
                        </div>
                    <?php endif; ?>
                </div>

                <div>
                    <span style="color:var(--gray-400);">Age / Days Over (live)</span><br>
                    <strong class="ag-live-age-detail" data-due="<?php echo e($viewDisplayDueAt->toIso8601String()); ?>">
                        <?php echo e($viewRow->age); ?> / <?php echo e($viewRow->days_over); ?>d
                    </strong>
                </div>
                <div><span style="color:var(--gray-400);">Bucket</span><br><span class="ag-bucket-tag" style="font-size:13px;"><?php echo e($viewRow->aging_bucket); ?></span></div>
                <div>
                    <span style="color:var(--gray-400);">Delivery Tag</span><br>
                    <?php if($viewRow->is_delivered): ?>
                        <strong style="color:#166534;">🚚 Tagged <?php echo e(\Illuminate\Support\Carbon::parse($viewRow->delivered_at)->format('M d, Y h:i A')); ?></strong>
                        <?php if($viewRow->delivered_by_name): ?> <span style="color:var(--gray-400);font-size:12px;">by <?php echo e($viewRow->delivered_by_name); ?></span> <?php endif; ?>
                    <?php else: ?>
                        <strong style="color:var(--gray-400);">Not tagged yet</strong>
                    <?php endif; ?>
                </div>
            </div>

            <div style="background:var(--gray-50);border:1px solid var(--gray-200);border-radius:8px;padding:14px;margin-bottom:16px;">
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--gray-400);margin-bottom:10px;">Aging Breakdown</div>
                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:6px;font-size:13px;">
                    <div><span style="color:var(--gray-400);">Not Yet Due</span><br><strong>₱<?php echo e(number_format($viewRow->not_yet_due, 2)); ?></strong></div>
                    <div><span style="color:var(--gray-400);">1–15</span><br><strong>₱<?php echo e(number_format($viewRow->bucket_1_15, 2)); ?></strong></div>
                    <div><span style="color:var(--gray-400);">16–30</span><br><strong>₱<?php echo e(number_format($viewRow->bucket_16_30, 2)); ?></strong></div>
                    <div><span style="color:var(--gray-400);">31–45</span><br><strong>₱<?php echo e(number_format($viewRow->bucket_31_45, 2)); ?></strong></div>
                    <div><span style="color:var(--gray-400);">46–60</span><br><strong>₱<?php echo e(number_format($viewRow->bucket_46_60, 2)); ?></strong></div>
                    <div><span style="color:var(--gray-400);">61+</span><br><strong>₱<?php echo e(number_format($viewRow->bucket_61_plus, 2)); ?></strong></div>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;font-size:13px;padding:12px 0;border-top:1px solid var(--gray-200);">
                <div><span style="color:var(--gray-400);">Remaining Amount</span><br><strong style="color:var(--primary);font-size:16px;">₱<?php echo e(number_format($viewRow->remaining_amount, 2)); ?></strong></div>
                <div>
                    <span style="color:var(--gray-400);">Original Price <?php echo e($viewRow->booking_id ? '(per completed booking)' : '(Original Invoice)'); ?></span><br>
                    <strong>₱<?php echo e(number_format($viewRow->original_invoice_amount, 2)); ?></strong>
                </div>
                <div><span style="color:var(--gray-400);">Salesman</span><br><strong><?php echo e($viewRow->salesman_name ?? '—'); ?></strong></div>
            </div>

            <div style="display:flex;gap:10px;margin-top:16px;justify-content:flex-end;">
                <button class="btn btn-outline" wire:click="askTagDelivered(<?php echo e($viewRow->id); ?>)">
                    <?php echo e($viewRow->is_delivered ? '🚚 Re-tag Delivered' : '🚚 Tag Delivered'); ?>

                </button>
                <button class="btn btn-outline" wire:click="openEdit(<?php echo e($viewRow->id); ?>)">Edit</button>
                <button class="btn btn-outline" wire:click="$set('viewId', null)">Close</button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    
    <?php if($showForm): ?>
    <div class="modal-backdrop" wire:click.self="$set('showForm', false)">
        <div class="modal-box" style="max-width:760px;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:18px;">
                <div>
                    <div class="modal-title"><?php echo e($editId ? 'Edit' : 'Add'); ?> Manual Aging Record</div>
                    <!-- <div class="modal-subtitle">For invoices/DRs that don't exist as a booking in this system, or extra AR lines against a completed booking</div> -->
                </div>
                <button wire:click="$set('showForm', false)" class="modal-close-btn">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <?php if($editId && $editSource === \App\Models\Aging::SOURCE_BOOKING): ?>
            <div style="background:#EFF6FF;border:1px solid #BFDBFE;border-radius:10px;padding:10px 14px;margin-bottom:14px;font-size:12.5px;color:#1E40AF;">
                📄 This record is synced from a completed booking. Customer, Terms, and Delivery Order No. stay locked — everything else (invoice no., dates, remaining amount, profit center, etc.) can still be adjusted here.
            </div>
            <?php endif; ?>

            
            <div class="ag-party-box">
                <div class="ag-party-label">BP Code · Customer · Pillar · Salesman</div>

                <?php if(!$partyLocked): ?>
                    <div style="position:relative;">
                        <input type="text" wire:model.debounce.300ms="partySearch" wire:keydown.escape="closePartySuggest"
                               placeholder="Search a completed booking (SO/DO no.) or a customer (BP code / name)…"
                               class="form-control" autocomplete="off">
                        <?php $__errorArgs = ['partySearch'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

                        <?php if($showPartySuggest && count($partySuggestions)): ?>
                            <div class="ag-suggest-list">
                                <?php $__currentLoopData = $partySuggestions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <div class="ag-suggest-item" wire:click="selectParty('<?php echo e($s['type']); ?>', <?php echo e($s['id']); ?>)">
                                        <span class="ag-suggest-badge <?php echo e($s['type'] === 'booking' ? 'ag-suggest-booking' : 'ag-suggest-customer'); ?>">
                                            <?php echo e($s['type'] === 'booking' ? 'Completed Booking' : 'Customer'); ?>

                                        </span>
                                        <div>
                                            <div class="ag-suggest-title"><?php echo e($s['label'] ?? $s['customer_name']); ?></div>
                                            <div class="ag-suggest-sub"><?php echo e($s['sub']); ?></div>
                                        </div>
                                    </div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="ag-party-locked">
                        <div class="ag-party-grid">
                            <div><span class="ag-party-k">BP Code</span><strong><?php echo e($form['bp_code']); ?></strong></div>
                            <div><span class="ag-party-k">Customer</span><strong><?php echo e($form['customer_name']); ?></strong></div>
                            <div><span class="ag-party-k">Pillar</span><strong><?php echo e($pillars->firstWhere('id', $form['pillar_id'])?->pillar_name ?? '—'); ?></strong></div>
                            <div><span class="ag-party-k">Salesman</span><strong><?php echo e($form['salesman_name'] ?: '—'); ?></strong></div>
                        </div>
                        <?php if(!$editId): ?>
                            <button type="button" class="ag-party-change" wire:click="clearParty">Change</button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:14px;">
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Invoice / DR No. *</label>
                    <input type="text" wire:model.defer="form.invoice_no" class="form-control">
                    <?php $__errorArgs = ['form.invoice_no'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Invoice Date *</label>
                    <input type="date" wire:model.defer="form.invoice_date" class="form-control">
                    <?php $__errorArgs = ['form.invoice_date'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Terms (days) <?php if($editId): ?><span class="ag-locked-badge">Locked</span><?php endif; ?></label>
                    <input type="number" wire:model.defer="form.terms_days" class="form-control" <?php if($editId): ?> disabled <?php endif; ?>>
                    <?php if($editId): ?><div class="ag-field-hint">Set when this record was created — can't be changed on edit.</div><?php endif; ?>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Remaining Amount *</label>
                    <input type="number" step="0.01" wire:model.defer="form.remaining_amount" class="form-control">
                    <?php $__errorArgs = ['form.remaining_amount'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Original Price (Original Invoice Amount) <?php if($editId): ?><span class="ag-locked-badge">Locked</span><?php endif; ?></label>
                    <input type="number" wire:model.defer="form.original_invoice_amount" class="form-control" <?php if($editId): ?> disabled <?php endif; ?>>
                    <?php if($editId): ?><div class="ag-field-hint">Set when this record was created — can't be changed on edit.</div><?php endif; ?>
                    <div style="font-size:11px;color:var(--gray-400);margin-top:3px;">Auto-filled from the booking's items when picked above; editable.</div>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Special GL</label>
                    <input type="text" wire:model.defer="form.special_gl" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Profit Center</label>
                    <input type="text" wire:model.defer="form.profit_center" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Profit Center Desc.</label>
                    <input type="text" wire:model.defer="form.profit_center_desc" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Salesman Code</label>
                    <input type="text" wire:model.defer="form.salesman_code" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Team</label>
                    <input type="text" wire:model.defer="form.team" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Assignment Field</label>
                    <input type="text" wire:model.defer="form.assignment_field" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Company Code</label>
                    <input type="text" wire:model.defer="form.company_code" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Original Invoice</label>
                    <input type="text" wire:model.defer="form.original_invoice" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Orig. Invoice Date</label>
                    <input type="date" wire:model.defer="form.orig_invoice_date" class="form-control">
                    <?php $__errorArgs = ['form.orig_invoice_date'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Delivery Order No. <?php if($editId): ?><span class="ag-locked-badge">Locked</span><?php endif; ?></label>
                    <input type="text" wire:model.defer="form.delivery_order_no" class="form-control" <?php if($editId): ?> disabled <?php endif; ?>>
                    <?php if($editId): ?><div class="ag-field-hint">Set when this record was created — can't be changed on edit.</div><?php endif; ?>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Reference</label>
                    <input type="text" wire:model.defer="form.reference" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Entry</label>
                    <input type="text" wire:model.defer="form.entry" class="form-control" placeholder="e.g. NON-MIGRATION">
                </div>
                <div class="form-group" style="margin:0;grid-column:span 2;">
                    <label class="form-label">Text / Remarks</label>
                    <textarea wire:model.defer="form.text_remarks" class="form-control" rows="2" style="height:auto;padding:8px 10px;"></textarea>
                </div>
            </div>

            <div style="display:flex;gap:10px;margin-top:18px;justify-content:flex-start;">
                <button class="btn btn-primary" wire:click="save">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <?php echo e($editId ? 'Update' : 'Save'); ?>

                </button>
                <button class="btn btn-outline" wire:click="$set('showForm', false)">Cancel</button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    
    <?php if($showImportModal): ?>
    <div class="modal-backdrop" wire:click.self="$set('showImportModal', false)">
        <div class="modal-box" style="max-width:480px;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:18px;">
                <div>
                    <div class="modal-title">Import Aging Excel</div>
                    <div class="modal-subtitle">Upload the aging_1XX_as_of_*.xlsx report</div>
                </div>
                <button wire:click="$set('showImportModal', false)" class="modal-close-btn">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div style="border:2px dashed var(--gray-200);border-radius:10px;padding:32px 20px;text-align:center;margin-bottom:16px;cursor:pointer;" onclick="document.getElementById('import-file-input').click()">
                <div style="width:44px;height:44px;background:var(--gray-100);border-radius:12px;display:flex;align-items:center;justify-content:center;margin:0 auto 10px;">
                    <svg width="22" height="22" fill="none" stroke="var(--gray-400)" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                </div>
                <div style="font-size:14px;font-weight:600;color:var(--gray-600);">Click to browse</div>
                <div style="font-size:12px;color:var(--gray-400);">Supports .xlsx, .xls files</div>
                <input id="import-file-input" type="file" wire:model="importFile" accept=".xlsx,.xls" style="display:none;">
            </div>

            <?php $__errorArgs = ['importFile'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error" style="margin-bottom:12px;"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

            <div style="display:flex;gap:10px;justify-content:flex-end;">
                <button class="btn btn-outline" wire:click="$set('showImportModal', false)">Cancel</button>
                <button class="btn btn-primary" wire:click="runImport" wire:loading.attr="disabled" wire:target="runImport">
                    <span wire:loading.remove wire:target="runImport">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        Import
                    </span>
                    <span wire:loading wire:target="runImport">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="animation:spin 1s linear infinite;display:inline-block;"><circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 1 10 10"/></svg>
                        Importing…
                    </span>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    
    <?php if($confirmDeliverRow): ?>
    <div class="modal-backdrop" wire:click.self="cancelTagDelivered">
        <div class="modal-box ag-confirm-box">
            <div class="ag-confirm-icon <?php echo e($confirmDeliverRow->is_delivered ? 'ag-confirm-icon-retag' : ''); ?>">
                <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <div class="ag-confirm-title">
                <?php echo e($confirmDeliverRow->is_delivered ? 'Re-tag as Delivered?' : 'Tag as Delivered?'); ?>

            </div>
            <div class="ag-confirm-body">
                <?php if($confirmDeliverRow->is_delivered): ?>
                    This restarts the <strong>Days Over</strong> clock for invoice
                    <strong><?php echo e($confirmDeliverRow->invoice_no); ?></strong>, counting live from right now.
                <?php else: ?>
                    This starts the <strong>Days Over</strong> clock for invoice
                    <strong><?php echo e($confirmDeliverRow->invoice_no); ?></strong>, counting live from this moment.
                <?php endif; ?>
            </div>
            <div class="ag-confirm-actions">
                <button class="btn btn-outline" wire:click="cancelTagDelivered">Cancel</button>
                <button class="btn btn-primary" wire:click="confirmTagDelivered" wire:loading.attr="disabled" wire:target="confirmTagDelivered">
                    <span wire:loading.remove wire:target="confirmTagDelivered">
                        <?php echo e($confirmDeliverRow->is_delivered ? 'Yes, re-tag' : 'Yes, tag delivered'); ?>

                    </span>
                    <span wire:loading wire:target="confirmTagDelivered">Saving…</span>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

</div>

<?php if (! $__env->hasRenderedOnce('22ac563e-0c1f-4053-9c0c-183d15528808')): $__env->markAsRenderedOnce('22ac563e-0c1f-4053-9c0c-183d15528808'); ?>
<?php $__env->startPush('styles'); ?>
    
    <?php echo app('Illuminate\Foundation\Vite')('resources/css/pages/aging-list.css'); ?>
<?php $__env->stopPush(); ?>
<?php endif; ?>


<style>
.ag-filters .ag-filter-inner {
    display: flex;
    align-items: flex-end;
    flex-wrap: wrap;
    gap: 14px;
}
.ag-filter-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-width: 0;
}
.ag-filter-label {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .5px;
    color: var(--primary, #2563eb);
    line-height: 1;
    margin: 0;
}
.ag-filter-group .ag-field,
.ag-filter-group .ag-select,
.ag-filter-group .hk-daterange {
    height: 36px;
    box-sizing: border-box;
}
.ag-filter-group .ag-select {
    display: flex;
    align-items: center;
}

.ag-table th.sortable {
    cursor: pointer;
    user-select: none;
}
.ag-table th.sortable:hover {
    background-color: var(--gray-100, #f1f5f9);
}
.ag-sort-arrow {
    color: var(--primary, #2563eb);
    margin-left: 2px;
}

.hk-daterange {
    display: flex;
    align-items: center;
    gap: 4px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background: #f8fafc;
    padding: 0 8px;
    height: 36px;
}
.hk-daterange:focus-within {
    border-color: #2563eb;
    background-color: #fff;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
}
.hk-date {
    border: none;
    background: transparent;
    font-size: 12px;
    color: #0f172a;
    outline: none;
    width: 128px;
    height: 100%;
    padding: 0;
    cursor: pointer;
}
.hk-date-sep {
    font-size: 11px;
    color: #94a3b8;
}
.hk-export-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    height: 36px;
    padding: 0 14px;
    border: 1px solid #16a34a;
    background: #16a34a;
    color: #fff;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
    font-family: inherit;
}
.hk-export-btn:hover {
    background: #15803d;
}
.hk-export-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}
</style>

<script>
(function () {
    /**
     * Real-time Aging AR counter — same pattern as the dashboard's live
     * clock: a due-datetime is rendered once from the server, then a
     * client-side interval keeps every "days over" badge ticking forward
     * (down to the second) without needing a page refresh or a Livewire
     * round-trip. sp_recalculate_aging() (hourly, via the schedule / DB
     * event) keeps the underlying day-granularity bucket/day figures in
     * sync with this on the server side.
     */
    function formatElapsed(ms) {
        const totalSeconds = Math.floor(Math.abs(ms) / 1000);
        const days = Math.floor(totalSeconds / 86400);
        const hours = Math.floor((totalSeconds % 86400) / 3600);
        const minutes = Math.floor((totalSeconds % 3600) / 60);
        const seconds = totalSeconds % 60;
        const pad = (n) => String(n).padStart(2, '0');
        return { days, text: `${days}d ${pad(hours)}:${pad(minutes)}:${pad(seconds)}` };
    }

    function tickAll() {
        const now = Date.now();

        document.querySelectorAll('.ag-live-age[data-due]').forEach((el) => {
            const due = new Date(el.dataset.due).getTime();
            const diff = now - due;
            if (diff <= 0) {
                el.textContent = 'Not yet due';
            } else {
                const { days } = formatElapsed(diff);
                el.textContent = days + 'd';
            }
        });

        document.querySelectorAll('.ag-live-age-detail[data-due]').forEach((el) => {
            const due = new Date(el.dataset.due).getTime();
            const diff = now - due;
            if (diff <= 0) {
                const untilDue = formatElapsed(diff);
                el.textContent = `Not yet due — ${untilDue.text} remaining`;
            } else {
                const overdue = formatElapsed(diff);
                el.textContent = `${overdue.days}d overdue (${overdue.text})`;
            }
        });
    }

    tickAll();
    const agingLiveInterval = setInterval(tickAll, 1000);

    // Livewire re-renders (search/filter/pagination) replace these DOM nodes,
    // so re-tick right after any Livewire update instead of leaking intervals.
    if (window.Livewire) {
        window.Livewire.hook('message.processed', () => tickAll());
    }

    window.addEventListener('beforeunload', () => clearInterval(agingLiveInterval));
})();
</script>
<?php /**PATH C:\xampp8.2\htdocs\star_dr\CBK-STAR\resources\views/livewire/aging/aging-list.blade.php ENDPATH**/ ?>