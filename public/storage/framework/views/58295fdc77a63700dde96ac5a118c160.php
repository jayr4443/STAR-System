<div class="ux-page-shell">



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

<?php if(session('error')): ?>
<div style="background:#FEF2F2;border:1px solid #FECACA;border-radius:8px;padding:12px 16px;margin-bottom:16px;color:#991B1B;font-size:13px;font-weight:600;display:flex;align-items:flex-start;gap:8px;">
    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink:0;margin-top:1px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
    <span><?php echo e(session('error')); ?></span>
</div>
<?php endif; ?>

<div class="flex-between page-header" style="flex-wrap:wrap;gap:12px;">
    <div>
        <h1 class="page-title">Discount Maintenance</h1>
        <p class="page-subtitle">Manage material discounts per pillar — Max Value %, ZSLP, validity period</p>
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
        <button wire:click="openCreate" wire:loading.attr="disabled" wire:target="openCreate" class="btn btn-primary">
            <span wire:loading.remove wire:target="openCreate">+ Add Discount</span>
            <span wire:loading wire:target="openCreate">
                <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                Loading...
            </span>
        </button>
    </div>
</div>

<div style="background:#EFF6FF;border:1px solid #BFDBFE;border-radius:10px;padding:12px 16px;margin-bottom:16px;font-size:13px;color:#1E40AF;display:flex;align-items:center;gap:10px;">
    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    Discounts auto-apply when creating sales documents. <strong>Max Value %</strong> = max allowed discount. <strong>ZSLP</strong> = list price condition reference. ZDS1/ZDS2/ZDS3 cascade automatically.
</div>

