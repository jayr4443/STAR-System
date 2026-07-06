<div class="notif-bell-wrap" style="position:relative;" wire:poll.30s>
    <button type="button" wire:click="toggle" style="position:relative;background:none;border:none;cursor:pointer;padding:6px;color:inherit;" aria-label="Notifications">
        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>
        <?php if($unreadCount > 0): ?>
            <span style="position:absolute;top:0;right:0;background:#e53e3e;color:#fff;border-radius:999px;font-size:10px;line-height:1;padding:3px 5px;font-weight:700;">
                <?php echo e($unreadCount > 99 ? '99+' : $unreadCount); ?>

            </span>
        <?php endif; ?>
    </button>

    <?php if($open): ?>
        <div style="position:absolute;right:0;top:36px;width:340px;max-height:420px;overflow-y:auto;background:#fff;border:1px solid #e2e8f0;border-radius:10px;box-shadow:0 10px 30px rgba(0,0,0,.12);z-index:1000;">
            <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 14px;border-bottom:1px solid #edf2f7;">
                <strong style="font-size:13px;">Notifications</strong>
                <?php if($unreadCount > 0): ?>
                    <button wire:click="markAllAsRead" style="background:none;border:none;color:#3182ce;font-size:12px;cursor:pointer;">Mark all read</button>
                <?php endif; ?>
            </div>

            <?php $__empty_1 = true; $__currentLoopData = $notifications; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <a href="<?php echo e($n->data['url'] ?? '#'); ?>"
                   wire:click="markAsRead('<?php echo e($n->id); ?>')"
                   style="display:block;padding:10px 14px;border-bottom:1px solid #f7fafc;text-decoration:none;color:#2d3748;<?php echo e(is_null($n->read_at) ? 'background:#ebf8ff;' : ''); ?>">
                    <div style="font-size:13px;font-weight:600;"><?php echo e($n->data['title'] ?? 'Notification'); ?></div>
                    <div style="font-size:12px;color:#4a5568;margin-top:2px;"><?php echo e($n->data['message'] ?? ''); ?></div>
                    <div style="font-size:11px;color:#a0aec0;margin-top:4px;"><?php echo e($n->created_at->diffForHumans()); ?></div>
                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <div style="padding:20px;text-align:center;color:#a0aec0;font-size:13px;">No notifications yet.</div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
<?php /**PATH C:\Users\joshua.rolloque\Downloads\STAR_SYSTEM_updated_delivery\resources\views/livewire/notification/notification-bell.blade.php ENDPATH**/ ?>