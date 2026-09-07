<div>
    
    <div class="flex-between page-header">
        <div>
            <div class="page-title">Upload SAP Scrap</div>
            <div class="page-subtitle">Step 1–2 · Import CSV/XLSX data from SAP, validate, and create bookings</div>
        </div>
        <button wire:click="downloadTemplate" class="btn btn-outline">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
            Download CSV Template
        </button>
    </div>

    
    <?php if($flashError): ?>
    <div class="alert alert-error mb-4">
        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
        <?php echo e($flashError); ?>

    </div>
    <?php endif; ?>

    
    <?php if($uploaded): ?>
    <div class="card mb-4" style="border-color:#BBF7D0;">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:16px;">
            <div style="width:34px;height:34px;background:#DCFCE7;border-radius:50%;display:flex;align-items:center;justify-content:center;">
                <svg width="17" height="17" fill="none" stroke="#16A34A" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            </div>
            <div>
                <div style="font-weight:800;font-size:15px;color:#166534;">Upload Complete</div>
                <div style="font-size:12px;color:#4ADE80;">Batch #<?php echo e($batchId); ?></div>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:18px;">
            <div style="background:var(--gray-50);border:1px solid var(--gray-200);border-radius:8px;padding:14px;text-align:center;">
                <div style="font-size:28px;font-weight:800;color:var(--primary);"><?php echo e($totalRows); ?></div>
                <div style="font-size:11px;color:var(--gray-500);text-transform:uppercase;letter-spacing:.5px;margin-top:2px;">Total Rows</div>
            </div>
            <div style="background:#F0FDF4;border:1px solid #BBF7D0;border-radius:8px;padding:14px;text-align:center;">
                <div style="font-size:28px;font-weight:800;color:#166534;"><?php echo e($validRows); ?></div>
                <div style="font-size:11px;color:var(--gray-500);text-transform:uppercase;letter-spacing:.5px;margin-top:2px;">Imported</div>
            </div>
            <div style="background:#FFFBEB;border:1px solid #FDE68A;border-radius:8px;padding:14px;text-align:center;">
                <div style="font-size:28px;font-weight:800;color:#92400E;"><?php echo e($skippedRows); ?></div>
                <div style="font-size:11px;color:var(--gray-500);text-transform:uppercase;letter-spacing:.5px;margin-top:2px;">Skipped / Errors</div>
            </div>
        </div>
        <?php if($validRows > 0): ?>
        <a href="<?php echo e(route('bookings.index')); ?>" class="btn btn-primary">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            View All Bookings
        </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    
    <?php if(count($uploadErrors) > 0): ?>
    <div class="card mb-4" style="border-color:#FECACA;">
        <div class="card-header">
            <div class="card-title" style="color:#B91C1C;">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display:inline;vertical-align:middle;margin-right:4px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                <?php echo e(count($uploadErrors)); ?> row(s) with issues
            </div>
        </div>
        <div style="max-height:240px;overflow-y:auto;">
            <table>
                <thead><tr>
                    <th style="width:60px;">Row</th>
                    <th style="width:80px;">Type</th>
                    <th>Error Message</th>
                </tr></thead>
                <tbody>
                <?php $__currentLoopData = $uploadErrors; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $err): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td style="font-weight:700;color:var(--gray-600);"><?php echo e($err['row']); ?></td>
                    <td>
                        <?php if($err['type'] === 'duplicate'): ?>
                            <span class="badge badge-warning">Duplicate</span>
                        <?php elseif($err['type'] === 'warning'): ?>
                            <span class="badge" style="background:#FFF7ED;color:#9A3412;">Warning</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Error</span>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:12.5px;color:var(--gray-600);"><?php echo e($err['error']); ?></td>
                </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 400px;gap:20px;align-items:start;">

        
        <div class="card">
            <div class="card-header">
                <div class="card-title">Select SAP Scrap File</div>
                <span class="badge badge-primary">CSV / XLSX / XLS · max 10MB</span>
            </div>

            
            <div
                style="border:2px dashed var(--gray-200);border-radius:10px;padding:40px 24px;text-align:center;cursor:pointer;transition:all .15s;margin-bottom:18px;"
                onclick="document.getElementById('scrap-file-input').click()"
                ondragover="event.preventDefault();this.style.borderColor='var(--blue)';this.style.background='#EFF6FF';"
                ondragleave="this.style.borderColor='var(--gray-200)';this.style.background='';"
                ondrop="event.preventDefault();this.style.borderColor='var(--gray-200)';this.style.background='';">

                <?php if($file): ?>
                <div style="width:44px;height:44px;background:#F0FDF4;border-radius:12px;display:flex;align-items:center;justify-content:center;margin:0 auto 10px;">
                    <svg width="22" height="22" fill="none" stroke="#16A34A" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div style="font-size:15px;font-weight:700;color:var(--primary);"><?php echo e($file->getClientOriginalName()); ?></div>
                <div style="font-size:12px;color:var(--gray-400);margin-top:4px;"><?php echo e(number_format($file->getSize()/1024, 1)); ?> KB · Ready to upload</div>
                <?php else: ?>
                <div style="width:44px;height:44px;background:var(--gray-100);border-radius:12px;display:flex;align-items:center;justify-content:center;margin:0 auto 10px;">
                    <svg width="22" height="22" fill="none" stroke="var(--gray-400)" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                </div>
                <div style="font-size:14px;font-weight:600;color:var(--gray-600);">Click to browse or drag & drop</div>
                <div style="font-size:12px;color:var(--gray-400);margin-top:3px;">Supports CSV, XLSX, XLS</div>
                <?php endif; ?>

                <input id="scrap-file-input" type="file" wire:model="file" accept=".csv,.xlsx,.xls" style="display:none;">
            </div>

            
            <div wire:loading wire:target="file" style="text-align:center;padding:8px 0;font-size:13px;color:var(--gray-500);">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="animation:spin 1s linear infinite;display:inline;margin-right:6px;"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
                Loading file…
            </div>

            <div style="display:flex;gap:10px;align-items:center;">
                <button wire:click="upload"
                    wire:loading.attr="disabled"
                    wire:target="upload"
                    <?php if(!$file): ?> disabled <?php endif; ?>
                    class="btn btn-primary">
                    <span wire:loading.remove wire:target="upload">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width:14px;height:14px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        Upload & Validate
                    </span>
                    <span wire:loading wire:target="upload" style="display:flex;align-items:center;gap:8px;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="animation:spin 1s linear infinite;"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
                        Processing…
                    </span>
                </button>
                <?php if($file): ?>
                <button wire:click="$set('file', null)" class="btn btn-outline btn-sm">Clear</button>
                <?php endif; ?>
            </div>

            
            <div wire:loading wire:target="upload" style="margin-top:14px;">
                <div style="background:var(--gray-100);border-radius:999px;height:4px;overflow:hidden;">
                    <div style="background:var(--blue);height:100%;border-radius:999px;animation:progressBar 1.5s ease-in-out infinite;"></div>
                </div>
                <div style="font-size:12px;color:var(--gray-500);margin-top:6px;text-align:center;">Validating and importing rows…</div>
            </div>
        </div>

        
        <div class="card" style="max-height:680px;overflow-y:auto;">
            <div class="card-header">
                <div class="card-title">Column Guide</div>
                <button wire:click="downloadTemplate" class="btn btn-blue btn-sm">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    Get Template
                </button>
            </div>

            <div style="font-size:12px;color:var(--gray-500);margin-bottom:12px;">
                Your file's first row must match these column headers exactly (case-insensitive).
            </div>

            <div style="display:flex;flex-direction:column;gap:1px;">
                <?php $__currentLoopData = $templateColumns; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $col): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div style="display:flex;align-items:flex-start;gap:8px;padding:7px 0;border-bottom:1px solid var(--gray-100);">
                    <div style="flex-shrink:0;margin-top:2px;">
                        <?php if($col['required']): ?>
                            <span style="width:16px;height:16px;background:#FEF2F2;border:1px solid #FECACA;border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:9px;font-weight:800;color:#B91C1C;">R</span>
                        <?php else: ?>
                            <span style="width:16px;height:16px;background:var(--gray-100);border:1px solid var(--gray-200);border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:9px;font-weight:700;color:var(--gray-400);">O</span>
                        <?php endif; ?>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <code style="font-size:11px;font-weight:700;color:var(--primary);display:block;"><?php echo e($col['col']); ?></code>
                        <div style="font-size:11px;color:var(--gray-500);"><?php echo e($col['desc']); ?></div>
                        <div style="font-size:10px;color:var(--gray-400);margin-top:1px;">e.g. <em><?php echo e($col['example']); ?></em></div>
                    </div>
                </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>

            <div style="margin-top:12px;padding:10px;background:#FFFBEB;border-radius:8px;border:1px solid #FDE68A;">
                <div style="font-size:11px;font-weight:700;color:#92400E;margin-bottom:4px;">⚠ Important</div>
                <ul style="font-size:11px;color:#78350F;padding-left:14px;line-height:1.6;">
                    <li><strong>R</strong> = Required · <strong>O</strong> = Optional</li>
                    <li><code>sales_organization</code> must start with <strong>1</strong></li>
                    <li>Dates must be <strong>YYYY-MM-DD</strong> format</li>
                    <li>Decimals use <strong>period (.)</strong> not comma</li>
                    <li>Duplicate rows (same DR + Item + Material + Storage) are rejected</li>
                </ul>
            </div>
        </div>
    </div>
</div>
<style>
@keyframes spin        { to { transform: rotate(360deg); } }
@keyframes progressBar { 0%{width:0%;margin-left:0} 50%{width:70%;margin-left:15%} 100%{width:10%;margin-left:100%} }
</style>
<?php /**PATH C:\Users\joshua.rolloque\Downloads\STAR_SYSTEM_updated_delivery\resources\views/livewire/booking/upload-scrap.blade.php ENDPATH**/ ?>