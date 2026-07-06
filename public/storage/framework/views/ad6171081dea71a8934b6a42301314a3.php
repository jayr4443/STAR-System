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


<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
    <div>
        <h1 style="font-size:20px;font-weight:800;color:var(--gray-800);">Manage Pillars</h1>
        <p style="color:var(--gray-400);font-size:13px;margin-top:2px;">Add, edit, or deactivate sales pillars used in sales documents</p>
    </div>
    <button wire:click="openAdd" wire:loading.attr="disabled" wire:target="openAdd" class="btn btn-primary">
        <span wire:loading.remove wire:target="openAdd">Add Pillar</span>
            <span wire:loading wire:target="openAdd">
                Loading...
            </span>
    </button>
</div>


<div class="card">
    <div style="padding:16px 20px;border-bottom:1px solid var(--gray-100);display:flex;align-items:center;gap:10px;">
        <div style="position:relative;flex:1;max-width:320px;">
            <svg style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--gray-400);" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/></svg>
            <input wire:model.debounce.300ms="search" type="text" placeholder="Search pillar…" class="form-control" style="padding-left:32px;font-size:13px;">
        </div>
        <span style="font-size:13px;color:var(--gray-400);"><?php echo e($pillars->count()); ?> pillar(s)</span>
    </div>

    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;">
            <thead>
                <tr style="background:var(--gray-50);">
                    <th style="padding:12px 16px;text-align:left;font-size:12px;font-weight:700;color:var(--gray-600);">NUMBER</th>
                    <th style="padding:12px 16px;text-align:left;font-size:12px;font-weight:700;color:var(--gray-600);">NAME</th>
                    <th style="padding:12px 16px;text-align:left;font-size:12px;font-weight:700;color:var(--gray-600);">KEY</th>
                    <th style="padding:12px 16px;text-align:center;font-size:12px;font-weight:700;color:var(--gray-600);">ORDER</th>
                    <th style="padding:12px 16px;text-align:center;font-size:12px;font-weight:700;color:var(--gray-600);">STATUS</th>
                    <th style="padding:12px 16px;text-align:right;font-size:12px;font-weight:700;color:var(--gray-600);">ACTIONS</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $pillars; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pillar): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr style="border-top:1px solid var(--gray-100);transition:background .1s;" onmouseover="this.style.background='#F8FAFC'" onmouseout="this.style.background=''">
                    <td style="padding:12px 16px;font-weight:800;color:var(--primary);font-family:monospace;font-size:14px;"><?php echo e($pillar->pillar_number); ?></td>
                    <td style="padding:12px 16px;font-weight:600;font-size:13px;color:var(--gray-800);"><?php echo e($pillar->pillar_name); ?></td>
                    <td style="padding:12px 16px;font-size:12px;color:var(--gray-500);font-family:monospace;"><?php echo e($pillar->pillar_key); ?></td>
                    <td style="padding:12px 16px;text-align:center;font-size:13px;color:var(--gray-600);"><?php echo e($pillar->sort_order); ?></td>
                    <td style="padding:12px 16px;text-align:center;">
                        <button wire:click="toggleActive(<?php echo e($pillar->id); ?>)" style="border:none;cursor:pointer;padding:4px 10px;border-radius:20px;font-size:11px;font-weight:700;background:<?php echo e($pillar->is_active ? '#D1FAE5' : '#FEE2E2'); ?>;color:<?php echo e($pillar->is_active ? '#065F46' : '#B91C1C'); ?>;">
                            <?php echo e($pillar->is_active ? 'Active' : 'Inactive'); ?>

                        </button>
                    </td>
                    <td style="padding:12px 16px;text-align:right;">
                        <div style="display:flex;gap:6px;justify-content:flex-end;">
                            <!-- <button wire:click="openEdit(<?php echo e($pillar->id); ?>)" class="btn btn-outline btn-sm">Edit</button> -->
                            <button wire:click="openEdit(<?php echo e($pillar->id); ?>)"
                                        wire:loading.attr="disabled"
                                        class="btn btn-outline btn-sm">
                                    <span wire:loading.remove wire:target="openEdit(<?php echo e($pillar->id); ?>)">Edit</span>
                                    <span wire:loading wire:target="openEdit(<?php echo e($pillar->id); ?>)">
                                        <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                        </svg>
                                        Loading...
                                    </span>
                            </button>
                            <!-- <button wire:click="confirmDelete(<?php echo e($pillar->id); ?>)" class="btn btn-danger btn-sm">Delete</button> -->
                            <button wire:click="confirmDelete(<?php echo e($pillar->id); ?>)"
                                        wire:loading.attr="disabled"
                                        class="btn btn-danger btn-sm">
                                    <span wire:loading.remove wire:target="confirmDelete(<?php echo e($pillar->id); ?>)">Delete</span>
                                    <span wire:loading wire:target="confirmDelete(<?php echo e($pillar->id); ?>)">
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
                    <td colspan="6" style="padding:40px;text-align:center;color:var(--gray-400);font-size:14px;">
                        No pillars found. Click "Add Pillar" to create one.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>