<div class="card mb-4">
    <div style="display:flex;gap:12px;flex-wrap:wrap;">
        <input wire:model.debounce.800ms="search" type="text" placeholder="Search material or brand…" class="form-control" style="max-width:280px;">
        <select wire:model="filterPillar" class="form-control" style="max-width:200px;">
            <option value="">All Pillars</option>
            <option value="10">10 – New Market Consign</option>
            <option value="20">20 – Gen. Trade</option>
            <option value="30">30 – Industrial</option>
            <option value="70">70 – New Market</option>
            <option value="80">80 – Web Sales</option>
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
        <table class="table" style="min-width:900px;">
            <thead>
                <tr>
                    <th class="sortable" wire:click="sortBy('pillar')" style="cursor:pointer;">
                        Pillar
                        <?php if($sortField === 'pillar'): ?>
                            <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                        <?php endif; ?>
                    </th>
                    <th>
                        Pillar Name
                    </th>
                    <th class="sortable" wire:click="sortBy('material_code')" style="cursor:pointer;">
                        Material
                        <?php if($sortField === 'material_code'): ?>
                            <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                        <?php endif; ?>
                    </th>
                    <th class="sortable" wire:click="sortBy('brand')" style="cursor:pointer;">
                        Brand
                        <?php if($sortField === 'brand'): ?>
                            <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                        <?php endif; ?>
                    </th>
                    <th style="text-align:right;" class="sortable" wire:click="sortBy('max_value_pct')" style="cursor:pointer;">
                        Max Value %
                        <?php if($sortField === 'max_value_pct'): ?>
                            <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                        <?php endif; ?>
                    </th>
                    <th style="text-align:right;" class="sortable" wire:click="sortBy('zslp')" style="cursor:pointer;">
                        ZSLP
                        <?php if($sortField === 'zslp'): ?>
                            <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                        <?php endif; ?>
                    </th>
                    <th class="sortable" wire:click="sortBy('valid_from')" style="cursor:pointer;">
                        Valid From
                        <?php if($sortField === 'valid_from'): ?>
                            <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                        <?php endif; ?>
                    </th>
                    <th class="sortable" wire:click="sortBy('valid_to')" style="cursor:pointer;">
                        Valid To
                        <?php if($sortField === 'valid_to'): ?>
                            <span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span>
                        <?php endif; ?>
                    </th>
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
                <?php $__empty_1 = true; $__currentLoopData = $discounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td><span class="badge badge-primary" style="font-size:11px;"><?php echo e($d->pillar); ?></span></td>
                    <td style="font-size:12px;"><?php echo e($d->pillar_name ?: ($d->pillar == 10 ? 'New Market - Consign' : ($d->pillar == 20 ? 'Gen. Trade' : ($d->pillar == 70 ? 'New Market' : '—')))); ?></td>
                    <td style="font-weight:700;font-family:monospace;font-size:12px;color:var(--primary);"><?php echo e($d->material_code); ?></td>
                    <td style="font-size:12px;"><?php echo e($d->brand ?? '—'); ?></td>
                    <td style="text-align:right;font-weight:700;color:var(--accent);"><?php echo e(number_format((float)$d->max_value_pct * 100, 1)); ?>%</td>
                    <td style="text-align:right;font-family:monospace;font-size:12px;"><?php echo e(number_format($d->zslp, 2)); ?></td>
                    <td style="font-size:12px;">
                        <?php echo e($d->valid_from ? date('m/d/Y', strtotime($d->valid_from)) : '—'); ?>

                    </td>
                    <td style="font-size:12px;color:var(--gray-500);">
                        <?php echo e($d->valid_to ? date('m/d/Y', strtotime($d->valid_to)) : '—'); ?>

                    </td>
                    <td>
                        <?php 
                            $valid = $d->is_active && (!$d->valid_to || strtotime($d->valid_to) >= time());
                        ?>
                        <span class="badge <?php echo e($valid ? 'badge-success' : 'badge-gray'); ?>">
                            <?php echo e($valid ? 'Active' : 'Inactive'); ?>

                        </span>
                    </td>
                    <td>
                        <div style="display:flex;gap:6px; flex-wrap:wrap;">
                            <button wire:click="openEdit(<?php echo e($d->id); ?>)" wire:loading.attr="disabled" wire:target="openEdit(<?php echo e($d->id); ?>)" class="btn btn-outline btn-sm" style="min-width:55px;">
                                <span wire:loading.remove wire:target="openEdit(<?php echo e($d->id); ?>)">Edit</span>
                                <span wire:loading wire:target="openEdit(<?php echo e($d->id); ?>)">
                                    <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                    </svg>
                                    Loading...
                                </span>
                            </button>
                            <!-- <button wire:click="confirmDelete(<?php echo e($d->id); ?>)" wire:loading.attr="disabled" wire:target="confirmDelete(<?php echo e($d->id); ?>)" class="btn btn-danger btn-sm" style="min-width:55px;">
                                <span wire:loading.remove wire:target="confirmDelete(<?php echo e($d->id); ?>)">Delete</span>
                                <span wire:loading wire:target="confirmDelete(<?php echo e($d->id); ?>)">
                                    <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                    </svg>
                                    Deleting...
                                </span>
                            </button> -->
                        </div>
                    </td>
                </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                    <td colspan="10" style="text-align:center;padding:40px;color:var(--gray-400);">
                        No discount records.
                        <button wire:click="openCreateModal" wire:loading.attr="disabled" wire:target="openCreateModal" style="color:var(--primary);background:none;border:none;cursor:pointer;font-size:13px;">Add the first one →</button>
                    </td>
                </tr>
                <?php endif; ?>
                </tbody>
        </table>
    </div>
    
    
    <?php if($discounts->hasPages()): ?>
    <div style="padding:10px 16px;border-top:0.5px solid var(--gray-100);background:#fff;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
        <div style="font-size:11px;color:var(--gray-400);">
            Showing <?php echo e($discounts->firstItem()); ?>–<?php echo e($discounts->lastItem()); ?> of <?php echo e($discounts->total()); ?> result<?php echo e($discounts->total() > 1 ? 's' : ''); ?>

        </div>
        <div style="display:flex;align-items:center;gap:6px;">
            <button type="button" wire:click="previousPage" wire:loading.attr="disabled" <?php if($discounts->onFirstPage()): echo 'disabled'; endif; ?>
                style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:<?php echo e($discounts->onFirstPage() ? 'var(--gray-50)' : '#fff'); ?>;color:<?php echo e($discounts->onFirstPage() ? 'var(--gray-300)' : 'var(--gray-600)'); ?>;font-size:11px;font-weight:500;cursor:<?php echo e($discounts->onFirstPage() ? 'not-allowed' : 'pointer'); ?>;">
                Prev
            </button>

            <?php for($page = 1; $page <= $discounts->lastPage(); $page++): ?>
                <?php if($page === 1 || $page === $discounts->lastPage() || abs($page - $discounts->currentPage()) <= 1): ?>
                    <button type="button" wire:click="gotoPage(<?php echo e($page); ?>)" wire:loading.attr="disabled"
                        style="min-width:28px;padding:5px 8px;border:0.5px solid <?php echo e($page === $discounts->currentPage() ? 'var(--primary)' : 'var(--gray-200)'); ?>;border-radius:6px;background:<?php echo e($page === $discounts->currentPage() ? 'var(--primary)' : '#fff'); ?>;color:<?php echo e($page === $discounts->currentPage() ? '#fff' : 'var(--gray-600)'); ?>;font-size:11px;font-weight:500;cursor:pointer;">
                        <?php echo e($page); ?>

                    </button>
                <?php elseif($page === 2 || $page === $discounts->lastPage() - 1): ?>
                    <span style="font-size:11px;color:var(--gray-300);padding:0 2px;">…</span>
                <?php endif; ?>
            <?php endfor; ?>

            <button type="button" wire:click="nextPage" wire:loading.attr="disabled" <?php if(!$discounts->hasMorePages()): echo 'disabled'; endif; ?>
                style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:<?php echo e(!$discounts->hasMorePages() ? 'var(--gray-50)' : '#fff'); ?>;color:<?php echo e(!$discounts->hasMorePages() ? 'var(--gray-300)' : 'var(--gray-600)'); ?>;font-size:11px;font-weight:500;cursor:<?php echo e(!$discounts->hasMorePages() ? 'not-allowed' : 'pointer'); ?>;">
                Next
            </button>
        </div>
    </div>
    <?php endif; ?>
