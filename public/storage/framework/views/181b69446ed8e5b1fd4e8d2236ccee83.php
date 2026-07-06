<div class="ux-page-shell">


<style>
    [x-cloak] { display: none !important; }
    .ux-page-shell { position: relative; }
    .page-header,
    .flex-between.page-header {
        background: linear-gradient(135deg, rgba(37,99,235,.08), rgba(14,165,233,.04));
        border: 1px solid rgba(148,163,184,.22);
        border-radius: 18px;
        padding: 18px 20px;
        margin-bottom: 18px;
        box-shadow: 0 12px 35px rgba(15,23,42,.05);
    }
    .page-title,
    .page-header h1 {
        letter-spacing: -.02em;
        line-height: 1.15;
    }
    .page-actions,
    .page-header > div:last-child {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        align-items: center;
    }
    .card {
        border: 1px solid rgba(148,163,184,.20) !important;
        box-shadow: 0 10px 30px rgba(15,23,42,.04);
        border-radius: 16px !important;
    }
    .filter-row,
    .card .filter-row,
    .card > div[style*="display:flex"] {
        align-items: center;
    }
    .form-control {
        border-radius: 10px !important;
        transition: border-color .15s ease, box-shadow .15s ease, background .15s ease;
    }
    .form-control:focus {
        border-color: var(--primary) !important;
        box-shadow: 0 0 0 3px rgba(37,99,235,.12) !important;
        outline: none !important;
    }
    .btn {
        border-radius: 10px !important;
        transition: transform .12s ease, box-shadow .12s ease, opacity .12s ease;
        align-items: center;
        gap: 6px;
    }
    .btn:not(:disabled):hover {
        transform: translateY(-1px);
        box-shadow: 0 8px 18px rgba(15,23,42,.10);
    }
    .btn:disabled {
        opacity: .62 !important;
        cursor: not-allowed !important;
        transform: none !important;
    }
    .table-wrap {
        border-radius: 14px;
        max-height: calc(100vh - 300px);
        overflow: auto !important;
    }
    table thead th,
    .table thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        background: #F8FAFC !important;
        box-shadow: inset 0 -1px 0 rgba(148,163,184,.25);
        white-space: nowrap;
    }
    table tbody tr,
    .table tbody tr {
        transition: background .12s ease, transform .12s ease;
    }
    table tbody tr:hover,
    .table tbody tr:hover {
        background: #F8FAFC !important;
    }
    .sortable:hover {
        color: var(--primary) !important;
        background: #EFF6FF !important;
    }
    .badge {
        border-radius: 999px !important;
        padding: 4px 9px !important;
        font-weight: 800 !important;
        letter-spacing: .01em;
    }
    .ux-livewire-bar {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        z-index: 10050;
        background: linear-gradient(90deg, var(--primary), var(--blue, #0EA5E9), var(--primary));
        background-size: 200% 100%;
        animation: uxBar 1s linear infinite;
    }
    .ux-livewire-chip {
        position: fixed;
        right: 18px;
        bottom: 18px;
        z-index: 10049;
        background: #0F172A;
        color: #fff;
        border-radius: 999px;
        padding: 10px 14px;
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 12px;
        font-weight: 800;
        box-shadow: 0 16px 40px rgba(15,23,42,.25);
    }
    .ux-spinner {
        width: 14px;
        height: 14px;
        border: 2px solid rgba(255,255,255,.35);
        border-top-color: #fff;
        border-radius: 999px;
        animation: uxSpin .7s linear infinite;
    }
    @keyframes uxBar { from { background-position: 0 0; } to { background-position: 200% 0; } }
    @keyframes uxSpin { to { transform: rotate(360deg); } }
    @media (max-width: 768px) {
        .page-header,
        .flex-between.page-header {
            align-items: stretch !important;
        }
        .page-actions,
        .page-header > div:last-child {
            width: 100%;
        }
        .page-actions .btn,
        .page-header > div:last-child .btn {
            flex: 1 1 145px;
            justify-content: center;
        }
        .filter-row,
        .card .filter-row,
        .card > div[style*="display:flex"] {
            flex-direction: column;
            align-items: stretch !important;
        }
        .filter-row .form-control,
        .card .filter-row .form-control,
        .card > div[style*="display:flex"] .form-control {
            max-width: none !important;
            width: 100% !important;
        }
    }
</style>

<!-- <div wire:loading.delay class="ux-livewire-bar"></div>
<div wire:loading.delay.flex class="ux-livewire-chip">
    <span class="ux-spinner"></span>
    <span>Working… please wait</span>
</div> -->



<?php if(session('success')): ?>
<div style="background:#D1FAE5;border:1px solid #6EE7B7;border-radius:8px;padding:12px 16px;margin-bottom:16px;color:#065F46;font-size:13px;font-weight:600;display:flex;align-items:center;gap:8px;">
    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
    <?php echo e(session('success')); ?>

</div>
<?php endif; ?>

    <div class="flex-between page-header">
        <div>
            <h1 class="page-title">Material Maintenance</h1>
            <p class="page-subtitle">Manage materials — matches SAP Material sheet (Material Number, Description, Bun, Brand)</p>
        </div>
        <div style="display:flex;gap:8px; flex-wrap:wrap;">
            <button wire:click="downloadTemplate" wire:loading.attr="disabled" class="btn btn-outline" style="font-size:13px;">
                <span wire:loading.remove wire:target="downloadTemplate">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    Download Template
                </span>
                <span wire:loading wire:target="downloadTemplate">
                    <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Downloading...
                </span>
            </button>
            <button wire:click="openUploadModal" wire:loading.attr="disabled" wire:target="openUploadModal" class="btn btn-outline" style="font-size:13px;">
                <span wire:loading.remove wire:target="openUploadModal">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                    Upload Excel
                </span>
                <span wire:loading wire:target="openUploadModal">
                    <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Proceeding...
                </span>
            </button>
            <button wire:click="openCreate" wire:loading.attr="disabled" wire:target="openCreate" class="btn btn-primary">
                <span wire:loading.remove wire:target="openCreate">+ Add Material</span>
                <span wire:loading wire:target="openCreate">
                    <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Loading...
                </span>
            </button>
        </div>
    </div>

    <div class="card mb-4">
        <div style="display:flex;gap:12px;flex-wrap:wrap; align-items:center;">
            <input wire:model.lazy="search" type="text" placeholder="Search material code, description, or brand…" class="form-control" style="max-width:300px;">
            <select wire:model="filterCat" class="form-control" style="max-width:200px;">
                <option value="">All Categories</option>
                <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($cat); ?>"><?php echo e($cat); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <select wire:model="perPage" class="form-control" style="max-width:100px;">
                <option value="10">10 rows</option>
                <option value="25">25 rows</option>
                <option value="50">50 rows</option>
                <option value="100">100 rows</option>
            </select>
        </div>
    </div>

    <div class="card" style="padding:0;overflow:hidden;">
        <div class="table-wrap" style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse; min-width:800px;">
                <thead>
                    <tr>
                        <th class="sortable" wire:click="sortBy('material_code')" style="cursor:pointer;">
                            Material Number
                            <?php if($sortField === 'material_code'): ?>
                                <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('material_description')" style="cursor:pointer;">
                            Material Description
                            <?php if($sortField === 'material_description'): ?>
                                <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('unit_of_measure')" style="cursor:pointer;">
                            Bun (UoM)
                            <?php if($sortField === 'unit_of_measure'): ?>
                                <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('brand')" style="cursor:pointer;">
                            Brand
                            <?php if($sortField === 'brand'): ?>
                                <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('category')" style="cursor:pointer;">
                            Brand (V)
                            <?php if($sortField === 'category'): ?>
                                <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th>Plant</th>
                        <th class="sortable" wire:click="sortBy('is_active')" style="cursor:pointer;">
                            Status
                            <?php if($sortField === 'is_active'): ?>
                                <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                            <?php endif; ?>
                        </th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td style="font-weight:700;font-family:monospace;font-size:12px;color:var(--primary);"><?php echo e($p->material_code); ?></td>
                        <td style="font-size:13px;"><?php echo e($p->material_description); ?></td>
                        <td style="font-size:12px;font-weight:600;"><?php echo e($p->unit_of_measure); ?></td>
                        <td style="font-size:12px;"><?php echo e($p->brand); ?></td>
                        <td style="font-size:12px;color:var(--gray-500);"><?php echo e($p->category); ?></td>
                        <td style="font-size:12px;color:var(--gray-400);"><?php echo e($p->storage_location ?? '—'); ?></td>
                        <td>
                            <span class="badge <?php echo e($p->is_active ? 'badge-success' : 'badge-danger'); ?>">
                                <?php echo e($p->is_active ? 'Active' : 'Inactive'); ?>

                            </span>
                        </td>
                        <td>
                            <div style="display:flex;gap:6px; flex-wrap:wrap;">

                                
                                <button wire:click="openEdit(<?php echo e($p->id); ?>)"
                                        wire:loading.attr="disabled"
                                        class="btn btn-outline btn-sm">
                                    <span wire:loading.remove wire:target="openEdit(<?php echo e($p->id); ?>)">Edit</span>
                                    <span wire:loading wire:target="openEdit(<?php echo e($p->id); ?>)">
                                        <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                        </svg>
                                        Loading...
                                    </span>
                                </button>

                                
                                <button wire:click="confirmDelete(<?php echo e($p->id); ?>)"
                                        wire:loading.attr="disabled"
                                        class="btn btn-danger btn-sm">
                                    <span wire:loading.remove wire:target="confirmDelete(<?php echo e($p->id); ?>)">Delete</span>
                                    <span wire:loading wire:target="confirmDelete(<?php echo e($p->id); ?>)">
                                        <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                        </svg>
                                        Loading...
                                    </span>
                                </button>

                            </div>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="8" style="text-align:center;padding:40px;color:var(--gray-400);">
                            No materials found.
                            <button wire:click="openCreate" wire:loading.attr="disabled" style="color:var(--primary);background:none;border:none;cursor:pointer;font-size:13px;">Add the first one →</button>
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        
        <?php if($products->hasPages()): ?>
        <div style="padding:16px 20px;border-top:1px solid var(--gray-100); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <div style="font-size:12px; color:var(--gray-500);">
                Showing <?php echo e($products->firstItem()); ?> to <?php echo e($products->lastItem()); ?> of <?php echo e($products->total()); ?> results
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                
                <?php if($products->onFirstPage()): ?>
                    <button class="btn btn-outline btn-sm" disabled style="opacity:0.5; cursor:not-allowed;">Previous</button>
                <?php else: ?>
                    <button wire:click="previousPage" wire:loading.attr="disabled" class="btn btn-outline btn-sm">Previous</button>
                <?php endif; ?>

                
                <?php $__currentLoopData = $products->getUrlRange(max(1, $products->currentPage() - 2), min($products->lastPage(), $products->currentPage() + 2)); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $page => $url): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php if($page == $products->currentPage()): ?>
                        <button class="btn btn-primary btn-sm" style="min-width:36px;" disabled><?php echo e($page); ?></button>
                    <?php else: ?>
                        <button wire:click="gotoPage(<?php echo e($page); ?>)" wire:loading.attr="disabled" class="btn btn-outline btn-sm" style="min-width:36px;"><?php echo e($page); ?></button>
                    <?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                
                <?php if($products->hasMorePages()): ?>
                    <button wire:click="nextPage" wire:loading.attr="disabled" class="btn btn-outline btn-sm">Next</button>
                <?php else: ?>
                    <button class="btn btn-outline btn-sm" disabled style="opacity:0.5; cursor:not-allowed;">Next</button>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    
    <?php if($showUpload): ?>
    <div style="position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:1000;display:flex;align-items:center;justify-content:center;padding:16px;" wire:click.self="$set('showUpload', false)">
        <div style="background:#fff;border-radius:14px;width:100%;max-width:550px;box-shadow:0 20px 60px rgba(0,0,0,.2);">
            <div style="padding:20px 24px 16px;border-bottom:1px solid var(--gray-100);display:flex;justify-content:space-between;align-items:center;">
                <div>
                    <div style="font-size:18px;font-weight:800;">Upload Materials</div>
                    <div style="font-size:13px;color:var(--gray-400);margin-top:2px;">Upload Excel file with product data</div>
                </div>
                <button wire:click="$set('showUpload', false)" wire:loading.attr="disabled" style="background:var(--gray-100);border:none;width:32px;height:32px;border-radius:8px;cursor:pointer;font-size:18px;">&times;</button>
            </div>
            <div style="padding:20px 24px;">
                <div class="form-group">
                    <label class="form-label">Excel File (.xlsx, .xls, .csv) <span class="required">*</span></label>
                    <input type="file" wire:model="uploadFile" class="form-control" accept=".xlsx,.xls,.csv">
                    <?php $__errorArgs = ['uploadFile'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div style="background:#F0FDF4;border:1px solid #BBF7D0;border-radius:8px;padding:12px;margin:16px 0;">
                    <div style="font-size:12px;font-weight:700;color:#166534;margin-bottom:6px;">📋 Instructions:</div>
                    <ul style="margin:0;padding-left:20px;font-size:12px;color:#166534;">
                        <li>1. Click "Download Template" first to get the correct format</li>
                        <li>2. Fill in product data in the template</li>
                        <li>3. Upload the file here</li>
                        <li>4. System will create new products or update existing ones by Material Number</li>
                    </ul>
                </div>

                <div style="display:flex;gap:12px;margin-top:20px; flex-wrap:wrap;">
                    <button wire:click="$set('showUpload', false)" wire:loading.attr="disabled" class="btn btn-outline" style="flex:1;">Cancel</button>
                    <button wire:click="uploadProducts" wire:loading.attr="disabled" class="btn btn-primary" style="flex:1;">
                        <span wire:loading.remove wire:target="uploadProducts">Upload</span>
                        <span wire:loading wire:target="uploadProducts">
                            <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            Uploading...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    
    <?php if($showForm): ?>
    <div class="modal-backdrop" wire:click.self="$set('showForm', false)">
        <div class="modal-box" style="max-width:560px; width:90%; max-height:90vh; overflow-y:auto;">
            <div class="modal-title"><?php echo e($editId ? 'Edit Material' : 'Add Material'); ?></div>
            <div class="modal-subtitle">Fields match the SAP Material sheet columns</div>
            <div class="grid-2" style="margin-top:16px;gap:12px; display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr));">
                <div>
                    <label class="form-label">Material Number <span class="required">*</span></label>
                    <input wire:model.defer="material_code" type="text" class="form-control" placeholder="Material code">
                    <?php $__errorArgs = ['material_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div>
                    <label class="form-label">BUN (Unit of Measure) <span class="required">*</span></label>
                    <input wire:model.defer="unit_of_measure" type="text" class="form-control" placeholder="e.g. PC, UNIT, PAC, BOX, RL">
                    <div style="font-size:11px; color:var(--gray-400); margin-top:4px;">Enter the unit of measure (e.g., PC, PAC, RL, BOX, SET, EA).</div>
                    <?php $__errorArgs = ['unit_of_measure'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div class="col-span-2">
                    <label class="form-label">Material Description <span class="required">*</span></label>
                    <input wire:model.defer="material_description" type="text" class="form-control" placeholder="Full material description">
                    <?php $__errorArgs = ['material_description'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div>
                    <label class="form-label">Brand <span class="required">*</span></label>
                    <input wire:model.defer="brand" type="text" class="form-control" placeholder="e.g. STANLEY, RIDGID">
                    <div style="font-size:11px; color:var(--gray-400); margin-top:4px;">Enter the brand (e.g., WESTINGHOUSE, DEWALT, SHOP-VAC).</div>
                    <?php $__errorArgs = ['brand'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div>
                    <label class="form-label">Brand (V) <span class="required">*</span></label>
                    <input wire:model.defer="category" type="text" class="form-control" placeholder="e.g. STANLEY POWERTOOLS">
                    <div style="font-size:11px; color:var(--gray-400); margin-top:4px;">Enter the brand(v) (e.g. RIDGID, PIONEER, WH LIGHTING).</div>
                    <?php $__errorArgs = ['category'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div>
                    <label class="form-label">Warehouse Location <span class="required">*</span></label>
                    <input wire:model.defer="storage_location" type="text" class="form-control" placeholder="e.g. 1001">
                    <?php $__errorArgs = ['storage_location'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div class="col-span-2">
                    <label class="form-label">Notes</label>
                    <textarea wire:model.defer="notes" class="form-control" rows="2" placeholder="Optional notes…" style="resize:vertical;"></textarea>
                </div>
                <div style="display:flex;align-items:center;gap:8px;">
                    <input wire:model.defer="is_active" type="checkbox" id="prod_active" style="accent-color:var(--primary);width:15px;height:15px;">
                    <label for="prod_active" style="font-size:13px;cursor:pointer;">Active</label>
                </div>
            </div>
            <div style="display:flex;gap:10px;margin-top:20px; flex-wrap:wrap;">
                <button wire:click="promptSave" wire:loading.attr="disabled" wire:target="promptSave" class="btn btn-primary" style="min-width:80px;">
                    <span wire:loading.remove wire:target="promptSave"><?php echo e($editId ? 'Update' : 'Save'); ?></span>
                    <span wire:loading wire:target="promptSave">
                        <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        Saving...
                    </span>
                </button>
                <button wire:click="$set('showForm', false)" wire:loading.attr="disabled" wire:target="$set('showForm', false)" class="btn btn-outline" style="min-width:70px;">
                    <span wire:loading.remove wire:target="$set('showForm', false)">Cancel</span>
                    <span wire:loading wire:target="$set('showForm', false)">
                        <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        Cancelling...
                    </span>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    
    <?php if($showSaveConfirm): ?>
    <div class="modal-backdrop" wire:click.self="cancelSave">
        <div class="modal-box" style="max-width:400px; width:90%;">
            <div class="modal-title"><?php echo e($confirmTitle); ?></div>
            <p style="color:var(--gray-500);font-size:14px;margin:10px 0 20px;"><?php echo $confirmMessage; ?></p>
            <div style="display:flex;gap:10px; flex-wrap:wrap;">
                <button wire:click="save" wire:loading.attr="disabled" class="btn btn-primary" style="min-width:120px;">
                    <span wire:loading.remove wire:target="save">Yes, Confirm</span>
                    <span wire:loading wire:target="save">
                        <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        Saving...
                    </span>
                </button>
                <button wire:click="cancelSave" wire:loading.attr="disabled" class="btn btn-outline" style="min-width:70px;">Cancel</button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    
    <?php if($showDeleteConfirm): ?>
    <div class="modal-backdrop" wire:click.self="cancelDelete">
        <div class="modal-box" style="max-width:400px; width:90%;">
            <div class="modal-title" style="color:var(--accent);"><?php echo e($confirmTitle); ?></div>
            <p style="color:var(--gray-500);font-size:14px;margin:10px 0 20px;"><?php echo $confirmMessage; ?></p>
            <div style="display:flex;gap:10px; flex-wrap:wrap;">
                <button wire:click="deleteProduct" wire:loading.attr="disabled" wire:target="deleteProduct" class="btn btn-danger" style="flex:1; min-width:120px;">
                    <span wire:loading.remove wire:target="deleteProduct">Yes, Delete</span>
                    <span wire:loading wire:target="deleteProduct">
                        <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        Deleting...
                    </span>
                </button>
                <button wire:click="cancelDelete" wire:loading.attr="disabled" wire:target="cancelDelete" class="btn btn-outline">
                <span wire:loading.remove wire:target="cancelDelete">Cancel</span>
                <span wire:loading wire:target="cancelDelete">
                    <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Cancelling...
                </span>
            </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <style>
        .required {
            color: #DC2626;
            font-weight: 700;
        }
        button:disabled {
            opacity: 0.6;
            cursor: wait !important;
        }
        .sortable:hover {
            background-color: var(--gray-50);
            cursor: pointer;
        }
        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }
        }
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .animate-spin {
            animation: spin 1s linear infinite;
            display: inline-block;
        }
    </style>
</div><?php /**PATH C:\xampp\htdocs\star_migrations\resources\views/livewire/maintenance/product-list.blade.php ENDPATH**/ ?>