<div class="aging-page">

    
    <div class="ag-header">
        <div>
            <h1 class="ag-title">Accounts Receivable Aging</h1>
            <p class="ag-sub">CMCU — Credit Management & Collections Unit</p>
        </div>
        <div class="ag-actions">
            <button class="btn btn-outline" wire:click="rebuildFromBookings" wire:loading.attr="disabled" wire:target="rebuildFromBookings" title="Re-sync aging rows from every completed booking">
                <svg wire:loading.remove wire:target="rebuildFromBookings" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                Sync from Bookings
            </button>
            <button class="btn btn-outline" wire:click="exportExcel">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 16V4m0 12l-4-4m4 4l4-4M4 20h16"/></svg>
                Export Excel
            </button>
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
                <input wire:model.debounce.400ms="search" type="text" placeholder="Search customer, invoice, BP code..." class="ag-input">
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
        </div>
    </div>

    
    <div class="ag-table-card">
        <div class="ag-table-wrap">
            <table class="ag-table">
                <thead>
                    <tr>
                        <th>Source</th>
                        <th>BP Code</th>
                        <th>Customer</th>
                        <th>Invoice/DR No.</th>
                        <th>Invoice Date</th>
                        <th>Terms</th>
                        <th>Days Over (live)</th>
                        <th>Delivery</th>
                        <th>Bucket</th>
                        <th style="text-align:right;">Remaining Amount</th>
                        <th style="text-align:right;">Original Price</th>
                        <th style="text-align:center; min-width:160px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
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
                            <?php
                                // Once tagged Delivered, delivered_at is the new baseline for the
                                // live clock — that's the "start the days over again, live" rule.
                                $baseDate = $r->is_delivered && $r->delivered_at ? $r->delivered_at : $r->invoice_date;
                                $dueAt = \Illuminate\Support\Carbon::parse($baseDate)->addDays((int) $r->terms_days)->startOfDay();
                            ?>
                            <span class="ag-days-badge ag-live-age" data-due="<?php echo e($dueAt->toIso8601String()); ?>"
                                  style="background:<?php echo e($r->days_over > 90 ? '#FEF2F2' : ($r->days_over > 60 ? '#FFFBEB' : ($r->days_over > 30 ? '#FEFCE8' : '#F8FAFC'))); ?>;color:<?php echo e($r->days_over > 90 ? '#DC2626' : ($r->days_over > 60 ? '#D97706' : ($r->days_over > 30 ? '#A16207' : '#475569'))); ?>;">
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
                                <button class="act-btn act-deliver" wire:click="askTagDelivered(<?php echo e($r->id); ?>)">
                                    <?php echo e($r->is_delivered ? 'Re-tag' : 'Tag Delivered'); ?>

                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="12" class="ag-empty">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="32" height="32"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            No aging records found.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        
        <?php if($rows->hasPages()): ?>
        <div class="ag-pagination">
            <span class="ag-page-info"><?php echo e($rows->firstItem()); ?>–<?php echo e($rows->lastItem()); ?> of <?php echo e($rows->total()); ?></span>
            <div class="ag-page-btns">
                <?php if($rows->onFirstPage()): ?>
                    <span class="pg-btn pg-disabled">‹</span>
                <?php else: ?>
                    <button wire:click="previousPage" class="pg-btn">‹</button>
                <?php endif; ?>

                <?php
                    $cur=$rows->currentPage(); $last=$rows->lastPage();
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

                <?php if($rows->hasMorePages()): ?>
                    <button wire:click="nextPage" class="pg-btn">›</button>
                <?php else: ?>
                    <span class="pg-btn pg-disabled">›</span>
                <?php endif; ?>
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
                    <span style="color:var(--gray-400);">Age / Days Over (live)</span><br>
                    <?php
                        $viewBaseDate = $viewRow->is_delivered && $viewRow->delivered_at ? $viewRow->delivered_at : $viewRow->invoice_date;
                        $dueAt = \Illuminate\Support\Carbon::parse($viewBaseDate)->addDays((int) $viewRow->terms_days)->startOfDay();
                    ?>
                    <strong class="ag-live-age-detail" data-due="<?php echo e($dueAt->toIso8601String()); ?>"><?php echo e($viewRow->age); ?> / <?php echo e($viewRow->days_over); ?>d</strong>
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
                    <input type="text" wire:model="form.invoice_no" class="form-control">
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
                    <input type="date" wire:model="form.invoice_date" class="form-control">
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
                    <input type="number" wire:model="form.terms_days" class="form-control" <?php if($editId): ?> disabled <?php endif; ?>>
                    <?php if($editId): ?><div class="ag-field-hint">Set when this record was created — can't be changed on edit.</div><?php endif; ?>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Remaining Amount *</label>
                    <input type="number" step="0.01" wire:model="form.remaining_amount" class="form-control">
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
                    <label class="form-label">Original Price (Original Invoice Amount)</label>
                    <input type="number" step="0.01" wire:model="form.original_invoice_amount" class="form-control">
                    <div style="font-size:11px;color:var(--gray-400);margin-top:3px;">Auto-filled from the booking's items when picked above; editable.</div>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Special GL</label>
                    <input type="text" wire:model="form.special_gl" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Profit Center</label>
                    <input type="text" wire:model="form.profit_center" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Profit Center Desc.</label>
                    <input type="text" wire:model="form.profit_center_desc" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Salesman Code</label>
                    <input type="text" wire:model="form.salesman_code" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Team</label>
                    <input type="text" wire:model="form.team" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Assignment Field</label>
                    <input type="text" wire:model="form.assignment_field" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Company Code</label>
                    <input type="text" wire:model="form.company_code" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Original Invoice</label>
                    <input type="text" wire:model="form.original_invoice" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Orig. Invoice Date</label>
                    <input type="date" wire:model="form.orig_invoice_date" class="form-control">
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
                    <input type="text" wire:model="form.delivery_order_no" class="form-control" <?php if($editId): ?> disabled <?php endif; ?>>
                    <?php if($editId): ?><div class="ag-field-hint">Set when this record was created — can't be changed on edit.</div><?php endif; ?>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Reference</label>
                    <input type="text" wire:model="form.reference" class="form-control">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Entry</label>
                    <input type="text" wire:model="form.entry" class="form-control" placeholder="e.g. NON-MIGRATION">
                </div>
                <div class="form-group" style="margin:0;grid-column:span 2;">
                    <label class="form-label">Text / Remarks</label>
                    <textarea wire:model="form.text_remarks" class="form-control" rows="2" style="height:auto;padding:8px 10px;"></textarea>
                </div>
            </div>

            <div style="display:flex;gap:10px;margin-top:18px;justify-content:flex-end;">
                <button class="btn btn-outline" wire:click="$set('showForm', false)">Cancel</button>
                <button class="btn btn-primary" wire:click="save">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <?php echo e($editId ? 'Update' : 'Save'); ?>

                </button>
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

