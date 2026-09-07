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

<?php if(session('warning')): ?>
<div style="background:#FFFBEB;border:1px solid #FCD34D;border-radius:8px;padding:12px 16px;margin-bottom:16px;color:#92400E;font-size:13px;font-weight:600;display:flex;align-items:flex-start;gap:8px;">
    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink:0;margin-top:1px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
    <?php echo e(session('warning')); ?>

</div>
<?php endif; ?>

<?php if(session('error')): ?>
<div style="background:#FEF2F2;border:1px solid #FECACA;border-radius:8px;padding:12px 16px;margin-bottom:16px;color:#991B1B;font-size:13px;font-weight:600;display:flex;align-items:center;gap:8px;">
    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
    <?php echo e(session('error')); ?>

</div>
<?php endif; ?>

<div class="flex-between page-header" style="flex-wrap:wrap;gap:12px;">
    <div>
        <h1 class="page-title">List Price Maintenance</h1>
        <p class="page-subtitle">Manage ZSLP list prices per pillar and material — matches SAP List Price sheet</p>
    </div>
    <div class="page-actions">
        <button wire:click="downloadTemplate" wire:loading.attr="disabled" wire:target="downloadTemplate" class="btn btn-outline">
            <span wire:loading.remove wire:target="downloadTemplate">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Download Template
            </span>
            <span wire:loading wire:target="downloadTemplate">
                <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                Downloading...
            </span>
        </button>
        <button wire:click="openUploadModal" wire:loading.attr="disabled" wire:target="openUploadModal" class="btn btn-outline">
            <span wire:loading.remove wire:target="openUploadModal">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                Upload Excel
            </span>
            <span wire:loading wire:target="openUploadModal">
                <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                Proceeding...
            </span>
        </button>
        <button wire:click="openCreateModal" wire:loading.attr="disabled" wire:target="openCreateModal" class="btn btn-primary">
            <span wire:loading.remove wire:target="openCreateModal">+ Add Price</span>
            <span wire:loading wire:target="openCreateModal">
                <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                Loading...
            </span>
        </button>
    </div>
</div>


<div style="background:#EFF6FF;border:1px solid #BFDBFE;border-radius:10px;padding:12px 16px;margin-bottom:16px;font-size:13px;color:#1E40AF;display:flex;align-items:center;gap:10px;">
    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    These are <strong>ZSLP (CBK List Prices)</strong>. They are auto-applied when creating sales documents. The Amount column corresponds to the unit selling price per UoM.
</div>

