<div>
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:12px;">
        <div>
            <h1 style="font-size:20px; font-weight:800; color:var(--gray-800);">Picklist Details</h1>
            <p style="color:var(--gray-400); font-size:13px; margin-top:2px;"><?php echo e($picklist->picklist_number); ?></p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="<?php echo e(route('picklists.index')); ?>" class="btn btn-outline">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14" style="margin-right:6px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                Back to Picklists
            </a>
            <a href="<?php echo e(route('picklists.print', $picklist->id)); ?>" target="_blank" class="btn btn-warning" style="background:#F59E0B;color:#111;">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14" style="margin-right:6px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                Print DR
            </a>
        </div>
    </div>

    
    <div style="display:flex; gap:4px; border-bottom:2px solid var(--gray-200); margin-bottom:20px;">
        <button wire:click="switchTab('details')"
            style="padding:10px 20px; font-size:13px; font-weight:<?php echo e($activeTab==='details' ? '700' : '500'); ?>;
                   color:<?php echo e($activeTab==='details' ? 'var(--primary)' : 'var(--gray-400)'); ?>;
                   border:none; background:none; cursor:pointer;
                   border-bottom:<?php echo e($activeTab==='details' ? '2px solid var(--primary)' : '2px solid transparent'); ?>;
                   margin-bottom:-2px; transition:all .15s;">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="vertical-align:middle;margin-right:5px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Details
        </button>
        <button wire:click="switchTab('audit')"
            style="padding:10px 20px; font-size:13px; font-weight:<?php echo e($activeTab==='audit' ? '700' : '500'); ?>;
                   color:<?php echo e($activeTab==='audit' ? 'var(--primary)' : 'var(--gray-400)'); ?>;
                   border:none; background:none; cursor:pointer;
                   border-bottom:<?php echo e($activeTab==='audit' ? '2px solid var(--primary)' : '2px solid transparent'); ?>;
                   margin-bottom:-2px; transition:all .15s;">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="vertical-align:middle;margin-right:5px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
            Audit Trail
        </button>
    </div>

    
    <?php if($activeTab === 'audit'): ?>
    <div class="card" style="padding:24px; margin-bottom:20px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <div>
                <div style="font-weight:700; font-size:15px; color:var(--gray-800);">Audit Trail</div>
                <div style="font-size:12px; color:var(--gray-400); margin-top:2px;">All actions recorded for <?php echo e($picklist->picklist_number); ?></div>
            </div>
            <button wire:click="loadAuditLogs" style="background:var(--gray-100); border:none; padding:6px 14px; border-radius:6px; font-size:12px; cursor:pointer; color:var(--gray-600);">↻ Refresh</button>
        </div>

        <?php if($auditLogs->isEmpty()): ?>
        <div style="text-align:center; padding:48px 24px; color:var(--gray-300);">
            <svg width="40" height="40" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="margin:0 auto 12px; opacity:.4;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            <div style="font-size:13px;">No audit entries yet.</div>
        </div>
        <?php else: ?>
        <div style="position:relative;">
            <div style="position:absolute; left:16px; top:0; bottom:0; width:2px; background:var(--gray-200); z-index:0;"></div>
            <?php $__currentLoopData = $auditLogs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div style="position:relative; display:flex; gap:16px; padding:0 0 20px 0; z-index:1;">
                <div style="flex-shrink:0; width:34px; height:34px; border-radius:50%; background:<?php echo e($log->badge_bg); ?>; border:2px solid <?php echo e($log->badge_color); ?>; display:flex; align-items:center; justify-content:center; z-index:1;">
                    <?php if(str_contains($log->action, 'create')): ?>
                        <svg width="14" height="14" fill="none" stroke="<?php echo e($log->badge_color); ?>" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <?php elseif(str_contains($log->action, 'print')): ?>
                        <svg width="14" height="14" fill="none" stroke="<?php echo e($log->badge_color); ?>" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <?php elseif(str_contains($log->action, 'delete') || str_contains($log->action, 'cancel')): ?>
                        <svg width="14" height="14" fill="none" stroke="<?php echo e($log->badge_color); ?>" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    <?php else: ?>
                        <svg width="14" height="14" fill="none" stroke="<?php echo e($log->badge_color); ?>" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    <?php endif; ?>
                </div>
                <div style="flex:1; background:var(--gray-50); border:1px solid var(--gray-200); border-radius:8px; padding:12px 14px;">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:6px; margin-bottom:6px;">
                        <div style="display:flex; align-items:center; gap:8px;">
                            <span style="background:<?php echo e($log->badge_bg); ?>; color:<?php echo e($log->badge_color); ?>; font-size:10px; font-weight:700; padding:2px 8px; border-radius:20px; text-transform:uppercase; letter-spacing:.5px;">
                                <?php echo e($log->label); ?>

                            </span>
                            <span style="font-size:12px; font-weight:600; color:var(--gray-700);"><?php echo e($log->performed_by_name); ?></span>
                        </div>
                        <div style="font-size:11px; color:var(--gray-400);"><?php echo e($log->created_at); ?></div>
                    </div>
                    <?php if($log->description): ?>
                    <div style="font-size:12px; color:var(--gray-600); margin-bottom:4px;"><?php echo e($log->description); ?></div>
                    <?php endif; ?>
                    <?php if($log->remarks): ?>
                    <div style="font-size:11px; background:#FFFBEB; border:1px solid #FDE68A; padding:6px 10px; border-radius:4px; color:#92400E; margin-top:6px;">
                        <strong>Remarks:</strong> <?php echo e($log->remarks); ?>

                    </div>
                    <?php endif; ?>
                    <?php if($log->ip_address): ?>
                    <div style="font-size:10px; color:var(--gray-300); margin-top:4px;">IP: <?php echo e($log->ip_address); ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    
    <?php if($activeTab === 'details'): ?>
    
    <div class="card" style="padding:24px;">
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(250px,1fr)); gap:16px; margin-bottom:24px;">
            <div>
                <div style="font-size:11px; color:var(--gray-400); margin-bottom:4px;">Picklist Number</div>
                <div style="font-weight:700; font-family:monospace; font-size:14px;"><?php echo e($picklist->picklist_number); ?></div>
            </div>
            <div>
                <div style="font-size:11px; color:var(--gray-400); margin-bottom:4px;">Status</div>
                <?php
                    $statusStyles = [
                        'draft' => ['bg' => '#FFFBEB', 'color' => '#92400E'],
                        'printed' => ['bg' => '#EFF6FF', 'color' => '#1E40AF'],
                        'completed' => ['bg' => '#F0FDF4', 'color' => '#166534'],
                        'cancelled' => ['bg' => '#FEF2F2', 'color' => '#991B1B'],
                    ];
                    $ss = $statusStyles[$picklist->status] ?? ['bg' => '#F1F5F9', 'color' => '#475569'];
                ?>
                <span style="background:<?php echo e($ss['bg']); ?>; color:<?php echo e($ss['color']); ?>; padding:4px 10px; border-radius:4px; font-size:12px; font-weight:600; text-transform:capitalize;"><?php echo e($picklist->status); ?></span>
            </div>
            <div>
                <div style="font-size:11px; color:var(--gray-400); margin-bottom:4px;">DO Number</div>
                <div style="font-family:monospace;"><?php echo e($picklist->do_number ?? '—'); ?></div>
            </div>
            <div>
                <div style="font-size:11px; color:var(--gray-400); margin-bottom:4px;">SO Number</div>
                <div style="font-family:monospace; color:#F59E0B; font-weight:700;"><?php echo e($picklist->so_number); ?></div>
            </div>
            <div>
                <div style="font-size:11px; color:var(--gray-400); margin-bottom:4px;">Sold To</div>
                <div><?php echo e($picklist->booking->sold_to_name ?? $picklist->booking->sold_to ?? '—'); ?></div>
            </div>
            <div>
                <div style="font-size:11px; color:var(--gray-400); margin-bottom:4px;">Ship To</div>
                <div><?php echo e($picklist->booking->ship_to ?? '—'); ?></div>
            </div>
            <div>
                <div style="font-size:11px; color:var(--gray-400); margin-bottom:4px;">Created By</div>
                <div><?php echo e($picklist->creator?->name ?? '—'); ?></div>
            </div>
            <div>
                <div style="font-size:11px; color:var(--gray-400); margin-bottom:4px;">Created At</div>
                <div><?php echo e($picklist->created_at->format('M d, Y h:i A')); ?></div>
            </div>
            <?php if($picklist->printed_at): ?>
            <div>
                <div style="font-size:11px; color:var(--gray-400); margin-bottom:4px;">Printed At</div>
                <div><?php echo e($picklist->printed_at->format('M d, Y h:i A')); ?></div>
            </div>
            <?php endif; ?>
            <?php if($picklist->notes): ?>
            <div style="grid-column:span 2;">
                <div style="font-size:11px; color:var(--gray-400); margin-bottom:4px;">Notes</div>
                <div><?php echo e($picklist->notes); ?></div>
            </div>
            <?php endif; ?>
        </div>

        <div style="font-weight:700; margin-bottom:12px;">Items (<?php echo e($picklist->items->count()); ?>)</div>
        <div style="overflow-x:auto; border:1px solid var(--gray-100); border-radius:8px;">
            <table style="width:100%; border-collapse:collapse; font-size:12px; min-width:600px;">
                <thead>
                    <tr style="background:var(--gray-50); border-bottom:1px solid var(--gray-200);">
                        <th style="padding:10px; text-align:left;">#</th>
                        <th style="padding:10px; text-align:left;">Material Code</th>
                        <th style="padding:10px; text-align:left;">Material Description</th>
                        <th style="padding:10px; text-align:right;">Quantity</th>
                        <th style="padding:10px; text-align:left;">UoM</th>
                        <th style="padding:10px; text-align:right;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__currentLoopData = $picklist->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr style="border-bottom:1px solid var(--gray-100);">
                        <td style="padding:10px;"><?php echo e($loop->iteration); ?></td>
                        <td style="padding:10px; font-family:monospace;"><?php echo e($item->material_code); ?></td>
                        <td style="padding:10px;"><?php echo e($item->product?->material_description ?? '—'); ?></td>
                        <td style="padding:10px; text-align:right;"><?php echo e(number_format($item->quantity, 0)); ?></td>
                        <td style="padding:10px;"><?php echo e($item->product?->unit_of_measure ?? 'PC'); ?></td>
                        <td style="padding:10px; text-align:right; font-weight:700;">₱<?php echo e(number_format($item->total_amount, 2)); ?></td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
                <tfoot>
                    <tr style="background:var(--gray-50); border-top:2px solid var(--gray-200);">
                        <td colspan="5" style="padding:12px; text-align:right; font-weight:700;">Grand Total:</td>
                        <td style="padding:12px; text-align:right; font-weight:800; color:var(--primary);">₱<?php echo e(number_format($picklist->items->sum('total_amount'), 2)); ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div><?php /**PATH C:\Users\joshua.rolloque\Downloads\STAR_SYSTEM_updated_delivery\resources\views/livewire/picklist/picklist-show.blade.php ENDPATH**/ ?>