<style>
/* ─── Base ─────────────────────────────────────────────────────────────── */
.aging-page { padding: 4px 0; }

/* ─── Header ───────────────────────────────────────────────────────────── */
.ag-header {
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
.ag-title { margin: 0; font-size: 20px; font-weight: 800; color: #0F172A; }
.ag-sub   { margin: 3px 0 0; font-size: 13px; color: #64748B; }
.ag-actions {
    display: flex;
    gap: 8px;
    flex-shrink: 0;
}

/* ─── Bucket summary cards ────────────────────────────────────────────── */
.ag-bucket-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 12px;
    margin-bottom: 14px;
}
.ag-bucket-card {
    background: #fff;
    border: 1px solid #E8EDF4;
    border-radius: 12px;
    padding: 16px 18px;
    box-shadow: 0 1px 4px rgba(15,23,42,.04);
}
.ag-bucket-label {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: .04em;
    color: #64748B;
    font-weight: 700;
}
.ag-bucket-amount {
    font-size: 18px;
    font-weight: 800;
    color: #0F172A;
    margin-top: 4px;
}

/* ─── Filters ──────────────────────────────────────────────────────────── */
.ag-filters {
    background: #fff;
    border: 1px solid #E8EDF4;
    border-radius: 14px;
    padding: 12px 16px;
    margin-bottom: 14px;
    box-shadow: 0 1px 4px rgba(15,23,42,.04);
}
.ag-filter-inner {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.ag-field {
    position: relative;
    display: flex;
    align-items: center;
}
.ag-field-icon {
    position: absolute;
    left: 10px;
    color: #94A3B8;
    pointer-events: none;
    flex-shrink: 0;
}
.ag-field--search { flex: 1 1 200px; min-width: 160px; }
.ag-input {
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
.ag-input:focus {
    border-color: #2563EB;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(37,99,235,.1);
}
.ag-select {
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
.ag-select:focus {
    border-color: #2563EB;
    background-color: #fff;
    box-shadow: 0 0 0 3px rgba(37,99,235,.1);
}

/* ─── Table card ───────────────────────────────────────────────────────── */
.ag-table-card {
    background: #fff;
    border: 1px solid #E8EDF4;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 1px 6px rgba(15,23,42,.06);
}
.ag-table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
.ag-table {
    width: 100%;
    min-width: 960px;
    border-collapse: collapse;
    font-size: 13px;
}
.ag-table thead tr {
    background: #F8FAFC;
    border-bottom: 1px solid #E8EDF4;
}
.ag-table th {
    padding: 11px 14px;
    font-size: 10px;
    font-weight: 700;
    color: #64748B;
    text-align: left;
    white-space: nowrap;
    letter-spacing: .4px;
    text-transform: uppercase;
}
.ag-table td {
    padding: 11px 14px;
    border-bottom: 1px solid #F1F5F9;
    vertical-align: middle;
}
.ag-row:last-child td { border-bottom: none; }
.ag-row:hover { background: #FAFBFD; }

.ag-mono { font-family: monospace; font-size: 12px; }
.ag-primary { color: #1E3A8A; font-weight: 700; }
.ag-customer-name {
    font-weight: 600;
    font-size: 13px;
    max-width: 180px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.ag-date-cell { font-size: 12px; color: #64748B; white-space: nowrap; }
.ag-pill {
    display: inline-block;
    background: #F1F5F9;
    color: #475569;
    padding: 2px 8px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}
.ag-days-badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}
.ag-bucket-tag {
    display: inline-block;
    background: #EFF6FF;
    color: #1E40AF;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}
.ag-empty {
    text-align: center;
    padding: 52px 24px;
    color: #94A3B8;
}
.ag-empty svg { display: block; margin: 0 auto 10px; opacity: .35; }

.ag-actions-cell {
    display: flex;
    gap: 4px;
    justify-content: center;
    flex-wrap: wrap;
    align-items: center;
}
.act-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 28px;
    padding: 4px 10px;
    border-radius: 7px;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    border: 1px solid transparent;
    text-decoration: none;
    white-space: nowrap;
    transition: .12s ease;
    font-family: inherit;
}
.act-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 10px rgba(15,23,42,.1); }
.act-view  { background: #F8FAFC; color: #1E3A8A; border-color: #CBD5E1; }
.act-edit  { background: #EFF6FF; color: #1E40AF; border-color: #BFDBFE; }

/* ─── Pagination ───────────────────────────────────────────────────────── */
.ag-pagination {
    padding: 12px 16px;
    border-top: 1px solid #F1F5F9;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}
.ag-page-info { font-size: 12px; color: #64748B; }
.ag-page-btns { display: flex; gap: 3px; flex-wrap: wrap; align-items: center; }
.pg-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 30px;
    height: 30px;
    padding: 0 8px;
    border: 1px solid #E2E8F0;
    background: #fff;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 700;
    color: #334155;
    cursor: pointer;
    font-family: inherit;
    transition: all .1s;
    text-decoration: none;
}
.pg-btn:hover:not(.pg-disabled):not(.pg-active) { background: #F8FAFC; border-color: #94A3B8; }
.pg-active   { background: #1E3A8A; color: #fff; border-color: #1E3A8A; }
.pg-disabled { opacity: .4; cursor: not-allowed; pointer-events: none; }
.pg-ellipsis { font-size: 12px; color: #94A3B8; padding: 0 3px; line-height: 30px; }

/* ─── Modals ───────────────────────────────────────────────────────────── */
.modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.5);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    z-index: 1000;
}
.modal-box {
    background: #fff;
    border-radius: 16px;
    width: 100%;
    max-height: 90vh;
    overflow-y: auto;
    padding: 24px;
    box-shadow: 0 20px 60px rgba(0,0,0,.2);
}
.modal-title {
    font-size: 16px;
    font-weight: 800;
    color: #0F172A;
    margin: 0 0 2px;
}
.modal-subtitle {
    font-size: 13px;
    color: #64748B;
    margin: 0;
}
.modal-close-btn {
    background: none;
    border: none;
    cursor: pointer;
    color: #94A3B8;
    padding: 4px;
    border-radius: 6px;
}
.modal-close-btn:hover { color: #475569; background: #F1F5F9; }

/* ─── Form utilities ───────────────────────────────────────────────────── */
.form-group { margin-bottom: 12px; }
.form-label {
    display: block;
    font-size: 11px;
    font-weight: 700;
    color: #475569;
    margin-bottom: 4px;
}
.form-control {
    width: 100%;
    height: 36px;
    padding: 0 10px;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    font-size: 13px;
    color: #0F172A;
    background: #fff;
    outline: none;
    transition: border-color .15s, box-shadow .15s;
    box-sizing: border-box;
}
.form-control:focus {
    border-color: #2563EB;
    box-shadow: 0 0 0 3px rgba(37,99,235,.1);
}
.form-error {
    font-size: 11px;
    color: #DC2626;
    margin-top: 4px;
}

/* ─── Buttons ──────────────────────────────────────────────────────────── */
.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    height: 36px;
    padding: 0 16px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
    transition: all .15s;
    font-family: inherit;
    border: 1px solid transparent;
}
.btn-primary {
    background: #1E3A8A;
    color: #fff;
}
.btn-primary:hover { background: #1E40AF; box-shadow: 0 4px 14px rgba(30,58,138,.3); }
.btn-primary:disabled { opacity: .6; cursor: wait; }

.btn-outline {
    background: #fff;
    color: #334155;
    border-color: #E2E8F0;
}
.btn-outline:hover { background: #F8FAFC; border-color: #94A3B8; }

/* ─── Responsive ───────────────────────────────────────────────────────── */
@media (max-width: 768px) {
    .ag-header         { flex-direction: column; align-items: stretch; }
    .ag-actions        { justify-content: center; }
    .ag-filter-inner   { flex-direction: column; align-items: stretch; }
    .ag-field--search,
    .ag-select         { flex: 1 1 100%; width: 100%; }
    .ag-bucket-grid    { grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); }
}

@keyframes spin { to { transform: rotate(360deg); } }

/* ─── Source tags ──────────────────────────────────────────────────────── */
.ag-source-tag {
    display: inline-block;
    padding: 3px 9px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}
.ag-source-booking { background: #EFF6FF; color: #1E40AF; }
.ag-source-manual  { background: #FFFBEB; color: #92400E; }
.ag-source-import  { background: #F0FDF4; color: #166534; }

/* ─── Delivery tag ─────────────────────────────────────────────────────── */
.ag-delivered-tag {
    display: inline-block;
    background: #F0FDF4;
    color: #166534;
    padding: 3px 9px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}
.ag-not-delivered-tag {
    display: inline-block;
    color: #94A3B8;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}
.act-deliver { background: #F0FDF4; color: #166534; border-color: #BBF7D0; }

/* ─── Party (BP Code / Customer / Pillar / Salesman) search box ───────── */
.ag-party-box {
    background: var(--gray-50);
    border: 1px solid var(--gray-200);
    border-radius: 10px;
    padding: 12px 14px;
}
.ag-party-label {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .4px;
    color: #64748B;
    margin-bottom: 8px;
}
.ag-suggest-list {
    position: absolute;
    top: calc(100% + 4px);
    left: 0;
    right: 0;
    background: #fff;
    border: 1px solid #E2E8F0;
    border-radius: 10px;
    box-shadow: 0 10px 30px rgba(15,23,42,.12);
    max-height: 260px;
    overflow-y: auto;
    z-index: 20;
}
.ag-suggest-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 9px 12px;
    cursor: pointer;
    border-bottom: 1px solid #F1F5F9;
}
.ag-suggest-item:last-child { border-bottom: none; }
.ag-suggest-item:hover { background: #F8FAFC; }
.ag-suggest-badge {
    flex-shrink: 0;
    font-size: 9.5px;
    font-weight: 700;
    text-transform: uppercase;
    padding: 3px 7px;
    border-radius: 6px;
    white-space: nowrap;
}
.ag-suggest-booking { background: #EFF6FF; color: #1E40AF; }
.ag-suggest-customer { background: #FFFBEB; color: #92400E; }
.ag-suggest-title { font-size: 13px; font-weight: 700; color: #0F172A; }
.ag-suggest-sub { font-size: 11.5px; color: #64748B; }
.ag-party-locked {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
}
.ag-party-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 8px 16px;
    font-size: 13px;
    flex: 1;
}
.ag-party-k { display: block; color: #94A3B8; font-size: 10.5px; text-transform: uppercase; letter-spacing: .3px; }
.ag-party-change {
    flex-shrink: 0;
    background: #fff;
    border: 1px solid #E2E8F0;
    color: #1E40AF;
    font-size: 11px;
    font-weight: 700;
    padding: 5px 10px;
    border-radius: 7px;
    cursor: pointer;
}
.ag-party-change:hover { background: #F8FAFC; }
@media (max-width: 640px) {
    .ag-party-grid { grid-template-columns: repeat(2, 1fr); }
}

/* ─── Live age ticker ──────────────────────────────────────────────────── */
.ag-live-age { cursor: default; }
.ag-live-age-detail { font-size: 15px; }

/* ─── Confirm modal ────────────────────────────────────────────────────── */
.ag-confirm-box { max-width: 380px; text-align: center; }
.ag-confirm-icon {
    width: 48px; height: 48px; border-radius: 50%;
    background: #F0FDF4; color: #16A34A;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 14px;
}
.ag-confirm-icon-retag { background: #FFFBEB; color: #92400E; }
.ag-confirm-title { font-size: 16px; font-weight: 800; color: #0F172A; margin-bottom: 8px; }
.ag-confirm-body { font-size: 13px; color: #475569; line-height: 1.5; margin-bottom: 20px; }
.ag-confirm-actions { display: flex; gap: 10px; justify-content: center; }
.ag-confirm-actions .btn { flex: 1; }

/* ─── Locked field styling ─────────────────────────────────────────────── */
.ag-locked-badge {
    display: inline-block; margin-left: 6px; font-size: 9px; font-weight: 700;
    text-transform: uppercase; letter-spacing: .3px; color: #94A3B8;
    background: #F1F5F9; padding: 1px 6px; border-radius: 4px; vertical-align: middle;
}
.ag-field-hint { font-size: 10.5px; color: #94A3B8; margin-top: 3px; }
.form-control:disabled { background: #F8FAFC; color: #94A3B8; cursor: not-allowed; }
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
</script><?php /**PATH C:\Users\joshua.rolloque\Downloads\STAR_SYSTEM_updated_delivery\resources\views/livewire/aging/aging-list.blade.php ENDPATH**/ ?>