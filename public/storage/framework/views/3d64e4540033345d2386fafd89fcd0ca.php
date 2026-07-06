
<div
    x-data="{ uploading: false, progress: 0, fileName: '', isDragging: false }"
    x-on:livewire-upload-start="uploading = true; progress = 0"
    x-on:livewire-upload-finish="uploading = false; progress = 100"
    x-on:livewire-upload-error="uploading = false; progress = 0"
    x-on:livewire-upload-progress="progress = $event.detail.progress"
    style="position:fixed;inset:0;background:rgba(15,23,42,.62);backdrop-filter:blur(3px);z-index:1000;display:flex;align-items:center;justify-content:center;padding:16px;"
>
    <style>
        [x-cloak]{display:none!important;}
        .ux-upload-card{background:#fff;border-radius:18px;width:100%;max-width:620px;box-shadow:0 25px 70px rgba(0,0,0,.28);overflow:hidden;border:1px solid rgba(226,232,240,.9);}
        .ux-upload-header{padding:20px 24px 16px;border-bottom:1px solid var(--gray-100);display:flex;justify-content:space-between;align-items:flex-start;gap:16px;background:linear-gradient(135deg,#F8FAFC,#EFF6FF);}
        .ux-upload-title{font-size:18px;font-weight:900;color:var(--gray-800);letter-spacing:-.02em;}
        .ux-upload-subtitle{font-size:13px;color:var(--gray-500);margin-top:3px;line-height:1.45;}
        .ux-close{background:#fff;border:1px solid #E2E8F0;width:34px;height:34px;border-radius:10px;cursor:pointer;font-size:20px;color:var(--gray-600);display:flex;align-items:center;justify-content:center;box-shadow:0 4px 12px rgba(15,23,42,.06);}
        .ux-close:disabled{opacity:.35;cursor:not-allowed;}
        .ux-upload-body{padding:22px 24px;position:relative;}
        .ux-dropzone{border:2px dashed #CBD5E1;border-radius:16px;padding:22px;text-align:center;background:#F8FAFC;transition:.15s ease;position:relative;}
        .ux-dropzone:hover{border-color:var(--primary);background:#EFF6FF;}
        .ux-dropzone.dragging{border-color:var(--primary);background:#DBEAFE;transform:scale(.998);}
        .ux-dropzone input{position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:pointer;}
        .ux-upload-icon{width:46px;height:46px;border-radius:14px;background:#DBEAFE;color:var(--primary);display:flex;align-items:center;justify-content:center;margin:0 auto 10px;}
        .ux-file-name{margin-top:8px;font-size:12px;font-weight:800;color:#1E40AF;word-break:break-all;}
        .ux-progress-wrap{margin:16px 0;}
        .ux-progress{height:8px;background:#E2E8F0;border-radius:999px;overflow:hidden;}
        .ux-progress > div{height:100%;background:linear-gradient(90deg,var(--primary),var(--blue,#0EA5E9));border-radius:999px;transition:width .2s ease;}
        .ux-import-overlay{position:absolute;inset:0;background:rgba(255,255,255,.96);z-index:7;align-items:center;justify-content:center;text-align:center;padding:24px;}
        .ux-import-box{max-width:420px;margin:auto;}
        .ux-spin{animation:uxSpin .75s linear infinite;}
        @keyframes uxSpin{to{transform:rotate(360deg)}}
        .ux-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:16px;}
        .ux-actions .btn{border-radius:11px!important;justify-content:center;}
        .ux-safe-note{background:#EFF6FF;border:1px solid #BFDBFE;color:#1E40AF;border-radius:12px;padding:10px 12px;font-size:12px;font-weight:700;line-height:1.5;margin-top:14px;}
    </style>

    <div class="ux-upload-card">
        <div class="ux-upload-header">
            <div>
                <div class="ux-upload-title"><?php echo e($title ?? 'Upload File'); ?></div>
                <div class="ux-upload-subtitle"><?php echo e($subtitle ?? 'Upload an Excel or CSV file'); ?></div>
            </div>
            <button
                type="button"
                wire:click="<?php echo e($closeAction ?? '$set(\'showUpload\', false)'); ?>"
                wire:loading.attr="disabled"
                wire:target="<?php echo e($action ?? 'upload'); ?>"
                x-bind:disabled="uploading"
                class="ux-close"
                title="Close upload modal"
            >&times;</button>
        </div>

        <div class="ux-upload-body">
            <div
                wire:loading.flex
                wire:target="<?php echo e($action ?? 'upload'); ?>"
                class="ux-import-overlay"
            >
                <div class="ux-import-box">
                    <svg class="ux-spin" width="34" height="34" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="margin:0 auto 12px;color:var(--primary);"><circle cx="12" cy="12" r="10" stroke-opacity=".18" stroke-width="3"/><path d="M12 2a10 10 0 0 1 10 10" stroke-linecap="round" stroke-width="3"/></svg>
                    <div style="font-size:16px;font-weight:900;color:var(--gray-800);">Processing import…</div>
                    <div style="font-size:13px;color:var(--gray-500);margin-top:6px;line-height:1.55;">Please do not refresh, close, or click other buttons. Large files may take a few minutes while rows are validated and saved.</div>
                </div>
            </div>

            <div x-show="uploading" x-cloak class="ux-progress-wrap">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:7px;">
                    <span style="font-size:12px;font-weight:800;color:var(--primary);">Uploading file…</span>
                    <span style="font-size:12px;color:var(--gray-500);font-weight:700;" x-text="Math.round(progress) + '%' "></span>
                </div>
                <div class="ux-progress"><div :style="'width:' + progress + '%'"></div></div>
            </div>

            <div
                class="ux-dropzone"
                :class="isDragging ? 'dragging' : ''"
                x-on:dragenter.prevent="isDragging = true"
                x-on:dragover.prevent="isDragging = true"
                x-on:dragleave.prevent="isDragging = false"
                x-on:drop="isDragging = false"
            >
                <div class="ux-upload-icon">
                    <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                </div>
                <div style="font-size:14px;font-weight:900;color:var(--gray-800);">Choose file or drag it here</div>
                <div style="font-size:12px;color:var(--gray-500);margin-top:4px;">Accepted: <?php echo e($accept ?? '.xlsx, .xls, .csv'); ?></div>
                <div class="ux-file-name" x-show="fileName" x-text="fileName" x-cloak></div>
                <input
                    type="file"
                    wire:model="<?php echo e($fileModel ?? 'uploadFile'); ?>"
                    accept="<?php echo e($accept ?? '.xlsx,.xls,.csv'); ?>"
                    x-bind:disabled="uploading"
                    x-on:change="fileName = $event.target.files.length ? $event.target.files[0].name : ''"
                >
            </div>
            <?php $__errorArgs = [$fileModel ?? 'uploadFile'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                <div class="form-error" style="margin-top:8px;"><?php echo e($message); ?></div>
            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

            <?php if(!empty($columns)): ?>
            <div style="background:#FFF7ED;border:1px solid #FED7AA;border-radius:10px;padding:11px 12px;margin-top:14px;font-size:12px;color:#92400E;line-height:1.5;">
                <strong>Expected columns:</strong> <?php echo e($columns); ?>

            </div>
            <?php endif; ?>

            <?php if(!empty($instructions)): ?>
            <div style="background:#F0FDF4;border:1px solid #BBF7D0;border-radius:10px;padding:12px;margin-top:14px;">
                <div style="font-size:11px;font-weight:900;color:#166534;margin-bottom:6px;text-transform:uppercase;letter-spacing:.4px;">Import checklist</div>
                <ol style="margin:0;padding-left:18px;font-size:12px;color:#166534;line-height:1.7;">
                    <?php $__currentLoopData = $instructions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $step): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li><?php echo e($step); ?></li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ol>
            </div>
            <?php endif; ?>

            <div class="ux-safe-note">The page may look busy while the server imports rows. Wait for the success/error message before closing this modal.</div>

            <div class="ux-actions">
                <button
                    type="button"
                    wire:click="<?php echo e($closeAction ?? '$set(\'showUpload\', false)'); ?>"
                    wire:loading.attr="disabled"
                    wire:target="<?php echo e($action ?? 'upload'); ?>"
                    x-bind:disabled="uploading"
                    class="btn btn-outline"
                    style="flex:1;"
                >Cancel</button>

                <button
                    type="button"
                    wire:click="<?php echo e($action ?? 'upload'); ?>"
                    wire:loading.attr="disabled"
                    wire:target="<?php echo e($action ?? 'upload'); ?>"
                    x-bind:disabled="uploading"
                    class="btn btn-primary"
                    style="flex:2;"
                >
                    <span wire:loading.remove wire:target="<?php echo e($action ?? 'upload'); ?>" x-show="!uploading">
                        Import File
                    </span>
                    <span x-show="uploading" x-cloak>Uploading…</span>
                    <span wire:loading wire:target="<?php echo e($action ?? 'upload'); ?>">Processing…</span>
                </button>
            </div>
        </div>
    </div>
</div>
<?php /**PATH C:\xampp\htdocs\star_migrations_with_history_analytics\resources\views/livewire/maintenance/_upload-modal.blade.php ENDPATH**/ ?>