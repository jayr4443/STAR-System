<div>
    
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
        <div>
            <h1 style="font-size:20px;font-weight:800;color:var(--gray-800);">Document Generation</h1>
            <p style="color:var(--gray-400);font-size:13px;margin-top:2px;">Step 5 — Generate & Print SO / DR Documents</p>
        </div>
    </div>

    
    <?php if($readyBookings->count() > 0): ?>
    <div class="card" style="margin-bottom:24px;border-color:rgba(167,139,250,0.3);">
        <div style="font-size:13px;font-weight:700;color:#A78BFA;margin-bottom:14px;text-transform:uppercase;letter-spacing:0.5px;">
            ⚡ Ready for Document Generation (<?php echo e($readyBookings->count()); ?>)
        </div>
        <div style="display:flex;flex-direction:column;gap:8px;">
            <?php $__currentLoopData = $readyBookings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div style="display:flex;align-items:center;justify-content:space-between;background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.07);border-radius:8px;padding:12px 16px;flex-wrap:wrap;gap:12px;">
                <div style="display:flex;gap:24px;align-items:center;flex-wrap:wrap;">
                    <div>
                        <div style="font-size:11px;color:#64748B;">SO Number</div>
                        <div style="font-family:monospace;font-size:13px;font-weight:700;color:#F59E0B;"><?php echo e($b->so_number); ?></div>
                    </div>
                    <div>
                        <div style="font-size:11px;color:#64748B;">DO Number</div>
                        <div style="font-family:monospace;font-size:13px;color:#94A3B8;"><?php echo e($b->do_number ?? '—'); ?></div>
                    </div>
                    <div>
                        <div style="font-size:11px;color:#64748B;">Sold To</div>
                        <div style="font-size:13px;"><?php echo e($b->sold_to); ?></div>
                    </div>
                    <div>
                        <div style="font-size:11px;color:#64748B;">Items</div>
                        <div style="font-size:13px;"><?php echo e($b->items->count()); ?></div>
                    </div>
                    <div>
                        <div style="font-size:11px;color:#64748B;">Total Amount</div>
                        <div style="font-size:13px;font-weight:700;">₱<?php echo e(number_format($b->items->sum('total_amount'), 2)); ?></div>
                    </div>
                </div>
                <button wire:click="generateDocuments(<?php echo e($b->id); ?>)" class="btn btn-primary btn-sm">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Generate Docs
                </button>
            </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
    <?php endif; ?>

    
    <div class="card mb-4" style="padding:14px 16px;">
        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
            <div style="flex:1;min-width:200px;">
                <label class="form-label" style="font-size:11px;margin-bottom:4px;">SEARCH</label>
                <div style="position:relative;">
                    <svg style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--gray-400);" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/></svg>
                    <input wire:model.lazy="search" type="text" placeholder="Search document #, DO #, DR #..." class="form-control" style="padding-left:32px;">
                </div>
            </div>
            <div style="min-width:150px;">
                <label class="form-label" style="font-size:11px;margin-bottom:4px;">TYPE</label>
                <select wire:model="filterType" class="form-control">
                    <option value="">All Types</option>
                    <option value="deliverable">Sales Order (SO)</option>
                    <option value="dr">Delivery Receipt (DR)</option>
                </select>
            </div>
            <div style="min-width:150px;">
                <label class="form-label" style="font-size:11px;margin-bottom:4px;">STATUS</label>
                <select wire:model="filterStatus" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="generated">Generated</option>
                    <option value="printed">Printed</option>
                    <option value="exported">Exported</option>
                    <option value="completed">Completed</option>
                </select>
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
            <div>
                <!-- <button wire:click="clearFilters" class="btn btn-outline" style="font-size:12px;padding:7px 14px;">
                    Clear
                </button> -->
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
                        <td style="padding:12px 16px;font-size:12px;color:var(--gray-500);white-space:nowrap;"><?php echo e($doc->created_at->format('M d, Y')); ?></td>
                            <td style="padding:12px 16px;">
                                <div style="display:flex;gap:6px;justify-content:center;flex-wrap:wrap;">

                                    
                                    <?php if($doc->picklist_id): ?>
                                        <a href="<?php echo e(route('picklists.print', $doc->picklist_id)); ?>" target="_blank"
                                           style="background:#F59E0B;color:#111;border:1px solid #F59E0B;padding:4px 12px;border-radius:6px;font-size:12px;font-weight:700;text-decoration:none;display:inline-flex;align-items:center;gap:4px;">
                                            🖨 Print DR
                                        </a>
                                    <?php endif; ?>

                                    
                                    <a href="<?php echo e(route('picklists.print.booking', $doc->booking_id)); ?>"
                                    target="_blank"
                                    class="act-btn act-print">
                                        🖨 Print SO
                                    </a>

                                    
                                    <?php if($doc->status === 'printed'): ?>
                                        <span style="color:#10B981;font-size:11px;font-weight:600;">
                                            ✓ Printed
                                        </span>
                                    <?php endif; ?>

                                </div>
                            </td>
                    </tr>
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
        
        
        <?php if($documents->hasPages()): ?>
        <div style="padding:16px 20px;border-top:1px solid var(--gray-100); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <div style="font-size:13px; color:var(--gray-500);">
                Showing <?php echo e($documents->firstItem()); ?> to <?php echo e($documents->lastItem()); ?> of <?php echo e($documents->total()); ?> results
            </div>
            <div style="display:flex; gap:6px; flex-wrap:wrap;">
                <?php if($documents->onFirstPage()): ?>
                    <span class="btn btn-outline btn-sm" style="opacity:0.5; cursor:not-allowed;">Previous</span>
                <?php else: ?>
                    <button wire:click="previousPage" wire:loading.attr="disabled" class="btn btn-outline btn-sm">Previous</button>
                <?php endif; ?>
                
                <?php $__currentLoopData = $documents->getUrlRange(max(1, $documents->currentPage() - 2), min($documents->lastPage(), $documents->currentPage() + 2)); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $page => $url): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php if($page == $documents->currentPage()): ?>
                        <span class="btn btn-primary btn-sm" style="min-width:36px;font-weight:700;"><?php echo e($page); ?></span>
                    <?php else: ?>
                        <button wire:click="gotoPage(<?php echo e($page); ?>)" class="btn btn-outline btn-sm" style="min-width:36px;"><?php echo e($page); ?></button>
                    <?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                
                <?php if($documents->hasMorePages()): ?>
                    <button wire:click="nextPage" wire:loading.attr="disabled" class="btn btn-outline btn-sm">Next</button>
                <?php else: ?>
                    <span class="btn btn-outline btn-sm" style="opacity:0.5; cursor:not-allowed;">Next</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
    .sortable {
        user-select: none;
    }
    .sortable:hover {
        background-color: var(--gray-100);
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
</style><?php /**PATH C:\Users\joshua.rolloque\Downloads\STAR_SYSTEM_updated_delivery\resources\views/livewire/document/document-list.blade.php ENDPATH**/ ?>