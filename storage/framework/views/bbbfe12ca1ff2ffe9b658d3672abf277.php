<div>
    
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
        <div>
            <h1 style="font-size:20px;font-weight:800;color:var(--gray-800);">Document Generation</h1>
            <p style="color:var(--gray-400);font-size:13px;margin-top:2px;">Step 5 — Generate & Print SO / DR Documents</p>
        </div>
    </div>

   
    <?php if($readyBookings->count() > 0): ?>
    <div class="card" style="margin-bottom:24px;border-color:rgba(167,139,250,0.3);">
        <div class="ready-doc-header">
            ⚡ Ready for Document Generation (<?php echo e($readyBookings->total() ?? $readyBookings->count()); ?>)
        </div>

        <div class="ready-doc-toolbar">
            <input
                wire:model.debounce.300ms="readySearch"
                type="text"
                class="form-control ready-search"
                placeholder="Search SO or DO to generate docs..."
            >

            <select wire:model="readyPerPage" class="form-control ready-rows">
                <option value="10">10 rows</option>
                <option value="25">25 rows</option>
                <option value="50">50 rows</option>
                <option value="100">100 rows</option>
            </select>
        </div>

        <div class="ready-doc-list">
            <?php $__currentLoopData = $readyBookings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="ready-doc-card">
                    <div class="ready-doc-info">
                        <div class="ready-doc-field">
                            <span>SO Number</span>
                            <strong class="so"><?php echo e($b->so_number); ?></strong>
                        </div>

                        <div class="ready-doc-field">
                            <span>DO Number</span>
                            <strong><?php echo e($b->do_number ?? '—'); ?></strong>
                        </div>

                        <div class="ready-doc-field">
                            <span>Sold To</span>
                            <strong><?php echo e($b->sold_to); ?></strong>
                        </div>

                        <div class="ready-doc-field">
                            <span>Items</span>
                            <strong><?php echo e($b->items->count()); ?></strong>
                        </div>

                        <div class="ready-doc-field">
                            <span>Total Amount</span>
                            <strong>₱<?php echo e(number_format($b->items->sum('total_amount'), 2)); ?></strong>
                        </div>
                    </div>

                    <div class="ready-doc-actions">
                        <?php if($poaIdsBySoNumber->has($b->so_number)): ?>
                            <a href="<?php echo e(route('poa.print', $poaIdsBySoNumber->get($b->so_number))); ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm ready-poa-btn">
                                Print POA
                            </a>
                        <?php endif; ?>

                        <button wire:click="generateDocuments(<?php echo e($b->id); ?>)" class="btn btn-primary btn-sm ready-generate-btn">
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            Generate Docs
                        </button>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>

        <?php if($readyBookings->hasPages()): ?>
            <div class="ready-doc-pagination">
                <?php echo e($readyBookings->links()); ?>

            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    
    <div class="card mb-4" style="padding:14px 16px;">
        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
            <div style="flex:1;min-width:200px;">
                <label class="form-label" style="font-size:11px;margin-bottom:4px;">SEARCH</label>
                <div style="position:relative;">
                    <svg style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--gray-400);" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/></svg>
                    <input wire:model.debounce.300ms="search" type="text" placeholder="Search document #, DO #, DR #..." class="form-control" style="padding-left:32px;">
                </div>
            </div>
            <div style="min-width:150px;">
                <label class="form-label" style="font-size:11px;margin-bottom:4px;">TYPE</label>
                <select wire:model="filterType" class="form-control">
                    <option value="">All Types</option>
                    <option value="deliverable">Sales Order (SO)</option>
                    <option value="dr_document">Delivery Receipt (DR)</option>
                </select>
            </div>
            <!-- <div style="min-width:150px;">
                <label class="form-label" style="font-size:11px;margin-bottom:4px;">STATUS</label>
                <select wire:model="filterStatus" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="generated">Generated</option>
                    <option value="printed">Printed</option>
                    <option value="exported">Exported</option>
                    <option value="completed">Completed</option>
                </select>
            </div> -->
            <div style="min-width:230px;">
                <label class="form-label" style="font-size:11px;margin-bottom:4px;">DATE RANGE</label>
                    <div class="hk-daterange">
                        <input wire:model.debounce.300ms="dateFrom" type="date" max="<?php echo e(now()->toDateString()); ?>" class="hk-date" title="From date">
                        <span class="hk-date-sep">→</span>
                        <input wire:model.debounce.300ms="dateTo" type="date" max="<?php echo e(now()->toDateString()); ?>" class="hk-date" title="To date">
                    </div>
            </div>
            <div style="min-width:100px;">
                <label class="form-label" style="font-size:11px;margin-bottom:4px;">ROWS</label>
                <select wire:model="perPage" class="form-control">
                    <option value="10">10 rows</option>
                    <option value="25">25 rows</option>
                    <option value="50">50 rows</option>
                    <option value="100">100 rows</option>
                </select>
            </div>
            <div style="display:flex;gap:8px;">
                <button wire:click="clearFilters" class="btn btn-outline" style="font-size:12px;padding:7px 14px;">
                    Clear
                </button>
                <!-- <button wire:click="exportExcel" wire:loading.attr="disabled" class="btn btn-outline" style="font-size:12px;padding:7px 14px;display:inline-flex;align-items:center;gap:6px;" title="Export to Excel">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="13" height="13">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/>
                    </svg>
                    Export
                </button> -->
                <button wire:click="exportExcel" wire:loading.attr="disabled" class="hk-export-btn" title="Export to Excel">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/>
                </svg>
                Export
                </button>
            </div>
        </div>
    </div>

    
    <div class="card" style="padding:0;overflow:hidden;">
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:13px; min-width:900px;">
                <thead>
                    <tr style="background:var(--gray-50);border-bottom:1px solid var(--gray-200);">
                        <th class="sortable" wire:click="sortBy('document_number')" style="padding:12px 16px;text-align:left;font-size:12px;font-weight:700;color:var(--gray-600);cursor:pointer;">
                            Document #
                            <?php if($sortField === 'document_number'): ?>
                                <span style="color:var(--primary);"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('type')" style="padding:12px 16px;text-align:left;font-size:12px;font-weight:700;color:var(--gray-600);cursor:pointer;">
                            Type
                            <?php if($sortField === 'type'): ?>
                                <span style="color:var(--primary);"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('so_number')" style="padding:12px 16px;text-align:left;font-size:12px;font-weight:700;color:var(--gray-600);cursor:pointer;">
                            STAR DR #
                            <?php if($sortField === 'so_number'): ?>
                                <span style="color:var(--primary);"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('do_number')" style="padding:12px 16px;text-align:left;font-size:12px;font-weight:700;color:var(--gray-600);cursor:pointer;">
                            SO Number
                            <?php if($sortField === 'do_number'): ?>
                                <span style="color:var(--primary);"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th style="padding:12px 16px;text-align:left;font-size:12px;font-weight:700;color:var(--gray-600);">Sold To</th>
                        <th style="padding:12px 16px;text-align:right;font-size:12px;font-weight:700;color:var(--gray-600);">Total Amount</th>
                        <th class="sortable" wire:click="sortBy('status')" style="padding:12px 16px;text-align:left;font-size:12px;font-weight:700;color:var(--gray-600);cursor:pointer;">
                            Status
                            <?php if($sortField === 'status'): ?>
                                <span style="color:var(--primary);"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('created_at')" style="padding:12px 16px;text-align:left;font-size:12px;font-weight:700;color:var(--gray-600);cursor:pointer;white-space:nowrap;">
                            Created
                            <?php if($sortField === 'created_at'): ?>
                                <span style="color:var(--primary);"><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th style="padding:12px 16px;text-align:center;font-size:12px;font-weight:700;color:var(--gray-600);">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $documents; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $doc): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr style="border-bottom:1px solid var(--gray-100);transition:background .1s;" onmouseover="this.style.background='var(--gray-50)'" onmouseout="this.style.background=''">
                        <td style="padding:12px 16px;font-weight:700;font-family:monospace;font-size:13px;color:var(--primary);"><?php echo e($doc->document_number); ?></td>
                        <td style="padding:12px 16px;">
                            <span style="background:<?php echo e($doc->type === 'deliverable' ? '#EFF6FF' : '#F0FDF4'); ?>;color:<?php echo e($doc->type === 'deliverable' ? '#1E40AF' : '#166534'); ?>;padding:4px 10px;border-radius:4px;font-size:11px;font-weight:600;">
                                <?php echo e($doc->type === 'deliverable' ? 'SO' : 'DR'); ?>

                            </span>
                        </td>
                        <td style="padding:12px 16px;font-family:monospace;font-size:12px;color:#F59E0B;"><?php echo e($doc->so_number); ?></td>
                        <td style="padding:12px 16px;font-family:monospace;font-size:12px;color:var(--gray-600);"><?php echo e($doc->do_number ?? '—'); ?></td>
                        <td style="padding:12px 16px;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?php echo e($doc->sold_to); ?>"><?php echo e($doc->sold_to); ?></td>
                        <td style="padding:12px 16px;text-align:right;font-weight:700;">₱<?php echo e(number_format($doc->total_amount, 2)); ?></td>
                        <td style="padding:12px 16px;">
                            <?php
                                $statusStyles = [
                                    'generated' => ['bg' => '#FFFBEB', 'color' => '#92400E'],
                                    'printed' => ['bg' => '#EFF6FF', 'color' => '#1E40AF'],
                                    'exported' => ['bg' => '#F0FDF4', 'color' => '#166534'],
                                    'completed' => ['bg' => '#F0FDF4', 'color' => '#166534'],
                                ];
                                $ss = $statusStyles[$doc->status] ?? ['bg' => '#F1F5F9', 'color' => '#475569'];
                            ?>
                            <span style="background:<?php echo e($ss['bg']); ?>;color:<?php echo e($ss['color']); ?>;padding:4px 10px;border-radius:4px;font-size:11px;font-weight:600;text-transform:capitalize;"><?php echo e($doc->status); ?></span>
                        </td>
                        <td style="padding:12px 16px;">
                            <div style="display:flex;gap:6px;justify-content:center;flex-wrap:wrap;">

                                <?php if($doc->type === 'dr_document'): ?>
                                    
                                    <?php if($doc->picklist_id): ?>
                                        <a href="<?php echo e(route('picklists.print', $doc->picklist_id)); ?>" target="_blank"
                                        style="background:#F59E0B;color:#111;border:1px solid #F59E0B;padding:4px 12px;border-radius:6px;font-size:12px;font-weight:700;text-decoration:none;display:inline-flex;align-items:center;gap:4px;">
                                            🖨 Print DR
                                        </a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    
                                    <a href="<?php echo e(route('picklists.print.booking', $doc->booking_id)); ?>"
                                    target="_blank"
                                    class="act-btn act-print">
                                        🖨 Print SO
                                    </a>
                                <?php endif; ?>

                                <?php if($poaIdsBySoNumber->has($doc->so_number)): ?>
                                    <a href="<?php echo e(route('poa.print', $poaIdsBySoNumber->get($doc->so_number))); ?>"
                                    target="_blank"
                                    rel="noopener"
                                    class="act-btn act-poa">
                                        Print POA
                                    </a>
                                <?php endif; ?>

                                
                                <?php if($doc->status === 'printed'): ?>
                                    <span style="color:#10B981;font-size:11px;font-weight:600;">
                                        ✓ Printed
                                    </span>
                                <?php endif; ?>

                            </div>
                        </td>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="9" style="text-align:center;padding:48px;color:var(--gray-400);">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="48" height="48" style="margin:0 auto 12px;display:block;opacity:.3;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            No documents found.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- {-- Pagination --} -->
        <?php if($documents->hasPages()): ?>
        <div style="padding:10px 16px;border-top:0.5px solid var(--gray-100);background:#fff;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <div style="font-size:11px;color:var(--gray-400);">
                Showing <?php echo e($documents->firstItem()); ?>–<?php echo e($documents->lastItem()); ?> of <?php echo e($documents->total()); ?> result<?php echo e($documents->total() > 1 ? 's' : ''); ?>

            </div>
            <div style="display:flex;align-items:center;gap:6px;">
                <button type="button" wire:click="previousPage" wire:loading.attr="disabled" <?php if($documents->onFirstPage()): echo 'disabled'; endif; ?>
                    style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:<?php echo e($documents->onFirstPage() ? 'var(--gray-50)' : '#fff'); ?>;color:<?php echo e($documents->onFirstPage() ? 'var(--gray-300)' : 'var(--gray-600)'); ?>;font-size:11px;font-weight:500;cursor:<?php echo e($documents->onFirstPage() ? 'not-allowed' : 'pointer'); ?>;">
                    Prev
                </button>

                <?php for($page = 1; $page <= $documents->lastPage(); $page++): ?>
                    <?php if($page === 1 || $page === $documents->lastPage() || abs($page - $documents->currentPage()) <= 1): ?>
                        <button type="button" wire:click="gotoPage(<?php echo e($page); ?>)" wire:loading.attr="disabled"
                            style="min-width:28px;padding:5px 8px;border:0.5px solid <?php echo e($page === $documents->currentPage() ? 'var(--primary)' : 'var(--gray-200)'); ?>;border-radius:6px;background:<?php echo e($page === $documents->currentPage() ? 'var(--primary)' : '#fff'); ?>;color:<?php echo e($page === $documents->currentPage() ? '#fff' : 'var(--gray-600)'); ?>;font-size:11px;font-weight:500;cursor:pointer;">
                            <?php echo e($page); ?>

                        </button>
                    <?php elseif($page === 2 || $page === $documents->lastPage() - 1): ?>
                        <span style="font-size:11px;color:var(--gray-300);padding:0 2px;">…</span>
                    <?php endif; ?>
                <?php endfor; ?>

                <button type="button" wire:click="nextPage" wire:loading.attr="disabled" <?php if(!$documents->hasMorePages()): echo 'disabled'; endif; ?>
                    style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:<?php echo e(!$documents->hasMorePages() ? 'var(--gray-50)' : '#fff'); ?>;color:<?php echo e(!$documents->hasMorePages() ? 'var(--gray-300)' : 'var(--gray-600)'); ?>;font-size:11px;font-weight:500;cursor:<?php echo e(!$documents->hasMorePages() ? 'not-allowed' : 'pointer'); ?>;">
                    Next
                </button>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php if (! $__env->hasRenderedOnce('fb68acda-6837-4c19-8f80-3a8387056b53')): $__env->markAsRenderedOnce('fb68acda-6837-4c19-8f80-3a8387056b53'); ?>
<?php $__env->startPush('styles'); ?>
    
    <?php echo app('Illuminate\Foundation\Vite')('resources/css/pages/document-list.css'); ?>
<?php $__env->stopPush(); ?>
<?php endif; ?>
<?php /**PATH C:\xampp8.2\htdocs\star_dr\CBK-STAR\resources\views\livewire\document\document-list.blade.php ENDPATH**/ ?>