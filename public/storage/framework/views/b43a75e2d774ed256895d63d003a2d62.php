<div>

<div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:16px;margin-bottom:16px;">

    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:<?php echo e($hasSummary ? '14px' : '0'); ?>">
        <div style="display:flex;align-items:center;gap:10px;">
            <div style="width:32px;height:32px;background:linear-gradient(135deg,#1B3A6B,#2563EB);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <svg width="15" height="15" fill="white" viewBox="0 0 24 24"><path d="M12 2l2.4 7.4H22l-6.2 4.5 2.4 7.4L12 17 5.8 21.3l2.4-7.4L2 9.4h7.6z"/></svg>
            </div>
            <div>
                <div style="font-size:13px;font-weight:600;color:#1e293b;">AI Activity Summary</div>
                <div style="font-size:10px;color:#94a3b8;">Summarise audit logs with STAR AI</div>
            </div>
        </div>

        <div style="display:flex;gap:7px;align-items:center;">
            <?php if($hasSummary): ?>
            <button wire:click="clearSummary" style="padding:5px 11px;background:#f8fafc;color:#64748b;border:1px solid #e2e8f0;border-radius:7px;font-size:11px;cursor:pointer;">Clear</button>
            <?php endif; ?>
            <button
                wire:click="summarise"
                <?php echo e($summarising ? 'disabled' : ''); ?>

                style="padding:6px 14px;background:<?php echo e($summarising ? '#e2e8f0' : '#2563EB'); ?>;color:<?php echo e($summarising ? '#94a3b8' : 'white'); ?>;border:none;border-radius:7px;font-size:11px;font-weight:500;cursor:<?php echo e($summarising ? 'not-allowed' : 'pointer'); ?>;display:flex;align-items:center;gap:5px;transition:.15s;">
                <?php if($summarising): ?>
                    <span style="width:10px;height:10px;border:1.5px solid #94a3b8;border-top-color:transparent;border-radius:50%;animation:ai-spin .7s linear infinite;display:inline-block;"></span>
                    Summarising…
                <?php else: ?>
                    <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Summarise Activity
                <?php endif; ?>
            </button>
        </div>
    </div>

    <style>@keyframes ai-spin{to{transform:rotate(360deg)}}</style>

    <?php if($error): ?>
    <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:9px 12px;font-size:11px;color:#b91c1c;margin-top:10px;">
        <?php echo e($error); ?>

    </div>
    <?php endif; ?>

    <?php if($hasSummary): ?>

    
    <?php if(!empty($stats)): ?>
    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px;">
        <?php $__currentLoopData = [
            ['label'=>'Total Events','key'=>'total',  'color'=>'#64748b','bg'=>'#f8fafc'],
            ['label'=>'Created',     'key'=>'creates','color'=>'#166534','bg'=>'#f0fdf4'],
            ['label'=>'Edited',      'key'=>'edits',  'color'=>'#1e40af','bg'=>'#eff6ff'],
            ['label'=>'Cancelled',   'key'=>'cancels','color'=>'#b91c1c','bg'=>'#fef2f2'],
            ['label'=>'Deleted',     'key'=>'deletes','color'=>'#92400e','bg'=>'#fffbeb'],
            ['label'=>'Printed',     'key'=>'prints', 'color'=>'#6b21a8','bg'=>'#f3e8ff'],
            ['label'=>'Users Active','key'=>'users',  'color'=>'#0f766e','bg'=>'#f0fdfa'],
        ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div style="background:<?php echo e($s['bg']); ?>;border-radius:8px;padding:7px 12px;text-align:center;min-width:68px;">
            <div style="font-size:17px;font-weight:700;color:<?php echo e($s['color']); ?>;"><?php echo e($stats[$s['key']] ?? 0); ?></div>
            <div style="font-size:9px;font-weight:500;color:<?php echo e($s['color']); ?>;opacity:.8;text-transform:uppercase;letter-spacing:.4px;margin-top:1px;"><?php echo e($s['label']); ?></div>
        </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <?php endif; ?>

    
    <div style="background:linear-gradient(135deg,#f0f9ff,#eff6ff);border:1px solid #bfdbfe;border-radius:10px;padding:13px 15px;">
        <div style="font-size:10px;font-weight:600;color:#1d4ed8;text-transform:uppercase;letter-spacing:.5px;margin-bottom:7px;display:flex;align-items:center;gap:5px;">
            <svg width="10" height="10" fill="#1d4ed8" viewBox="0 0 24 24"><path d="M12 2l2.4 7.4H22l-6.2 4.5 2.4 7.4L12 17 5.8 21.3l2.4-7.4L2 9.4h7.6z"/></svg>
            AI Summary — <?php echo e($dateFrom); ?><?php echo e($dateFrom !== $dateTo ? ' to '.$dateTo : ''); ?>

        </div>
        <p style="font-size:12px;color:#1e293b;line-height:1.65;margin:0;"><?php echo e($summary); ?></p>
    </div>
    <?php endif; ?>
</div>
</div>
<?php /**PATH C:\Users\joshua.rolloque\Downloads\STAR_SYSTEM_updated_delivery\resources\views/livewire/ai/ai-history-summariser.blade.php ENDPATH**/ ?>