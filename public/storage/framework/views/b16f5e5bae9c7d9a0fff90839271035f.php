<div>
    <div class="flex-between" style="margin-bottom:20px;gap:12px;flex-wrap:wrap;">
        <div>
            <h1 class="page-title">History</h1>
            <p style="color:var(--gray-400);font-size:13px;margin-top:2px;">Completed transactions, deleted transactions, and audit logs</p>
        </div>
    </div>

    <div class="card mb-4" style="padding:14px 16px;">
        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                <button wire:click="setTab('completed')" class="btn <?php echo e($tab === 'completed' ? 'btn-primary' : 'btn-outline'); ?>" style="font-size:12px;">Completed</button>
                <button wire:click="setTab('deleted')" class="btn <?php echo e($tab === 'deleted' ? 'btn-primary' : 'btn-outline'); ?>" style="font-size:12px;">Deleted</button>
                <button wire:click="setTab('audit')" class="btn <?php echo e($tab === 'audit' ? 'btn-primary' : 'btn-outline'); ?>" style="font-size:12px;">Audit Logs</button>
            </div>
            <div style="flex:1;min-width:220px;">
                <label class="form-label" style="font-size:11px;margin-bottom:4px;">SEARCH</label>
                <input wire:model.lazy="search" type="text" class="form-control" placeholder="Search SO, DO, customer, action, remarks...">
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
            <!-- <button wire:click="clearFilters" class="btn btn-outline" style="font-size:12px;">Clear</button> -->
        </div>
    </div>

    <?php if($tab === 'completed'): ?>
        <div class="card" style="padding:0;overflow:hidden;">
            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:13px;min-width:900px;">
                    <thead><tr style="background:var(--gray-50);border-bottom:1px solid var(--gray-200);">
                        <th style="padding:12px 14px;text-align:left;">SO Number</th>
                        <th style="padding:12px 14px;text-align:left;">DO Number</th>
                        <th style="padding:12px 14px;text-align:left;">Sold To</th>
                        <th style="padding:12px 14px;text-align:center;">Items</th>
                        <th style="padding:12px 14px;text-align:left;">Completed</th>
                        <th style="padding:12px 14px;text-align:center;">Actions</th>
                    </tr></thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $completed; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $booking): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr style="border-bottom:1px solid var(--gray-100);">
                            <td style="padding:12px 14px;font-family:monospace;color:#F59E0B;font-weight:700;"><?php echo e($booking->so_number); ?></td>
                            <td style="padding:12px 14px;font-family:monospace;"><?php echo e($booking->do_number ?? '—'); ?></td>
                            <td style="padding:12px 14px;"><?php echo e($booking->sold_to_name ?? $booking->sold_to ?? '—'); ?></td>
                            <td style="padding:12px 14px;text-align:center;"><?php echo e($booking->items_count); ?></td>
                            <td style="padding:12px 14px;white-space:nowrap;"><?php echo e(optional($booking->updated_at)->format('M d, Y h:i A')); ?></td>
                            <td style="padding:12px 14px;text-align:center;">
                                <a href="<?php echo e(route('picklists.print.booking', $booking->id)); ?>" target="_blank" class="act-btn act-print">🖨 Print SO</a>
                                <?php if($booking->picklists()->withTrashed()->latest()->first()): ?>
                                    <a href="<?php echo e(route('picklists.print', $booking->picklists()->withTrashed()->latest()->first()->id)); ?>" target="_blank" class="act-btn act-print">🖨 Print DR</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="6" style="padding:40px;text-align:center;color:var(--gray-400);">No completed transactions found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div style="padding:14px;"><?php echo e($completed->links()); ?></div>
        </div>
    <?php elseif($tab === 'deleted'): ?>
        <div class="card" style="padding:0;overflow:hidden;">
            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:13px;min-width:900px;">
                    <thead><tr style="background:var(--gray-50);border-bottom:1px solid var(--gray-200);">
                        <th style="padding:12px 14px;text-align:left;">SO Number</th>
                        <th style="padding:12px 14px;text-align:left;">DO Number</th>
                        <th style="padding:12px 14px;text-align:left;">Sold To</th>
                        <th style="padding:12px 14px;text-align:left;">Status Before Delete</th>
                        <th style="padding:12px 14px;text-align:left;">Deleted At</th>
                    </tr></thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $deleted; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $booking): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr style="border-bottom:1px solid var(--gray-100);">
                            <td style="padding:12px 14px;font-family:monospace;color:#F59E0B;font-weight:700;"><?php echo e($booking->so_number); ?></td>
                            <td style="padding:12px 14px;font-family:monospace;"><?php echo e($booking->do_number ?? '—'); ?></td>
                            <td style="padding:12px 14px;"><?php echo e($booking->sold_to_name ?? $booking->sold_to ?? '—'); ?></td>
                            <td style="padding:12px 14px;text-transform:capitalize;"><?php echo e(str_replace('_', ' ', $booking->status ?? '—')); ?></td>
                            <td style="padding:12px 14px;white-space:nowrap;"><?php echo e(optional($booking->deleted_at)->format('M d, Y h:i A')); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="5" style="padding:40px;text-align:center;color:var(--gray-400);">No deleted transactions found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div style="padding:14px;"><?php echo e($deleted->links()); ?></div>
        </div>
    <?php else: ?>
        <div class="card" style="padding:0;overflow:hidden;">
            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:13px;min-width:1000px;">
                    <thead><tr style="background:var(--gray-50);border-bottom:1px solid var(--gray-200);">
                        <th style="padding:12px 14px;text-align:left;">Date/Time</th>
                        <th style="padding:12px 14px;text-align:left;">Module</th>
                        <th style="padding:12px 14px;text-align:left;">Action</th>
                        <th style="padding:12px 14px;text-align:left;">SO / DO</th>
                        <th style="padding:12px 14px;text-align:left;">User</th>
                        <th style="padding:12px 14px;text-align:left;">Description / Remarks</th>
                    </tr></thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $logs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php $badge = \App\Services\AuditLog::badgeStyle($log->action); ?>
                        <tr style="border-bottom:1px solid var(--gray-100);">
                            <td style="padding:12px 14px;white-space:nowrap;"><?php echo e(\Carbon\Carbon::parse($log->created_at)->format('M d, Y h:i A')); ?></td>
                            <td style="padding:12px 14px;text-transform:capitalize;"><?php echo e($log->module); ?></td>
                            <td style="padding:12px 14px;"><span style="background:<?php echo e($badge['bg']); ?>;color:<?php echo e($badge['color']); ?>;padding:4px 9px;border-radius:4px;font-size:11px;font-weight:700;"><?php echo e(\App\Services\AuditLog::label($log->action)); ?></span></td>
                            <td style="padding:12px 14px;font-family:monospace;"><?php echo e($log->so_number ?? '—'); ?><br><span style="color:var(--gray-400);"><?php echo e($log->do_number ?? ''); ?></span></td>
                            <td style="padding:12px 14px;"><?php echo e($log->user_name ?? 'System'); ?></td>
                            <td style="padding:12px 14px;max-width:360px;"><?php echo e($log->description); ?> <?php if($log->remarks): ?><br><strong>Remarks:</strong> <?php echo e($log->remarks); ?><?php endif; ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="6" style="padding:40px;text-align:center;color:var(--gray-400);">No audit logs found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div style="padding:14px;"><?php echo e($logs->links()); ?></div>
        </div>
    <?php endif; ?>
</div>
<?php /**PATH C:\xampp\htdocs\star_migrations_with_history\resources\views/livewire/history/history-list.blade.php ENDPATH**/ ?>