<div class="card mb-4">
    <div class="filter-row">
        <input wire:model.lazy="search" type="text" placeholder="Search material code or description…" class="form-control" style="max-width:280px;">
        <select wire:model="filterPillar" class="form-control" style="max-width:220px;">
            <option value="">All Pillars</option>
            <?php $__currentLoopData = $filterPillars; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $fp): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($fp->pillar_number); ?>"><?php echo e($fp->pillar_number); ?> – <?php echo e($fp->pillar_name); ?></option>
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
        <table class="table" style="min-width:1000px;">
            <thead>
                <tr>
                    <th class="sortable" wire:click="sortBy('pillar_number')" style="cursor:pointer;">
                        Pillar
                        <?php if($sortField === 'pillar_number'): ?> <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span> <?php endif; ?>
                    </th>
                    <th class="sortable" wire:click="sortBy('pillar_name')" style="cursor:pointer;">
                        Pillar Name
                        <?php if($sortField === 'pillar_name'): ?> <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span> <?php endif; ?>
                    </th>
                    <th class="sortable" wire:click="sortBy('material_code')" style="cursor:pointer;">
                        Material
                        <?php if($sortField === 'material_code'): ?> <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span> <?php endif; ?>
                    </th>
                    <th>Description</th>
                    <th class="sortable" wire:click="sortBy('unit_of_measure')" style="cursor:pointer;">
                        UoM
                        <?php if($sortField === 'unit_of_measure'): ?> <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span> <?php endif; ?>
                    </th>
                    <th style="text-align:right;" class="sortable" wire:click="sortBy('unit_price')" style="cursor:pointer;">
                        Amount (ZSLP)
                        <?php if($sortField === 'unit_price'): ?> <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span> <?php endif; ?>
                    </th>
                    <th class="sortable" wire:click="sortBy('effective_from')" style="cursor:pointer;">
                        Valid From
                        <?php if($sortField === 'effective_from'): ?> <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span> <?php endif; ?>
                    </th>
                    <th class="sortable" wire:click="sortBy('effective_to')" style="cursor:pointer;">
                        Valid To
                        <?php if($sortField === 'effective_to'): ?> <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span> <?php endif; ?>
                    </th>
                    <th class="sortable" wire:click="sortBy('is_active')" style="cursor:pointer;">
                        Status
                        <?php if($sortField === 'is_active'): ?> <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span> <?php endif; ?>
                    </th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $prices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td><span class="badge badge-primary" style="font-size:11px;"><?php echo e($p->pillar_number ?? '—'); ?></span></td>
                    <td style="font-size:12px;"><?php echo e($p->pillar_name ?? '—'); ?></td>
                    <td style="font-weight:700;font-family:monospace;font-size:12px;color:var(--primary);"><?php echo e($p->material_code); ?></td>
                    <td style="font-size:12px;color:var(--gray-600);"><?php echo e($p->material_description ?? '—'); ?></td>
                    <td style="font-size:12px;"><?php echo e($p->unit_of_measure ?? 'PC'); ?></td>
                    <td style="text-align:right;font-weight:700;font-size:13px;"><?php echo e(number_format($p->unit_price, 2)); ?></td>
                    <td style="font-size:12px;">
                        <?php echo e($p->effective_from ? date('m/d/Y', strtotime($p->effective_from)) : '—'); ?>

                    </td>
                    <td style="font-size:12px;color:var(--gray-500);">
                        <?php if($p->effective_to && $p->effective_to != '9999-12-31' && $p->effective_to != '9999-12-31 00:00:00'): ?>
                            <?php echo e(date('m/d/Y', strtotime($p->effective_to))); ?>

                        <?php else: ?>
                            <span style="color:var(--gray-300);">No expiry</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge <?php echo e($p->is_active ? 'badge-success' : 'badge-gray'); ?>">
                            <?php echo e($p->is_active ? 'Active' : 'Inactive'); ?>

                        </span>
                    </td>
                    <td>
                        <div style="display:flex;gap:6px; flex-wrap:wrap;">
                            <button wire:click="openEdit(<?php echo e($p->id); ?>)" wire:loading.attr="disabled" wire:target="openEdit(<?php echo e($p->id); ?>)" class="btn btn-outline btn-sm">
                                <span wire:loading.remove wire:target="openEdit(<?php echo e($p->id); ?>)">Edit</span>
                                <span wire:loading wire:target="openEdit(<?php echo e($p->id); ?>)">
                                    <svg class="animate-spin inline mr-1" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                    </svg>
                                    Loading...
                                </span>
                            </button>
                            <!-- <button wire:click="confirmDelete(<?php echo e($p->id); ?>)" wire:loading.attr="disabled" wire:target="confirmDelete(<?php echo e($p->id); ?>)" class="btn btn-danger btn-sm">
                                <span wire:loading.remove wire:target="confirmDelete(<?php echo e($p->id); ?>)">Delete</span>
                                <span wire:loading wire:target="confirmDelete(<?php echo e($p->id); ?>)">
                                    <svg class="animate-spin inline mr-1" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                    </svg>
                                    Deleting...
                                </span>
                            </button> -->
                        </div>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="10" style="text-align:center;padding:40px;color:var(--gray-400);">
                    No price records.
                    <button wire:click="openCreateModal" wire:loading.attr="disabled" wire:target="openCreateModal" style="color:var(--primary);background:none;border:none;cursor:pointer;font-size:13px;">Add first price →</button>
                </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    
    <?php if($prices->hasPages()): ?>
    <div style="padding:16px 20px;border-top:1px solid var(--gray-100); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
        <div style="font-size:12px; color:var(--gray-500);">
            Showing <?php echo e($prices->firstItem()); ?> to <?php echo e($prices->lastItem()); ?> of <?php echo e($prices->total()); ?> results
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <?php if($prices->onFirstPage()): ?>
                <button class="btn btn-outline btn-sm" disabled style="opacity:0.5; cursor:not-allowed;">Previous</button>
            <?php else: ?>
                <button wire:click="previousPage" wire:loading.attr="disabled" class="btn btn-outline btn-sm">Previous</button>
            <?php endif; ?>

            <?php $__currentLoopData = $prices->getUrlRange(max(1, $prices->currentPage() - 2), min($prices->lastPage(), $prices->currentPage() + 2)); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $page => $url): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if($page == $prices->currentPage()): ?>
                    <button class="btn btn-primary btn-sm" style="min-width:36px;" disabled><?php echo e($page); ?></button>
                <?php else: ?>
                    <button wire:click="gotoPage(<?php echo e($page); ?>)" class="btn btn-outline btn-sm" style="min-width:36px;"><?php echo e($page); ?></button>
                <?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

            <?php if($prices->hasMorePages()): ?>
                <button wire:click="nextPage" wire:loading.attr="disabled" class="btn btn-outline btn-sm">Next</button>
            <?php else: ?>
                <button class="btn btn-outline btn-sm" disabled style="opacity:0.5; cursor:not-allowed;">Next</button>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>


