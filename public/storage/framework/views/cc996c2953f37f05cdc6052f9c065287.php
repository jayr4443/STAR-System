<div class="history-page">

    
    <div class="hk-header">
        <div>
            <h1 class="hk-title">History</h1>
            <p class="hk-sub">Completed transactions, deleted transactions, and audit logs</p>
        </div>
    </div>

    
    <?php
if (! isset($_instance)) {
    $html = \Livewire\Livewire::mount('a-i.ai-history-summariser', ['dateFrom' => $dateFrom, 'dateTo' => $dateTo, 'tab' => $tab])->html();
} elseif ($_instance->childHasBeenRendered('l2872039970-0')) {
    $componentId = $_instance->getRenderedChildComponentId('l2872039970-0');
    $componentTag = $_instance->getRenderedChildComponentTagName('l2872039970-0');
    $html = \Livewire\Livewire::dummyMount($componentId, $componentTag);
    $_instance->preserveRenderedChild('l2872039970-0');
} else {
    $response = \Livewire\Livewire::mount('a-i.ai-history-summariser', ['dateFrom' => $dateFrom, 'dateTo' => $dateTo, 'tab' => $tab]);
    $html = $response->html();
    $_instance->logRenderedChild('l2872039970-0', $response->id(), \Livewire\Livewire::getRootElementTagName($html));
}
echo $html;
?>

    
    <div class="hk-filters">
        <div class="hk-filter-inner">

                
                <div class="hk-tabs">
                    <button wire:click="setTab('completed')" class="hk-tab <?php echo e($tab === 'completed' ? 'hk-tab-active' : ''); ?>">
                        Completed
                    </button>
                    <button wire:click="setTab('deleted')" class="hk-tab <?php echo e($tab === 'deleted' ? 'hk-tab-active' : ''); ?>">
                        Voided
                    </button>
                    <button wire:click="setTab('audit')" class="hk-tab <?php echo e($tab === 'audit' ? 'hk-tab-active' : ''); ?>">
                        Audit Logs
                    </button>
                </div>

                
                <div class="hk-field hk-field--search">
                    <svg class="hk-field-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z"/>
                    </svg>
                    <input wire:model.debounce.800ms="search" type="text" placeholder="Search SO, DO, customer, action, remarks…" class="hk-input">
                </div>

            

                <div class="hk-daterange">
                    <input wire:model.debounce.800ms="dateFrom" value="<?php echo e($dateFrom); ?>" type="date" max="<?php echo e(now()->toDateString()); ?>" class="hk-date" title="From date">
                    <span class="hk-date-sep">→</span>
                    <input wire:model.debounce.800ms="dateTo" value="<?php echo e($dateTo); ?>" type="date" max="<?php echo e(now()->toDateString()); ?>" class="hk-date" title="To date">
                </div>

                
                <select wire:model="perPage" class="hk-select hk-select--rows">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>

            
            <!-- <div class="hk-filter-actions">
                <label class="form-label" style="font-size:11px;margin-bottom:4px;visibility:hidden;">ACTIONS</label>
                <div style="display:flex;gap:8px;">
                    <button wire:click="clearFilters" class="btn btn-outline" style="font-size:12px;padding:7px 14px;">
                        Clear
                    </button>
                    <button wire:click="exportExcel" wire:loading.attr="disabled" class="hk-export-btn" title="Export to Excel">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/>
                        </svg>
                        Export
                    </button>
                </div>
            </div> -->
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

    
    <?php if($tab === 'completed'): ?>
        <div class="hk-table-card">
            <div class="hk-table-wrap">
                <table class="hk-table">
                    <thead>
                        <tr>
                            <th class="sortable" wire:click="sortBy('so_number')">
                                SO # <?php if($sortField === 'so_number'): ?><span class="sort-arrow"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                            </th>
                            <th class="sortable" wire:click="sortBy('do_number')">
                                DO # <?php if($sortField === 'do_number'): ?><span class="sort-arrow"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                            </th>
                            <th class="sortable" wire:click="sortBy('sold_to_name')">
                                Sold To <?php if($sortField === 'sold_to_name'): ?><span class="sort-arrow"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                            </th>
                            <th class="sortable" wire:click="sortBy('items_count')" style="text-align:center;">
                                Items <?php if($sortField === 'items_count'): ?><span class="sort-arrow"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                            </th>
                            <th class="sortable" wire:click="sortBy('transaction_date')">
                                Completed <?php if($sortField === 'transaction_date'): ?><span class="sort-arrow"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                            </th>
                            <th style="text-align:center; min-width:120px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $completed; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $booking): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr class="hk-row" wire:key="completed-<?php echo e($booking->id); ?>">
                                <td><span class="hk-mono hk-so"><?php echo e($booking->so_number); ?></span></td>
                                <td><span class="hk-mono hk-muted"><?php echo e($booking->do_number ?? '—'); ?></span></td>
                                <td>
                                    <div class="hk-sold-name" title="<?php echo e($booking->sold_to_name ?? $booking->sold_to ?? '—'); ?>">
                                        <?php echo e($booking->sold_to_name ?? $booking->sold_to ?? '—'); ?>

                                    </div>
                                    <?php if($booking->sold_to_name && $booking->sold_to): ?>
                                        <div class="hk-sold-code"><?php echo e($booking->sold_to); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align:center;">
                                    <span class="hk-pill"><?php echo e($booking->items_count); ?></span>
                                </td>
                                <td class="hk-date-cell"><?php echo e(optional($booking->updated_at)->format('M d, Y h:i A')); ?></td>
                                <td>
                                    <div class="hk-actions">
                                        <button type="button" wire:click="viewBooking(<?php echo e($booking->id); ?>)" class="act-btn act-view">View</button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr>
                                <td colspan="6" class="hk-empty">No completed transactions found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <!-- {-- Pagination --} -->
        <?php if($completed->hasPages()): ?>
        <div style="padding:10px 16px;border-top:0.5px solid var(--gray-100);background:#fff;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <div style="font-size:11px;color:var(--gray-400);">
                Showing <?php echo e($completed->firstItem()); ?>–<?php echo e($completed->lastItem()); ?> of <?php echo e($completed->total()); ?> result<?php echo e($completed->total() > 1 ? 's' : ''); ?>

            </div>
            <div style="display:flex;align-items:center;gap:6px;">
                <button type="button" wire:click="previousPage('completedPage')" wire:loading.attr="disabled" <?php if($completed->onFirstPage()): echo 'disabled'; endif; ?>
                    style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:<?php echo e($completed->onFirstPage() ? 'var(--gray-50)' : '#fff'); ?>;color:<?php echo e($completed->onFirstPage() ? 'var(--gray-300)' : 'var(--gray-600)'); ?>;font-size:11px;font-weight:500;cursor:<?php echo e($completed->onFirstPage() ? 'not-allowed' : 'pointer'); ?>;">
                    Prev
                </button>

                <?php for($page = 1; $page <= $completed->lastPage(); $page++): ?>
                    <?php if($page === 1 || $page === $completed->lastPage() || abs($page - $completed->currentPage()) <= 1): ?>
                        <button type="button" wire:click="gotoPage(<?php echo e($page); ?>, 'completedPage')" wire:loading.attr="disabled"
                            style="min-width:28px;padding:5px 8px;border:0.5px solid <?php echo e($page === $completed->currentPage() ? 'var(--primary)' : 'var(--gray-200)'); ?>;border-radius:6px;background:<?php echo e($page === $completed->currentPage() ? 'var(--primary)' : '#fff'); ?>;color:<?php echo e($page === $completed->currentPage() ? '#fff' : 'var(--gray-600)'); ?>;font-size:11px;font-weight:500;cursor:pointer;">
                            <?php echo e($page); ?>

                        </button>
                    <?php elseif($page === 2 || $page === $completed->lastPage() - 1): ?>
                        <span style="font-size:11px;color:var(--gray-300);padding:0 2px;">…</span>
                    <?php endif; ?>
                <?php endfor; ?>

                <button type="button" wire:click="nextPage('completedPage')" wire:loading.attr="disabled" <?php if(!$completed->hasMorePages()): echo 'disabled'; endif; ?>
                    style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:<?php echo e(!$completed->hasMorePages() ? 'var(--gray-50)' : '#fff'); ?>;color:<?php echo e(!$completed->hasMorePages() ? 'var(--gray-300)' : 'var(--gray-600)'); ?>;font-size:11px;font-weight:500;cursor:<?php echo e(!$completed->hasMorePages() ? 'not-allowed' : 'pointer'); ?>;">
                    Next
                </button>
            </div>
        </div>
        <?php endif; ?>
        </div>

    
    <?php elseif($tab === 'deleted'): ?>
        <div class="hk-table-card">
            <div class="hk-table-wrap">
                <table class="hk-table">
                    <thead>
                        <tr>
                            <th class="sortable" wire:click="sortBy('so_number')">
                                SO # <?php if($sortField === 'so_number'): ?><span class="sort-arrow"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                            </th>
                            <th class="sortable" wire:click="sortBy('do_number')">
                                DO # <?php if($sortField === 'do_number'): ?><span class="sort-arrow"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                            </th>
                            <th class="sortable" wire:click="sortBy('sold_to_name')">
                                Sold To <?php if($sortField === 'sold_to_name'): ?><span class="sort-arrow"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                            </th>
                            <th class="sortable" wire:click="sortBy('status')">
                                Status Before Delete <?php if($sortField === 'status'): ?><span class="sort-arrow"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                            </th>
                            <th class="sortable" wire:click="sortBy('transaction_date')">
                                Deleted At <?php if($sortField === 'transaction_date'): ?><span class="sort-arrow"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                            </th>
                            <th style="text-align:center; min-width:120px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $deleted; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $booking): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr class="hk-row" wire:key="deleted-<?php echo e($booking->id); ?>">
                                <td><span class="hk-mono hk-so"><?php echo e($booking->so_number); ?></span></td>
                                <td><span class="hk-mono hk-muted"><?php echo e($booking->do_number ?? '—'); ?></span></td>
                                <td>
                                    <div class="hk-sold-name" title="<?php echo e($booking->sold_to_name ?? $booking->sold_to ?? '—'); ?>">
                                        <?php echo e($booking->sold_to_name ?? $booking->sold_to ?? '—'); ?>

                                    </div>
                                </td>
                                <td style="text-transform:capitalize;"><?php echo e(str_replace('_', ' ', $booking->status ?? '—')); ?></td>
                                <td class="hk-date-cell"><?php echo e(optional($booking->deleted_at)->format('M d, Y h:i A')); ?></td>
                                <td>
                                    <div class="hk-actions">
                                        <?php if(!empty($booking->booking_id)): ?>
                                            <button type="button" wire:click="viewBooking(<?php echo e($booking->booking_id); ?>)" class="act-btn act-view">View</button>
                                        <?php else: ?>
                                            <span class="hk-muted">—</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr>
                                <td colspan="5" class="hk-empty">No deleted transactions found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <!-- {-- Pagination --} -->
        <?php if($deleted->hasPages()): ?>
        <div style="padding:10px 16px;border-top:0.5px solid var(--gray-100);background:#fff;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <div style="font-size:11px;color:var(--gray-400);">
                Showing <?php echo e($deleted->firstItem()); ?>–<?php echo e($deleted->lastItem()); ?> of <?php echo e($deleted->total()); ?> result<?php echo e($deleted->total() > 1 ? 's' : ''); ?>

            </div>
            <div style="display:flex;align-items:center;gap:6px;">
                <button type="button" wire:click="previousPage('deletedPage')" wire:loading.attr="disabled" <?php if($deleted->onFirstPage()): echo 'disabled'; endif; ?>
                    style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:<?php echo e($deleted->onFirstPage() ? 'var(--gray-50)' : '#fff'); ?>;color:<?php echo e($deleted->onFirstPage() ? 'var(--gray-300)' : 'var(--gray-600)'); ?>;font-size:11px;font-weight:500;cursor:<?php echo e($deleted->onFirstPage() ? 'not-allowed' : 'pointer'); ?>;">
                    Prev
                </button>

                <?php for($page = 1; $page <= $deleted->lastPage(); $page++): ?>
                    <?php if($page === 1 || $page === $deleted->lastPage() || abs($page - $deleted->currentPage()) <= 1): ?>
                        <button type="button" wire:click="gotoPage(<?php echo e($page); ?>, 'deletedPage')" wire:loading.attr="disabled"
                            style="min-width:28px;padding:5px 8px;border:0.5px solid <?php echo e($page === $deleted->currentPage() ? 'var(--primary)' : 'var(--gray-200)'); ?>;border-radius:6px;background:<?php echo e($page === $deleted->currentPage() ? 'var(--primary)' : '#fff'); ?>;color:<?php echo e($page === $deleted->currentPage() ? '#fff' : 'var(--gray-600)'); ?>;font-size:11px;font-weight:500;cursor:pointer;">
                            <?php echo e($page); ?>

                        </button>
                    <?php elseif($page === 2 || $page === $deleted->lastPage() - 1): ?>
                        <span style="font-size:11px;color:var(--gray-300);padding:0 2px;">…</span>
                    <?php endif; ?>
                <?php endfor; ?>

                <button type="button" wire:click="nextPage('deletedPage')" wire:loading.attr="disabled" <?php if(!$deleted->hasMorePages()): echo 'disabled'; endif; ?>
                    style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:<?php echo e(!$deleted->hasMorePages() ? 'var(--gray-50)' : '#fff'); ?>;color:<?php echo e(!$deleted->hasMorePages() ? 'var(--gray-300)' : 'var(--gray-600)'); ?>;font-size:11px;font-weight:500;cursor:<?php echo e(!$deleted->hasMorePages() ? 'not-allowed' : 'pointer'); ?>;">
                    Next
                </button>
            </div>
        </div>
        <?php endif; ?>
        </div>

    
    <?php else: ?>
        <div class="hk-table-card">
            <div class="hk-table-wrap">
                <table class="hk-table hk-table--audit">
                    <thead>
                        <tr>
                            <th class="sortable" wire:click="sortBy('transaction_date')">
                                Date/Time <?php if($sortField === 'transaction_date'): ?><span class="sort-arrow"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                            </th>
                            <th class="sortable" wire:click="sortBy('module')">
                                Module <?php if($sortField === 'module'): ?><span class="sort-arrow"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                            </th>
                            <th class="sortable" wire:click="sortBy('action')">
                                Action <?php if($sortField === 'action'): ?><span class="sort-arrow"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                            </th>
                            <th class="sortable" wire:click="sortBy('so_number')">
                                SO / DO <?php if($sortField === 'so_number'): ?><span class="sort-arrow"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                            </th>
                            <th class="sortable" wire:click="sortBy('user_name')">
                                User <?php if($sortField === 'user_name'): ?><span class="sort-arrow"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                            </th>
                            <th>Description / Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $logs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <?php $badge = \App\Services\AuditLog::badgeStyle($log->action); ?>
                            <tr class="hk-row" wire:key="log-<?php echo e($log->id); ?>">
                                <td class="hk-date-cell"><?php echo e(\Carbon\Carbon::parse($log->created_at)->format('M d, Y h:i A')); ?></td>
                                <td style="text-transform:capitalize;"><?php echo e($log->module); ?></td>
                                <td>
                                    <span style="background:<?php echo e($badge['bg']); ?>;color:<?php echo e($badge['color']); ?>;padding:4px 9px;border-radius:5px;font-size:11px;font-weight:700;">
                                        <?php echo e(\App\Services\AuditLog::label($log->action)); ?>

                                    </span>
                                </td>
                                <td>
                                    <span class="hk-mono hk-so"><?php echo e($log->so_number ?? '—'); ?></span>
                                    <br>
                                    <span class="hk-mono hk-muted"><?php echo e($log->do_number ?? ''); ?></span>
                                </td>
                                <td><?php echo e($log->user_name ?? 'System'); ?></td>
                                <td class="hk-desc">
                                    <?php echo e($log->description); ?>

                                    <?php if($log->remarks): ?>
                                        <br><strong>Remarks:</strong> <?php echo e($log->remarks); ?>

                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr>
                                <td colspan="6" class="hk-empty">No audit logs found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <!-- {-- Pagination --} -->
        <?php if($logs->hasPages()): ?>
        <div style="padding:10px 16px;border-top:0.5px solid var(--gray-100);background:#fff;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <div style="font-size:11px;color:var(--gray-400);">
                Showing <?php echo e($logs->firstItem()); ?>–<?php echo e($logs->lastItem()); ?> of <?php echo e($logs->total()); ?> result<?php echo e($logs->total() > 1 ? 's' : ''); ?>

            </div>
            <div style="display:flex;align-items:center;gap:6px;">
                <button type="button" wire:click="previousPage('logsPage')" wire:loading.attr="disabled" <?php if($logs->onFirstPage()): echo 'disabled'; endif; ?>
                    style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:<?php echo e($logs->onFirstPage() ? 'var(--gray-50)' : '#fff'); ?>;color:<?php echo e($logs->onFirstPage() ? 'var(--gray-300)' : 'var(--gray-600)'); ?>;font-size:11px;font-weight:500;cursor:<?php echo e($logs->onFirstPage() ? 'not-allowed' : 'pointer'); ?>;">
                    Prev
                </button>

                <?php for($page = 1; $page <= $logs->lastPage(); $page++): ?>
                    <?php if($page === 1 || $page === $logs->lastPage() || abs($page - $logs->currentPage()) <= 1): ?>
                        <button type="button" wire:click="gotoPage(<?php echo e($page); ?>, 'logsPage')" wire:loading.attr="disabled"
                            style="min-width:28px;padding:5px 8px;border:0.5px solid <?php echo e($page === $logs->currentPage() ? 'var(--primary)' : 'var(--gray-200)'); ?>;border-radius:6px;background:<?php echo e($page === $logs->currentPage() ? 'var(--primary)' : '#fff'); ?>;color:<?php echo e($page === $logs->currentPage() ? '#fff' : 'var(--gray-600)'); ?>;font-size:11px;font-weight:500;cursor:pointer;">
                            <?php echo e($page); ?>

                        </button>
                    <?php elseif($page === 2 || $page === $logs->lastPage() - 1): ?>
                        <span style="font-size:11px;color:var(--gray-300);padding:0 2px;">…</span>
                    <?php endif; ?>
                <?php endfor; ?>

                <button type="button" wire:click="nextPage('logsPage')" wire:loading.attr="disabled" <?php if(!$logs->hasMorePages()): echo 'disabled'; endif; ?>
                    style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:<?php echo e(!$logs->hasMorePages() ? 'var(--gray-50)' : '#fff'); ?>;color:<?php echo e(!$logs->hasMorePages() ? 'var(--gray-300)' : 'var(--gray-600)'); ?>;font-size:11px;font-weight:500;cursor:<?php echo e(!$logs->hasMorePages() ? 'not-allowed' : 'pointer'); ?>;">
                    Next
                </button>
            </div>
        </div>
        <?php endif; ?>
        </div>
    <?php endif; ?>


    
    <?php if($viewBooking): ?>
    <div class="modal-backdrop" wire:click.self="closeView">
        <div class="modal-box modal-box-large">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:18px;">
                <div>
                    <div class="modal-title">Booking Details</div>
                    <div class="modal-subtitle">
                        SO <?php echo e($viewBooking->so_number); ?> · DO <?php echo e($viewBooking->do_number ?? '—'); ?>

                    </div>
                </div>
            </div>

            <div style="background:#EFF6FF;border:1px solid #BFDBFE;border-radius:10px;padding:12px 14px;margin-bottom:16px;font-size:12.5px;color:#1E40AF;">
                📄 Completed booking transaction
                <?php if($viewBooking->updated_at): ?>
                    · Completed <?php echo e(\Carbon\Carbon::parse($viewBooking->updated_at)->format('M d, Y h:i A')); ?>

                <?php endif; ?>
            </div>

            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px 16px;font-size:13px;margin-bottom:16px;">
                <div><span style="color:var(--gray-400);">SO Number</span><br><strong><?php echo e($viewBooking->so_number); ?></strong></div>
                <div><span style="color:var(--gray-400);">DO Number</span><br><strong><?php echo e($viewBooking->do_number ?? '—'); ?></strong></div>
                <div><span style="color:var(--gray-400);">Status</span><br><strong style="text-transform:capitalize;"><?php echo e(str_replace('_', ' ', $viewBooking->status ?? '—')); ?></strong></div>
                <div><span style="color:var(--gray-400);">Items</span><br><strong><?php echo e($viewBooking->item_count ?? $viewBooking->items->count()); ?></strong></div>

                <div style="grid-column:span 2;"><span style="color:var(--gray-400);">Sold To</span><br><strong><?php echo e($viewBooking->sold_to_name ?? $viewBooking->sold_to ?? '—'); ?></strong></div>
                <div><span style="color:var(--gray-400);">Sold To Code</span><br><strong><?php echo e($viewBooking->sold_to ?? '—'); ?></strong></div>
                <div><span style="color:var(--gray-400);">Ship To</span><br><strong><?php echo e($viewBooking->ship_to_name ?? $viewBooking->ship_to ?? '—'); ?></strong></div>

                <div style="grid-column:span 4;"><span style="color:var(--gray-400);">Notes</span><br><strong><?php echo e($viewBooking->notes ?? '—'); ?></strong></div>
            </div>

            <div style="background:var(--gray-50);border:1px solid var(--gray-200);border-radius:8px;padding:14px;margin-bottom:16px;">
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--gray-400);margin-bottom:10px;">
                    Items
                </div>

                <div style="overflow-x:auto;">
                    <table class="modal-items-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Material Code</th>
                                <th>Description</th>
                                <th>UOM</th>
                                <th style="text-align:right;">Qty</th>
                                <th style="text-align:right;">Unit Price</th>
                                <th style="text-align:right;">Discount %</th>
                                <th style="text-align:right;">Net Price</th>
                                <th style="text-align:right;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $viewBooking->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <tr>
                                    <td><?php echo e($item->item_number); ?></td>
                                    <td class="hk-mono"><?php echo e($item->product?->material_code ?? '—'); ?></td>
                                    <td><?php echo e($item->product?->material_description ?? '—'); ?></td>
                                    <td><?php echo e($item->product?->unit_of_measure ?? 'PC'); ?></td>
                                    <td style="text-align:right;"><?php echo e(number_format($item->quantity, 0)); ?></td>
                                    <td style="text-align:right;">₱<?php echo e(number_format($item->unit_price ?? 0, 2)); ?></td>
                                    <td style="text-align:right;"><?php echo e(number_format($item->combined_disc_pct ?? 0, 2)); ?>%</td>
                                    <td style="text-align:right;">₱<?php echo e(number_format($item->net_price ?? $item->unit_price ?? 0, 2)); ?></td>
                                    <td style="text-align:right;font-weight:700;">₱<?php echo e(number_format($item->total_amount ?? 0, 2)); ?></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr><td colspan="9" class="hk-empty">No items found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div style="display:flex;gap:10px;margin-top:16px;justify-content:flex-end;">
                <button class="btn btn-outline" wire:click="closeView">Close</button>
            </div>
        </div>
    </div>
    <?php endif; ?>

</div>

<?php if (! $__env->hasRenderedOnce('1ec006c5-f517-4817-91ba-0fc2a03a14a6')): $__env->markAsRenderedOnce('1ec006c5-f517-4817-91ba-0fc2a03a14a6'); ?>
<?php $__env->startPush('styles'); ?>
    
    <?php echo app('Illuminate\Foundation\Vite')('resources/css/pages/history-list.css'); ?>
<?php $__env->stopPush(); ?>
<?php endif; ?><?php /**PATH C:\xampp\htdocs\STAR_SYSTEM_updated_delivery\resources\views/livewire/history/history-list.blade.php ENDPATH**/ ?>