
<div
    x-data="{ uploading: false, progress: 0 }"
    x-on:livewire-upload-start="uploading = true; progress = 0"
    x-on:livewire-upload-finish="uploading = false; progress = 100"
    x-on:livewire-upload-error="uploading = false; progress = 0"
    x-on:livewire-upload-progress="progress = $event.detail.progress"
    style="position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:1000;display:flex;align-items:center;justify-content:center;padding:16px;"
    wire:click.self="<?php echo e($closeAction ?? '$set(\'showUpload\', false)'); ?>"
>
    <div style="background:#fff;border-radius:16px;width:100%;max-width:540px;box-shadow:0 25px 60px rgba(0,0,0,.22);overflow:hidden;">

        
        <div style="padding:20px 24px 16px;border-bottom:1px solid var(--gray-100);display:flex;justify-content:space-between;align-items:center;">
            <div>
                <div style="font-size:17px;font-weight:800;color:var(--gray-800);"><?php echo e($title ?? 'Upload File'); ?></div>
                <div style="font-size:13px;color:var(--gray-400);margin-top:2px;"><?php echo e($subtitle ?? 'Upload an Excel or CSV file'); ?></div>
            </div>
            <button
                wire:click="<?php echo e($closeAction ?? '$set(\'showUpload\', false)'); ?>"
                x-bind:disabled="uploading"
                style="background:var(--gray-100);border:none;width:32px;height:32px;border-radius:8px;cursor:pointer;font-size:18px;color:var(--gray-600);display:flex;align-items:center;justify-content:center;"
                :style="uploading ? 'opacity:.4;cursor:not-allowed;' : ''"
            >&times;</button>
        </div>

        <div style="padding:20px 24px;position:relative;">

            
            <div
                wire:loading.flex
                wire:target="<?php echo e($action ?? 'upload'); ?>"
                style="position:absolute;inset:0;background:rgba(255,255,255,.94);z-index:5;align-items:center;justify-content:center;text-align:center;padding:24px;"
            >
                <div>
                    <svg class="animate-spin" width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="margin:0 auto 10px;color:var(--primary);"><circle cx="12" cy="12" r="10" stroke-opacity=".2"/><path d="M12 2a10 10 0 0 1 10 10" stroke-linecap="round"/></svg>
                    <div style="font-size:14px;font-weight:800;color:var(--gray-800);">Processing import…</div>
                    <div style="font-size:12px;color:var(--gray-500);margin-top:4px;max-width:360px;line-height:1.5;">Please do not close or refresh this page. Large files may take a few minutes while records are validated and saved.</div>
                </div>
            </div>

            
            <div x-show="uploading" x-cloak style="margin-bottom:16px;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;">
                    <span style="font-size:12px;font-weight:600;color:var(--primary);">Uploading file…</span>
                    <span style="font-size:12px;color:var(--gray-500);" x-text="Math.round(progress) + '%'"></span>
                </div>
                <div style="height:6px;background:var(--gray-200);border-radius:999px;overflow:hidden;">
                    <div
                        style="height:100%;background:linear-gradient(90deg,var(--primary),var(--blue));border-radius:999px;transition:width .2s ease;"
                        :style="'width:' + progress + '%'"
                    ></div>
                </div>
            </div>

            
            <div class="form-group">
                <label class="form-label">
                    <?php echo e($accept ?? '.xlsx, .xls, .csv'); ?> file
                    <span style="color:var(--accent);">*</span>
                </label>
                <div style="position:relative;">
                    <input
                        type="file"
                        wire:model="<?php echo e($fileModel ?? 'uploadFile'); ?>"
                        class="form-control"
                        accept="<?php echo e($accept ?? '.xlsx,.xls,.csv'); ?>"
                        x-bind:disabled="uploading"
                        style="padding:8px;cursor:pointer;"
                        :style="uploading ? 'opacity:.5;cursor:not-allowed;' : ''"
                    >
                    
                    <div x-show="uploading" x-cloak
                        style="position:absolute;inset:0;background:rgba(255,255,255,.7);border-radius:7px;display:flex;align-items:center;justify-content:center;gap:8px;font-size:12px;font-weight:600;color:var(--primary);">
                        <svg class="animate-spin" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke-opacity=".2"/><path d="M12 2a10 10 0 0 1 10 10" stroke-linecap="round"/></svg>
                        Uploading…
                    </div>
                </div>
                <?php $__errorArgs = [$fileModel ?? 'uploadFile'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                    <div class="form-error"><?php echo e($message); ?></div>
                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>

            
            <?php if(!empty($columns)): ?>
            <div style="background:#FFF7ED;border:1px solid #FED7AA;border-radius:8px;padding:10px 12px;margin-bottom:14px;font-size:11px;color:#92400E;">
                <strong>Expected columns:</strong> <?php echo e($columns); ?>

            </div>
            <?php endif; ?>

            
            <?php if(!empty($instructions)): ?>
            <div style="background:#F0FDF4;border:1px solid #BBF7D0;border-radius:8px;padding:12px;margin-bottom:16px;">
                <div style="font-size:11px;font-weight:700;color:#166534;margin-bottom:6px;text-transform:uppercase;letter-spacing:.4px;">📋 Instructions</div>
                <ol style="margin:0;padding-left:18px;font-size:12px;color:#166534;line-height:1.7;">
                    <?php $__currentLoopData = $instructions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $step): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li><?php echo e($step); ?></li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ol>
            </div>
            <?php endif; ?>

            
            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:4px;">
                <button
                    wire:click="<?php echo e($closeAction ?? '$set(\'showUpload\', false)'); ?>"
                    wire:loading.attr="disabled"
                    wire:target="<?php echo e($action ?? 'upload'); ?>"
                    class="btn btn-outline"
                    style="flex:1;justify-content:center;"
                    x-bind:disabled="uploading"
                    :style="uploading ? 'opacity:.4;cursor:not-allowed;' : ''"
                >Cancel</button>

                <button
                    wire:click="<?php echo e($action ?? 'upload'); ?>"
                    wire:loading.attr="disabled"
                    wire:target="<?php echo e($action ?? 'upload'); ?>"
                    class="btn btn-primary"
                    style="flex:2;justify-content:center;"
                    x-bind:disabled="uploading"
                    :disabled="uploading"
                >
                    <span wire:loading.remove wire:target="<?php echo e($action ?? 'upload'); ?>" x-show="!uploading">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        <?php echo e($buttonLabel ?? 'Import'); ?>

                    </span>
                    <span wire:loading wire:target="<?php echo e($action ?? 'upload'); ?>">
                        <svg class="animate-spin" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display:inline-block;vertical-align:middle;margin-right:5px;"><circle cx="12" cy="12" r="10" stroke-opacity=".2"/><path d="M12 2a10 10 0 0 1 10 10" stroke-linecap="round"/></svg>
                        Processing…
                    </span>
                </button>
            </div>

        </div>
    </div>
</div><?php /**PATH C:\xampp\htdocs\star_optimized_with_migrations\resources\views/livewire/maintenance/_upload-modal.blade.php ENDPATH**/ ?>