<?php if($showForm): ?>
<div class="modal-backdrop" wire:click.self="$set('showForm',false)">
    <div class="modal-box" style="max-width:640px; width:90%; max-height:90vh; overflow-y:auto;">
        <div class="modal-title"><?php echo e($editId ? 'Edit List Price' : 'Add List Price'); ?></div>
        <div class="modal-subtitle">Enter price matching the SAP List Price sheet format</div>

        <div class="grid-2" style="margin-top:16px;gap:12px; display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr));">
            <div>
                <label class="form-label">Pillar <span class="required">*</span></label>
                <div style="display:flex;gap:8px;align-items:center; flex-wrap:wrap;">
                    <select wire:model="pillar_number" class="form-control" style="max-width:200px;">
                        <?php $__currentLoopData = $pillarsList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pillar): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($pillar->pillar_number); ?>"><?php echo e($pillar->pillar_number); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <span style="font-size:12px;color:var(--gray-500);"><?php echo e($pillar_name ?: '—'); ?></span>
                </div>
                <?php $__errorArgs = ['pillar_number'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div>
                <label class="form-label">Pillar Name</label>
                <input type="text"
                    class="form-control"
                    value="<?php echo e($pillar_name); ?>"
                    readonly
                    disabled
                    style="background: var(--gray-50); cursor: not-allowed; color: var(--gray-700);">
                <div style="font-size: 11px; color: var(--gray-500); margin-top: 6px; display: flex; align-items: center; gap: 6px;">
                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Auto-filled from selected pillar
                </div>
            </div>
            <div>
                <label class="form-label">Material Code <span class="required">*</span></label>
                <div style="position: relative;">
                    <input wire:model.debounce.300ms="material_search"
                        type="text"
                        class="form-control"
                        placeholder="Start typing material code or description..."
                        autocomplete="off"
                        <?php echo e($editId ? 'disabled' : ''); ?>>
                    <input type="hidden" wire:model="material_code">

                    <?php if(!$editId && $showMatSuggest && !empty($materialSuggestions)): ?>
                    <div style="position: absolute; top: 100%; left: 0; right: 0; background: white; border: 1px solid var(--gray-200); border-radius: 8px; max-height: 250px; overflow-y: auto; z-index: 1000; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                        <?php $__currentLoopData = $materialSuggestions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $suggestion): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div style="padding: 10px 12px; cursor: pointer; border-bottom: 1px solid var(--gray-100);"
                            wire:click="selectMaterial('<?php echo e($suggestion['material_code']); ?>', '<?php echo e($suggestion['unit_of_measure'] ?? ''); ?>')"
                            onmouseover="this.style.background='#F8FAFC'"
                            onmouseout="this.style.background='white'">
                            <div style="font-weight: 600; font-size: 13px;"><?php echo e($suggestion['material_code']); ?></div>
                            <div style="font-size: 11px; color: var(--gray-500);"><?php echo e($suggestion['material_description'] ?? ''); ?></div>
                            <div style="font-size: 10px; color: var(--gray-400);">UoM: <?php echo e($suggestion['unit_of_measure'] ?? 'PC'); ?> | Brand: <?php echo e($suggestion['brand'] ?? 'N/A'); ?></div>
                        </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php $__errorArgs = ['material_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                <?php if($editId): ?>
                <div style="font-size: 11px; color: var(--gray-400); margin-top: 4px;">Material code cannot be changed after creation.</div>
                <?php endif; ?>
            </div>
            <div>
                <label class="form-label">UoM <span class="required">*</span></label>
                <input type="text"
                    wire:model="unit_of_measure"
                    class="form-control"
                    readonly
                    disabled
                    style="background: var(--gray-50); cursor: not-allowed; color: var(--gray-700);">
                <div style="font-size: 11px; color: var(--gray-500); margin-top: 6px; display: flex; align-items: center; gap: 6px;">
                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Auto-filled from selected material
                </div>
                <?php $__errorArgs = ['unit_of_measure'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div>
                <label class="form-label">Amount (ZSLP) <span class="required">*</span></label>
                <input wire:model.defer="unit_price" type="number" step="0.01" min="0" class="form-control" placeholder="0.00">
                <?php $__errorArgs = ['unit_price'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div></div>
            <div>
                <label class="form-label">Valid From <span class="required">*</span></label>
                <input wire:model.defer="effective_from" type="date" class="form-control">
                <?php $__errorArgs = ['effective_from'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div>
                <label class="form-label">Valid To</label>
                <input wire:model.defer="effective_to" type="date" class="form-control">
                <div style="font-size:11px;color:var(--gray-400);margin-top:2px;">Leave 9999-12-31 for no expiry</div>
            </div>
        </div>

        <details style="margin-top:16px;border:1px solid var(--gray-200);border-radius:8px;padding:12px;">
            <summary style="font-size:12px;font-weight:700;cursor:pointer;color:var(--gray-600);text-transform:uppercase;letter-spacing:.4px;">
                Discount Limits & Margin (Optional / Advanced)
            </summary>
            <div class="grid-2" style="margin-top:12px;gap:12px; display:grid; grid-template-columns:repeat(auto-fit, minmax(180px,1fr));">
                <div>
                    <label class="form-label">Margin Limit %</label>
                    <input wire:model.defer="margin_limit" type="number" step="0.01" min="0" max="100" class="form-control">
                </div>
                <div>
                    <label class="form-label">ZDS1 Max %</label>
                    <input wire:model.defer="discount_zds1_max" type="number" step="0.01" min="0" max="100" class="form-control">
                </div>
                <div>
                    <label class="form-label">ZDS2 Max %</label>
                    <input wire:model.defer="discount_zds2_max" type="number" step="0.01" min="0" max="100" class="form-control">
                </div>
                <div>
                    <label class="form-label">ZDS3 Max %</label>
                    <input wire:model.defer="discount_zds3_max" type="number" step="0.01" min="0" max="100" class="form-control">
                </div>
                <div class="col-span-2">
                    <label class="form-label">Notes</label>
                    <textarea wire:model.defer="notes" class="form-control" rows="2" style="resize:vertical;"></textarea>
                </div>
            </div>
        </details>

        <div style="display:flex;align-items:center;gap:8px;margin-top:14px;">
            <input wire:model.defer="is_active" type="checkbox" id="price_active" style="accent-color:var(--primary);width:15px;height:15px;">
            <label for="price_active" style="font-size:13px;cursor:pointer;">Active (deactivates previous price for same material + pillar)</label>
        </div>

        
        <div style="display:flex;gap:10px;margin-top:18px; flex-wrap:wrap; justify-content:flex-start;">
            <button wire:click="promptSave" wire:loading.attr="disabled" wire:target="promptSave" class="btn btn-primary" style="min-width:80px;">
                <span wire:loading.remove wire:target="promptSave"><?php echo e($editId ? 'Update' : 'Save'); ?></span>
                <span wire:loading wire:target="promptSave">
                    <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Saving...
                </span>
            </button>
            <button wire:click="$set('showForm',false)" wire:loading.attr="disabled" wire:target="$set('showForm',false)" class="btn btn-outline" style="min-width:70px;">
                <span wire:loading.remove wire:target="$set('showForm',false)">Cancel</span>
                <span wire:loading wire:target="$set('showForm',false)">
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


<?php if($showUpload): ?>
<?php echo $__env->make('livewire.maintenance._upload-modal', [
    'title'       => 'Upload List Prices',
    'subtitle'    => 'Upload Excel/CSV matching the template — 8 columns required',
    'fileModel'   => 'uploadFile',
    'action'      => 'uploadPrices',
    'closeAction' => 'closeUploadModal',
    'buttonLabel' => 'Import Prices',
    'columns'     => 'A: Pillar | B: Pillar Name | C: Material Code | D: Material Description | E: UoM | F: Amount (ZSLP) | G: Valid From | H: Valid To',
    'instructions' => [
        'Row 1 must be the header row — data starts from row 2',
        'Pillar column: use the pillar key (e.g. gentrade_20, new_market_10)',
        'Amount (ZSLP) is the standard list price per unit',
        'Valid From / Valid To are optional (format: YYYY-MM-DD)',
        'Existing prices matched by Pillar + Material Code are updated, otherwise created',
    ],
], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php endif; ?>


<?php if($showSaveConfirm): ?>
<div style="position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:500;display:flex;align-items:center;justify-content:center;" wire:click.self="cancelSave">
    <div style="background:#fff;border-radius:16px;padding:28px;max-width:400px;width:90%;box-shadow:0 25px 60px rgba(0,0,0,.25);">
        <div style="width:48px;height:48px;background:linear-gradient(135deg,#2563EB,#7C3AED);border-radius:12px;display:flex;align-items:center;justify-content:center;margin-bottom:14px;">
            <svg width="24" height="24" fill="none" stroke="#fff" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/></svg>
        </div>
        <div style="font-size:18px;font-weight:800;margin-bottom:8px;"><?php echo e($confirmTitle); ?></div>
        <p style="font-size:13px;color:var(--gray-500);margin-bottom:20px;line-height:1.7;"><?php echo $confirmMessage; ?></p>
        <div style="display:flex;gap:10px; flex-wrap:wrap;">
            <button wire:click="save" wire:loading.attr="disabled" wire:target="save" class="btn btn-primary" style="flex:1;">
                <span wire:loading.remove wire:target="save">Yes, Confirm</span>
                <span wire:loading wire:target="save">
                    <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Saving...
                </span>
            </button>
            <button wire:click="cancelSave" wire:loading.attr="disabled" wire:target="cancelSave" class="btn btn-outline">
                <span wire:loading.remove wire:target="cancelSave">Cancel</span>
                <span wire:loading wire:target="cancelSave">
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

<!-- 
<?php if($showDeleteConfirm): ?>
<div style="position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:500;display:flex;align-items:center;justify-content:center;" wire:click.self="$set('showForm',false)">
    <div style="background:#fff;border-radius:16px;padding:28px;max-width:380px;width:90%;box-shadow:0 25px 60px rgba(0,0,0,.25);">
        <div style="width:48px;height:48px;background:#FEF2F2;border-radius:12px;display:flex;align-items:center;justify-content:center;margin-bottom:14px;">
            <svg width="24" height="24" fill="none" stroke="#EF4444" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
        </div>
        <div style="font-size:18px;font-weight:800;color:#B91C1C;margin-bottom:8px;"><?php echo e($confirmTitle); ?></div>
        <p style="font-size:13px;color:var(--gray-500);margin-bottom:20px;line-height:1.7;"><?php echo $confirmMessage; ?></p>
        <div style="display:flex;gap:10px; flex-wrap:wrap;">
            <button wire:click="deletePrice" wire:loading.attr="disabled" wire:target="deletePrice" class="btn btn-danger" style="flex:1;">
                <span wire:loading.remove wire:target="deletePrice">Yes, Delete</span>
                <span wire:loading wire:target="deletePrice">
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
    .required { color: #DC2626; font-weight: 700; }
    @keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
    .animate-spin { animation: spin 1s linear infinite; display: inline-block; }
    .inline { display: inline-block; }
    .mr-1 { margin-right: 4px; }
    button:disabled { opacity: 0.6; cursor: not-allowed; }
    .sortable:hover { background-color: var(--gray-50); cursor: pointer; }
    @media (max-width: 768px) {
        .page-header { flex-direction: column; align-items: flex-start; gap: 12px; }
    }
</style>
</div><?php /**PATH C:\Users\joshua.rolloque\Downloads\CBK-STAR-main\resources\views/livewire/maintenance/price-list.blade.php ENDPATH**/ ?>