<?php if($showModal): ?>
<div style="position:fixed;inset:0;z-index:1000;display:flex;align-items:center;justify-content:center;padding:20px;" wire:click.self="closeModal">
    <div style="position:fixed;inset:0;background:rgba(0,0,0,.5);backdrop-filter:blur(2px);"></div>
    <div style="position:relative;background:#fff;border-radius:14px;box-shadow:0 20px 60px rgba(0,0,0,.2);width:100%;max-width:480px;padding:28px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
            <div>
                <div style="font-size:17px;font-weight:800;color:var(--gray-800);"><?php echo e($isEditing ? 'Edit Pillar' : 'Add New Pillar'); ?></div>
                <div style="font-size:12px;color:var(--gray-400);margin-top:2px;"><?php echo e($isEditing ? 'Update pillar details' : 'Create a new sales pillar'); ?></div>
            </div>
            <button wire:click="closeModal" style="background:none;border:none;cursor:pointer;color:var(--gray-400);padding:4px;">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="form-group">
            <label class="form-label">Pillar Number <span class="required">*</span> <span style="color:var(--gray-400);font-weight:400;">(e.g. 20)</span></label>
            <input wire:model.defer="pillar_number" type="text" class="form-control" placeholder="e.g. 20" <?php echo e($isEditing ? 'readonly' : ''); ?> style="<?php echo e($isEditing ? 'background:var(--gray-50);' : ''); ?>">
            <?php $__errorArgs = ['pillar_number'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        <div class="form-group">
            <label class="form-label">Pillar Name <span class="required">*</span></label>
            <input wire:model.defer="pillar_name" type="text" class="form-control" placeholder="e.g. 20 – Gentrade">
            <?php $__errorArgs = ['pillar_name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        <div class="form-group">
            <label class="form-label">Pillar Key <span class="required">*</span> <span style="color:var(--gray-400);font-weight:400;">(lowercase, underscores only)</span></label>
            <input wire:model.defer="pillar_key" type="text" class="form-control" placeholder="e.g. gentrade_20">
            <?php $__errorArgs = ['pillar_key'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <div class="form-group">
                <label class="form-label">Sort Order</label>
                <input wire:model.defer="sort_order" type="number" min="0" class="form-control" placeholder="0">
                <?php $__errorArgs = ['sort_order'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div class="form-group">
                <label class="form-label">Status</label>
                <label style="display:flex;align-items:center;gap:8px;padding:9px 12px;border:1px solid var(--gray-200);border-radius:8px;cursor:pointer;margin-top:0;">
                    <input wire:model.defer="is_active" type="checkbox" style="accent-color:var(--primary);width:16px;height:16px;">
                    <span style="font-size:13px;font-weight:600;color:var(--gray-700);">Active</span>
                </label>
            </div>
        </div>

        <!-- <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:8px;">
            <button wire:click="closeModal" class="btn btn-outline">Cancel</button>
            <button wire:click="save" wire:loading.attr="disabled" wire:target="save" class="btn btn-primary">
                <span wire:loading.remove wire:target="save"><?php echo e($isEditing ? 'Save Changes' : 'Add Record'); ?></span>
                <span wire:loading wire:target="save">Saving…</span>
            </button>
        </div> -->

            <div style="display:flex;gap:10px;margin-top:20px; flex-wrap:wrap;">
                <button wire:click="save" wire:loading.attr="disabled" wire:target="save" class="btn btn-primary" style="min-width:80px;">
                    <span wire:loading.remove wire:target="save"><?php echo e($isEditing ? 'Save Changes' : 'Add Record'); ?></span>
                    <span wire:loading wire:target="save">
                        <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        Saving...
                    </span>
                </button>
                <button wire:click="closeModal" wire:loading.attr="disabled" wire:target="closeModal" class="btn btn-outline" style="min-width:70px;">
                    <span wire:loading.remove wire:target="closeModal">Cancel</span>
                    <span wire:loading wire:target="closeModal">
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


<?php if($showDelete && $deletePillar): ?>
<div style="position:fixed;inset:0;z-index:1000;display:flex;align-items:center;justify-content:center;padding:20px;" wire:click.self="closeModal">
    <div style="position:fixed;inset:0;background:rgba(0,0,0,.5);backdrop-filter:blur(2px);"></div>
    <div style="position:relative;background:#fff;border-radius:14px;box-shadow:0 20px 60px rgba(0,0,0,.2);width:100%;max-width:400px;padding:28px;text-align:center;">
        <div style="width:56px;height:56px;background:#FEE2E2;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
            <svg width="26" height="26" fill="none" stroke="#DC2626" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
        </div>
        <div style="font-size:17px;font-weight:800;color:var(--gray-800);margin-bottom:8px;">Delete Pillar</div>
        <p style="font-size:13px;color:var(--gray-500);margin-bottom:20px;">
            Are you sure you want to delete <strong><?php echo e($deletePillar->pillar_name); ?></strong>?
            This action cannot be undone.
        </p>
        <div style="display:flex;gap:10px;justify-content:center;">
            <button wire:click="closeModal" class="btn btn-outline">Cancel</button>
            <button wire:click="deletePillar" class="btn btn-sm" style="background:#DC2626;color:#fff;border:none;padding:9px 20px;border-radius:8px;font-weight:700;cursor:pointer;">Delete</button>
        </div>
    </div>
</div>
<?php endif; ?>

<style>
    .required {
        color: #DC2626;
        font-weight: 700;
    }
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    .animate-spin {
        animation: spin 1s linear infinite;
        display: inline-block;
    }
    button:disabled {
        opacity: 0.6;
        cursor: wait !important;
    }
</style>

</div><?php /**PATH C:\xampp\htdocs\star_migrations_with_history_analytics\resources\views/livewire/maintenance/pillar-list.blade.php ENDPATH**/ ?>