</div>


<?php if($showForm): ?>
<div style="position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:400;display:flex;align-items:center;justify-content:center;" wire:click.self="$set('showForm',false)">
    <div style="background:#fff;border-radius:16px;padding:28px;max-width:560px;width:90%;box-shadow:0 25px 60px rgba(0,0,0,.2);max-height:90vh;overflow-y:auto;">
        <div style="font-size:18px;font-weight:800;margin-bottom:4px;"><?php echo e($editId ? 'Edit Discount' : 'Add Discount'); ?></div>
        <div style="font-size:13px;color:var(--gray-400);margin-bottom:20px;">Fields match the SAP Discount sheet format</div>

        <div class="grid-2" style="gap:12px; display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr));">
            <div>
                <label class="form-label">Pillar <span class="required">*</span></label>
                <select wire:model="pillar" class="form-control" required>
                    <!-- <option value="">Select a pillar</option> -->
                    <?php $__currentLoopData = $pillarOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $number => $name): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($number); ?>"><?php echo e($number); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <?php $__errorArgs = ['pillar'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="form-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div>
                <label class="form-label">Pillar Name <span class="required">*</span></label>
                <input wire:model.debounce.800ms="pillar_name" type="text" class="form-control" placeholder="Auto-filled on pillar change" readonly disabled style="background: var(--gray-50); cursor: not-allowed; color: var(--gray-700);">
            </div>
            <div>
                <label class="form-label">Material Code <span class="required">*</span></label>
                <div style="position: relative;">
                    <input wire:model.debounce.800ms="material_search" 
                        type="text" 
                        class="form-control" 
                        placeholder="Start typing material code or description..."
                        autocomplete="off"
                        id="material_search_<?php echo e($this->id ?? ''); ?>">
                    <input type="hidden" wire:model="material_code">
                    
                    <?php if($showMatSuggest && !empty($materialSuggestions)): ?>
                    <div style="position: absolute; top: 100%; left: 0; right: 0; background: white; border: 1px solid var(--gray-200); border-radius: 8px; max-height: 250px; overflow-y: auto; z-index: 1000; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                        <?php $__currentLoopData = $materialSuggestions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $suggestion): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div style="padding: 10px 12px; cursor: pointer; border-bottom: 1px solid var(--gray-100);"
                            wire:click="selectMaterial('<?php echo e($suggestion['material_code']); ?>', '<?php echo e($suggestion['brand'] ?? ''); ?>')"
                            onmouseover="this.style.background='#F8FAFC'"
                            onmouseout="this.style.background='white'">
                            <div style="font-weight: 600; font-size: 13px;"><?php echo e($suggestion['material_code']); ?></div>
                            <div style="font-size: 11px; color: var(--gray-500);"><?php echo e($suggestion['material_description'] ?? ''); ?></div>
                            <div style="font-size: 10px; color: var(--gray-400);">Brand: <?php echo e($suggestion['brand'] ?? 'N/A'); ?></div>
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
            </div>
            <div>
                <label class="form-label">Brand</label>
                <input wire:model.debounce.800ms="brand" type="text" class="form-control" placeholder="Auto-filled from material" readonly disabled style="background: var(--gray-50); cursor: not-allowed; color: var(--gray-700);">
            </div>
            <div>
                <label class="form-label">Max Value % <span class="required">*</span> <span style="color:var(--gray-400);font-size:11px;">(enter as percent, e.g. 20 for 20%)</span></label>
                <div style="display:flex;align-items:center;gap:6px;">
                    <input wire:model.debounce.800ms="max_value_pct" type="number" step="0.01" min="0" max="100" class="form-control" placeholder="20" required>
                    <span style="color:var(--gray-500);font-size:13px;">%</span>
                </div>
                <?php $__errorArgs = ['max_value_pct'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="form-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div>
                <label class="form-label">ZSLP <span class="required">*</span></label>
                <input wire:model.debounce.800ms="zslp" type="number" step="0.01" class="form-control" placeholder="List price condition value" required>
                <?php $__errorArgs = ['zslp'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="form-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div>
                <label class="form-label">Valid From <span class="required">*</span></label>
                <input wire:model.debounce.800ms="valid_from" type="date" class="form-control" required>
                <?php $__errorArgs = ['valid_from'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="form-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div>
                <label class="form-label">Valid To <span style="font-size:11px;color:var(--gray-400);">(leave blank = no expiry)</span></label>
                <input wire:model.debounce.800ms="valid_to" type="date" class="form-control">
                <?php $__errorArgs = ['valid_to'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="form-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div class="col-span-2">
                <label class="form-label">Notes</label>
                <textarea wire:model.debounce.800ms="notes" class="form-control" rows="2" style="resize:vertical;"></textarea>
            </div>
            <div style="display:flex;align-items:center;gap:8px;">
                <input wire:model.debounce.800ms="is_active" type="checkbox" id="disc_active" style="accent-color:var(--primary);width:15px;height:15px;">
                <label for="disc_active" style="font-size:13px;cursor:pointer;">Active</label>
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
            <button wire:click="$set('showForm',false)" wire:loading.attr="disabled" wire:target="$set('showForm',false)" class="btn btn-outline">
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
    'title'       => 'Upload Discounts',
    'subtitle'    => 'Upload Excel/CSV matching the discount template format',
    'fileModel'   => 'uploadFile',
    'action'      => 'uploadDiscounts',
    'closeAction' => 'closeUploadModal',
    'buttonLabel' => 'Import Discounts',
    'columns'     => 'Pillar | Pillar Name | Material Code | Brand | Max Value % | ZSLP | Valid From | Valid To',
    'instructions' => [
        'Row 1 must be the header row — data starts from row 2',
        'Max Value % should be a decimal number (e.g. 0.20 for 20%, or 20 for 20%)',
        'ZSLP is the standard list price per unit',
        'Valid From / Valid To are optional date fields (YYYY-MM-DD)',
        'Existing discounts matched by Pillar + Material Code will be updated',
    ],
], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php endif; ?>


<?php if($showUploadResult): ?>
<div style="position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:500;display:flex;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:16px;padding:28px;max-width:440px;width:90%;box-shadow:0 25px 60px rgba(0,0,0,.25);">
        <?php if($uploadResultIsError): ?>
            <div style="width:48px;height:48px;background:#FEF2F2;border-radius:12px;display:flex;align-items:center;justify-content:center;margin-bottom:14px;">
                <svg width="24" height="24" fill="none" stroke="#EF4444" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
            </div>
            <div style="font-size:18px;font-weight:800;color:#B91C1C;margin-bottom:8px;">Import Failed</div>
        <?php else: ?>
            <div style="width:48px;height:48px;background:#D1FAE5;border-radius:999px;display:flex;align-items:center;justify-content:center;margin-bottom:14px;">
                <svg width="24" height="24" fill="none" stroke="#059669" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            </div>
            <div style="font-size:18px;font-weight:800;color:#065F46;margin-bottom:8px;">Import Successful</div>
        <?php endif; ?>

        <p style="font-size:13px;color:var(--gray-600);margin-bottom:<?php echo e(!empty($uploadResultErrors) ? '12px' : '20px'); ?>;line-height:1.7;">
            <?php echo e($uploadResultMessage); ?>

        </p>

        <?php if(!empty($uploadResultErrors)): ?>
        <div style="background:var(--gray-50);border:1px solid var(--gray-100);border-radius:8px;padding:10px 12px;margin-bottom:20px;max-height:180px;overflow-y:auto;">
            <ul style="margin:0;padding-left:18px;font-size:12px;color:var(--gray-600);line-height:1.8;">
                <?php $__currentLoopData = $uploadResultErrors; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $err): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li><?php echo e($err); ?></li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
        <?php endif; ?>

        <div style="display:flex;gap:10px; flex-wrap:wrap;">
            <button wire:click="closeUploadResult" wire:loading.attr="disabled" wire:target="closeUploadResult" class="btn btn-primary" style="flex:1; min-width:120px; background:#2563EB; border:none; padding:10px 16px; border-radius:8px; color:#fff; font-weight:600;">OK</button>
        </div>
    </div>
</div>
<?php endif; ?>


<?php if($showSaveConfirm): ?>
<div style="position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:500;display:flex;align-items:center;justify-content:center;" wire:click.self="closeSaveConfirm">
    <div style="background:#fff;border-radius:16px;padding:28px;max-width:400px;width:90%;box-shadow:0 25px 60px rgba(0,0,0,.25);">
        <div style="width:48px;height:48px;background:linear-gradient(135deg,#2563EB,#7C3AED);border-radius:12px;display:flex;align-items:center;justify-content:center;margin-bottom:14px;">
            <svg width="24" height="24" fill="none" stroke="#fff" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M17 17h.01M7 17L17 7M3 12a9 9 0 1118 0 9 9 0 01-18 0z"/></svg>
        </div>
        <div style="font-size:18px;font-weight:800;margin-bottom:8px;"><?php echo e($confirmTitle); ?></div>
        <p style="font-size:13px;color:var(--gray-500);margin-bottom:20px;line-height:1.7;"><?php echo $confirmMessage; ?></p>
        <div style="display:flex;gap:10px; flex-wrap:wrap;">
            <button wire:click="save" wire:loading.attr="disabled" wire:target="save" class="btn btn-primary" style="flex:1; min-width:120px;">
                <span wire:loading.remove wire:target="save">Yes, Confirm</span>
                <span wire:loading wire:target="save">
                    <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Processing...
                </span>
            </button>
            <button wire:click="closeSaveConfirm" wire:loading.attr="disabled" wire:target="closeSaveConfirm" class="btn btn-outline">
                <span wire:loading.remove wire:target="closeSaveConfirm">Cancel</span>
                <span wire:loading wire:target="closeSaveConfirm">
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
<div style="position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:500;display:flex;align-items:center;justify-content:center;" wire:click.self="closeDeleteConfirm">
    <div style="background:#fff;border-radius:16px;padding:28px;max-width:380px;width:90%;box-shadow:0 25px 60px rgba(0,0,0,.25);">
        <div style="width:48px;height:48px;background:#FEF2F2;border-radius:12px;display:flex;align-items:center;justify-content:center;margin-bottom:14px;">
            <svg width="24" height="24" fill="none" stroke="#EF4444" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
        </div>
        <div style="font-size:18px;font-weight:800;color:#B91C1C;margin-bottom:8px;"><?php echo e($confirmTitle); ?></div>
        <p style="font-size:13px;color:var(--gray-500);margin-bottom:20px;line-height:1.7;"><?php echo $confirmMessage; ?></p>
        <div style="display:flex;gap:10px; flex-wrap:wrap;">
            <button wire:click="deleteDiscount" wire:loading.attr="disabled" wire:target="deleteDiscount" class="btn btn-danger" style="flex:1; min-width:120px;">
                <span wire:loading.remove wire:target="deleteDiscount">Yes, Delete</span>
                <span wire:loading wire:target="deleteDiscount">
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



</div><?php /**PATH C:\xampp\htdocs\STAR_SYSTEM_updated_delivery\resources\views/livewire/maintenance/discount-list.blade.php ENDPATH**/ ?>