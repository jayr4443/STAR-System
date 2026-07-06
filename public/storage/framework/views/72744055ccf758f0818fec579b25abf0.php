<div>

<div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:14px 16px;">

    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:<?php echo e($done ? '12px' : '0'); ?>">
        <div style="display:flex;align-items:center;gap:8px;">
            <div style="width:28px;height:28px;background:linear-gradient(135deg,#1B3A6B,#2563EB);border-radius:7px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <svg width="13" height="13" fill="white" viewBox="0 0 24 24"><path d="M12 2l2.4 7.4H22l-6.2 4.5 2.4 7.4L12 17 5.8 21.3l2.4-7.4L2 9.4h7.6z"/></svg>
            </div>
            <div>
                <div style="font-size:12px;font-weight:600;color:#1e293b;">AI Risk Analysis</div>
                <div style="font-size:10px;color:#94a3b8;">Powered by <?php echo e(\App\Services\AIService::driverLabel()); ?></div>
            </div>
        </div>

        <?php if(!$done): ?>
        <button
            wire:click="analyse"
            <?php echo e($analysing ? 'disabled' : ''); ?>

            style="padding:6px 14px;background:<?php echo e($analysing ? '#e2e8f0' : '#2563EB'); ?>;color:<?php echo e($analysing ? '#94a3b8' : 'white'); ?>;border:none;border-radius:7px;font-size:11px;font-weight:500;cursor:<?php echo e($analysing ? 'not-allowed' : 'pointer'); ?>;display:flex;align-items:center;gap:5px;transition:.15s;">
            <?php if($analysing): ?>
                <span style="width:10px;height:10px;border:1.5px solid #94a3b8;border-top-color:transparent;border-radius:50%;animation:ai-spin .7s linear infinite;display:inline-block;"></span>
                Analysing…
            <?php else: ?>
                <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                Analyse Booking
            <?php endif; ?>
        </button>
        <?php endif; ?>

        <?php if($done): ?>
        <?php
            $riskStyle = match($risk) {
                'high'   => ['bg'=>'#FEF2F2','color'=>'#B91C1C','border'=>'#FECACA'],
                'medium' => ['bg'=>'#FFFBEB','color'=>'#92400E','border'=>'#FDE68A'],
                default  => ['bg'=>'#F0FDF4','color'=>'#166534','border'=>'#86EFAC'],
            };
            $riskLabel = match($risk) {
                'high'   => '⚠ High Risk',
                'medium' => '⚡ Medium Risk',
                default  => '✓ Low Risk',
            };
        ?>
        <span style="background:<?php echo e($riskStyle['bg']); ?>;color:<?php echo e($riskStyle['color']); ?>;border:1px solid <?php echo e($riskStyle['border']); ?>;font-size:11px;font-weight:600;padding:3px 10px;border-radius:999px;">
            <?php echo e($riskLabel); ?>

        </span>
        <?php endif; ?>
    </div>

    <style>@keyframes ai-spin{to{transform:rotate(360deg)}}</style>

    <?php if($error): ?>
    <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:9px 12px;font-size:11px;color:#b91c1c;margin-top:10px;">
        <?php echo e($error); ?>

    </div>
    <?php endif; ?>

    <?php if($done && !$error): ?>
    <div>
        <?php if(count($flags) > 0): ?>
        <div style="margin-bottom:10px;">
            <div style="font-size:10px;font-weight:600;color:#64748b;text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px;">Issues Found</div>
            <?php $__currentLoopData = $flags; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $flag): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div style="display:flex;align-items:flex-start;gap:7px;padding:6px 0;border-bottom:1px solid #f1f5f9;">
                <svg width="13" height="13" fill="none" stroke="#EF4444" viewBox="0 0 24 24" style="flex-shrink:0;margin-top:1px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                <span style="font-size:11px;color:#334155;line-height:1.4;"><?php echo e($flag); ?></span>
            </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
        <?php else: ?>
        <div style="display:flex;align-items:center;gap:6px;padding:6px 0 10px;border-bottom:1px solid #f1f5f9;margin-bottom:10px;">
            <svg width="13" height="13" fill="none" stroke="#16A34A" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            <span style="font-size:11px;color:#334155;">No issues detected.</span>
        </div>
        <?php endif; ?>

        <?php if($suggestion): ?>
        <div style="background:#f8fafc;border-radius:8px;padding:9px 11px;display:flex;gap:7px;align-items:flex-start;">
            <svg width="13" height="13" fill="none" stroke="#2563EB" viewBox="0 0 24 24" style="flex-shrink:0;margin-top:1px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span style="font-size:11px;color:#475569;line-height:1.5;"><?php echo e($suggestion); ?></span>
        </div>
        <?php endif; ?>

        <button wire:click="analyse" style="margin-top:10px;background:none;border:none;font-size:10px;color:#94a3b8;cursor:pointer;padding:0;">Re-analyse</button>
    </div>
    <?php endif; ?>

    
    <div style="margin-top:14px;padding-top:12px;border-top:1px dashed #e2e8f0;">
        <div style="font-size:10px;font-weight:600;color:#64748b;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">
            📷 Inspect a Photo <span style="font-weight:400;color:#94a3b8;text-transform:none;">(scanned DR/SO, damaged or mismatched goods)</span>
        </div>

        <?php if(!$visionAvailable): ?>
        <div style="font-size:11px;color:#94a3b8;background:#f8fafc;border-radius:8px;padding:8px 10px;">
            Image analysis needs a vision-capable model. Set <code>AI_MODEL</code> to a Groq Llama-4 vision model, GPT-4o, or Gemini in <code>.env</code>.
        </div>
        <?php else: ?>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <label style="font-size:11px;padding:6px 12px;background:#f1f5f9;color:#334155;border-radius:7px;cursor:pointer;border:1px dashed #cbd5e1;">
                    <?php echo e($photo ? 'Change photo' : 'Choose photo'); ?>

                    <input type="file" wire:model="photo" accept="image/*" style="display:none;">
                </label>

                <?php if($photo): ?>
                <button wire:click="removePhoto" style="font-size:11px;background:none;border:none;color:#94a3b8;cursor:pointer;">Remove</button>

                <button wire:click="inspectPhoto" <?php echo e($inspectingPhoto ? 'disabled' : ''); ?>

                    style="padding:6px 14px;background:<?php echo e($inspectingPhoto ? '#e2e8f0' : '#2563EB'); ?>;color:<?php echo e($inspectingPhoto ? '#94a3b8' : 'white'); ?>;border:none;border-radius:7px;font-size:11px;font-weight:500;cursor:<?php echo e($inspectingPhoto ? 'not-allowed' : 'pointer'); ?>;">
                    <?php if($inspectingPhoto): ?>
                        <span style="width:9px;height:9px;border:1.5px solid #94a3b8;border-top-color:transparent;border-radius:50%;animation:ai-spin .7s linear infinite;display:inline-block;vertical-align:middle;margin-right:5px;"></span>Inspecting…
                    <?php else: ?>
                        Inspect Photo
                    <?php endif; ?>
                </button>
                <?php endif; ?>
            </div>

            <div wire:loading wire:target="photo" style="font-size:10px;color:#94a3b8;margin-top:6px;">Uploading…</div>

            <?php if($photo): ?>
            <div style="margin-top:8px;">
                <img src="<?php echo e($photo->temporaryUrl()); ?>" style="max-width:160px;max-height:120px;border-radius:8px;border:1px solid #e2e8f0;object-fit:cover;">
            </div>
            <?php endif; ?>

            <?php if($photoError): ?>
            <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:8px 10px;font-size:11px;color:#b91c1c;margin-top:8px;">
                <?php echo e($photoError); ?>

            </div>
            <?php endif; ?>

            <?php if($photoFinding): ?>
            <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:9px 11px;font-size:11px;color:#1e3a8a;line-height:1.5;margin-top:8px;">
                <?php echo e($photoFinding); ?>

            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
</div>
<?php /**PATH C:\Users\joshua.rolloque\Downloads\STAR_SYSTEM_updated_delivery\resources\views/livewire/ai/ai-booking-analyser.blade.php ENDPATH**/ ?>