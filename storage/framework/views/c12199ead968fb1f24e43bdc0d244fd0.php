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

<?php if(session('error')): ?>
<div style="background:#FEE2E2;border:1px solid #FCA5A5;border-radius:8px;padding:12px 16px;margin-bottom:16px;color:#991B1B;font-size:13px;font-weight:600;display:flex;align-items:center;gap:8px;">
    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    <?php echo e(session('error')); ?>

</div>
<?php endif; ?>

<?php if(session('warning')): ?>
<div style="background:#FEF3C7;border:1px solid #FDE68A;border-radius:8px;padding:12px 16px;margin-bottom:16px;color:#92400E;font-size:13px;font-weight:600;display:flex;align-items:center;gap:8px;">
    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
    <?php echo e(session('warning')); ?>

</div>
<?php endif; ?>

    <div class="flex-between page-header" style="flex-wrap:wrap;gap:12px;">
        <div>
            <h1 class="page-title">Customer Maintenance</h1>
            <p class="page-subtitle">Manage customer master data — sold-to parties, contact info, payment terms</p>
        </div>
        <div class="page-actions">
            <button wire:click="downloadTemplate" wire:loading.attr="disabled" class="btn btn-outline" style="font-size:13px;">
                <span wire:loading.remove wire:target="downloadTemplate">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    Download Template
                </span>
                <span wire:loading wire:target="downloadTemplate">
                    <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Proceeding...
                </span>
            </button>
            <button wire:click="$set('showUpload', true)" class="btn btn-outline" style="font-size:13px;">
                <span wire:loading.remove wire:target="$set('showUpload', true)">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:middle;margin-right:6px;">
                        <path d="M12 16V4"></path>
                        <path d="M8 8l4-4 4 4"></path>
                        <path d="M20 16v4H4v-4"></path>
                    </svg>
                    Upload Customers
                </span>

                <span wire:loading wire:target="$set('showUpload', true)">
                    <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Proceeding...
                </span>
            </button>
            <button wire:click="openCreate" wire:loading.attr="disabled" wire:target="openCreate" class="btn btn-primary">
                <span wire:loading.remove wire:target="openCreate">+ Add Customer</span>
                <span wire:loading wire:target="openCreate">
                    <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Proceeding...
                </span>
            </button>
        </div>
    </div>

    
    <div class="card mb-4">
        <div class="filter-row">
            <input wire:model.debounce.300ms="search" type="text" placeholder="Search name, BP code, tax ID, city…" class="form-control" style="max-width:300px;">
            <select wire:model="filterPillar" class="form-control" style="max-width:220px;">
                <option value="">All Pillars</option>
                <?php $__currentLoopData = $pillars; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($p->pillar_number); ?>"><?php echo e($p->pillar_number); ?> – <?php echo e($p->pillar_name); ?></option>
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
            <table class="table" style="min-width:800px;">
                <thead>
                    <tr>
                        <th class="sortable" wire:click="sortBy('bp_code')" style="cursor:pointer;">
                            BP Code
                            <?php if($sortField === 'bp_code'): ?><span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('sold_to_bp_code')" style="cursor:pointer;">
                            Sold-to BP
                            <?php if($sortField === 'sold_to_bp_code'): ?><span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('name')" style="cursor:pointer;">
                            Name
                            <?php if($sortField === 'name'): ?><span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('pillar')" style="cursor:pointer;">
                            Pillar
                            <?php if($sortField === 'pillar'): ?><span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('city_municipality')" style="cursor:pointer;">
                            City/Municipality
                            <?php if($sortField === 'city_municipality'): ?><span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('payment_terms')" style="cursor:pointer;">
                            Payment Terms
                            <?php if($sortField === 'payment_terms'): ?><span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                        </th>
                        <th class="sortable" wire:click="sortBy('sales_agent_name')" style="cursor:pointer;">
                            Sales Agent
                            <?php if($sortField === 'sales_agent_name'): ?><span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                        </th>
                        <th>Contact</th>
                        <th class="sortable" wire:click="sortBy('is_active')" style="cursor:pointer;">
                            Status
                            <?php if($sortField === 'is_active'): ?><span><?php echo $sortDirection === 'asc' ? '↑' : '↓'; ?></span><?php endif; ?>
                        </th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td style="font-weight:700;font-family:monospace;font-size:12px;color:var(--primary);"><?php echo e($c->bp_code ?? '—'); ?></td>
                        <td style="font-weight:700;font-family:monospace;font-size:12px;color:#7C3AED;">
                            <?php if(($c->acct_group ?? '') === 'Ship-to Party'): ?>
                                <?php echo e($c->sold_to_bp_code ?? '—'); ?>

                                <div style="font-size:10px;color:var(--gray-400);font-family:inherit;font-weight:600;">linked sold-to</div>
                            <?php else: ?>
                                <span style="color:var(--gray-400);">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="font-weight:600;font-size:13px;"><?php echo e($c->name); ?></div>
                            <div style="font-size:11px;color:var(--gray-400);"><?php echo e($c->acct_group); ?></div>
                        </td>
                        <td>
                            <?php
                                $pillarNo = data_get($c, 'pillar') ?? data_get($c, 'pillar_number') ?? data_get($c, 'pillar_id') ?? '—';
                                $pillarName = data_get($c, 'pillar_name') ?: ($pillarNo !== '—' ? 'Pillar '.$pillarNo : 'Pillar —');
                            ?>
                            <span class="badge badge-primary" style="font-size:11px;">
                                <?php echo e($pillarName); ?> (<?php echo e($pillarNo); ?>)
                            </span>
                        </td>
                        <td style="font-size:12px;">
                            <?php echo e($c->city_municipality); ?><br>
                            <span style="color:var(--gray-400);"><?php echo e($c->province); ?></span>
                        </td>
                        <td style="font-size:12px;"><?php echo e($c->payment_terms ?? '—'); ?></td>
                        <td style="font-size:12px;"><?php echo e($c->sales_agent_name ?? '—'); ?></td>
                        <td style="font-size:11px;">
                            <?php if($c->mobile_number): ?><div>📱 <?php echo e($c->mobile_number); ?></div><?php endif; ?>
                            <?php if($c->email_address): ?><div>✉ <?php echo e($c->email_address); ?></div><?php endif; ?>
                            <?php if(!$c->mobile_number && !$c->email_address): ?> — <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?php echo e($c->is_active ? 'badge-success' : 'badge-gray'); ?>">
                                <?php echo e($c->is_active ? 'Active' : 'Inactive'); ?>

                            </span>
                        </td>
                        <td>
                            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                <button wire:click="openEdit(<?php echo e($c->id); ?>)" wire:loading.attr="disabled" wire:target="openEdit(<?php echo e($c->id); ?>)" class="btn btn-outline btn-sm" style="min-width:55px;">
                                    <span wire:loading.remove wire:target="openEdit(<?php echo e($c->id); ?>)">Edit</span>
                                    <span wire:loading wire:target="openEdit(<?php echo e($c->id); ?>)">
                                        <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                        </svg>
                                        Loading...
                                    </span>
                                </button>
                                <!-- <button wire:click="confirmDelete(<?php echo e($c->id); ?>)" wire:loading.attr="disabled" wire:target="confirmDelete(<?php echo e($c->id); ?>)" class="btn btn-danger btn-sm" style="min-width:55px;">
                                    <span wire:loading.remove wire:target="confirmDelete(<?php echo e($c->id); ?>)">Delete</span>
                                    <span wire:loading wire:target="confirmDelete(<?php echo e($c->id); ?>)">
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
                            No customers found.
                            <button wire:click="openCreate" style="color:var(--primary);background:none;border:none;cursor:pointer;font-size:13px;">Add the first one →</button>
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        
        <?php if($customers->hasPages()): ?>
        <div style="padding:16px 20px;border-top:1px solid var(--gray-100);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
            <div style="font-size:12px;color:var(--gray-500);">
                Showing <?php echo e($customers->firstItem()); ?> to <?php echo e($customers->lastItem()); ?> of <?php echo e($customers->total()); ?> results
            </div>
            <div class="page-actions">
                <?php if($customers->onFirstPage()): ?>
                    <button class="btn btn-outline btn-sm" disabled style="opacity:0.5;cursor:not-allowed;">Previous</button>
                <?php else: ?>
                    <button wire:click="previousPage" wire:loading.attr="disabled" class="btn btn-outline btn-sm">Previous</button>
                <?php endif; ?>

                <?php $__currentLoopData = $customers->getUrlRange(max(1, $customers->currentPage() - 2), min($customers->lastPage(), $customers->currentPage() + 2)); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $page => $url): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php if($page == $customers->currentPage()): ?>
                        <button class="btn btn-primary btn-sm" style="min-width:36px;" disabled><?php echo e($page); ?></button>
                    <?php else: ?>
                        <button wire:click="gotoPage(<?php echo e($page); ?>)" class="btn btn-outline btn-sm" style="min-width:36px;"><?php echo e($page); ?></button>
                    <?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                <?php if($customers->hasMorePages()): ?>
                    <button wire:click="nextPage" wire:loading.attr="disabled" class="btn btn-outline btn-sm">Next</button>
                <?php else: ?>
                    <button class="btn btn-outline btn-sm" disabled style="opacity:0.5;cursor:not-allowed;">Next</button>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    
    <?php if($showUpload): ?>
    <?php echo $__env->make('livewire.maintenance._upload-modal', [
        'title'       => 'Upload Customers',
        'subtitle'    => 'Upload Excel/CSV — new customers created, existing updated by BP Code or Name',
        'fileModel'   => 'uploadFile',
        'action'      => 'uploadCustomers',
        'closeAction' => "\$set('showUpload', false)",
        'buttonLabel' => 'Import Customers',
        'columns'     => 'Acct Group | Company | Pillar | Pillar Name | BP Code | Title | BP CODE EQUAL OF BP CODE Starting (20) Shipto | Name | Address | Postal Code | TAX ID | Payment Terms | Payment Method | Acct at Customer | Region | Province | City/Municipality | Sales Agent Code | Sales Agent Name | Contact Person | Mobile Number | Tel. Number | Email Address',
        'instructions' => [
            'Download the template first to see the correct column headers',
            'Fill in customer data starting from row 2 (row 1 is the header)',
            'Existing customers matched by BP Code will be updated',
            'For Ship-to Party rows, fill BP CODE EQUAL OF BP CODE Starting (20) Shipto with the parent Sold-to BP Code',
            'For Sold-to Party rows, leave BP CODE EQUAL OF BP CODE Starting (20) Shipto blank',
            'Pillar column should contain the pillar number (e.g. 10, 20, 70)',
        ],
    ], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php endif; ?>

    
    <?php if($showForm): ?>
    <div class="modal-backdrop" wire:click.self="closeForm">
        <div class="modal-box" style="max-width:820px;width:95%;max-height:92vh;overflow-y:auto;">
            <div class="modal-title"><?php echo e($editId ? 'Edit Customer' : 'Add Customer'); ?></div>
            <div class="modal-subtitle">Fields marked <span class="required">*</span> are required</div>

            
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--gray-400);margin:16px 0 10px;padding-bottom:6px;border-bottom:1px solid var(--gray-100);">Organizational Data</div>
            <div style="display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));margin-bottom:14px;">
                <div>
                    <label class="form-label">Acct Group <span class="required">*</span></label>
                    
                    <select wire:model="acct_group" class="form-control">
                        <option>Sold-to Party</option>
                        <option>Ship-to Party</option>
                        <option>Payer</option>
                        <option>Bill-to Party</option>
                    </select>
                    <?php $__errorArgs = ['acct_group'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div>
                    <label class="form-label">Company</label>
                    <input wire:model.defer="company" type="text" class="form-control" placeholder="e.g. 1XX">
                </div>
                <div>
                    <label class="form-label">Pillar <span class="required">*</span></label>
                    
                    <select wire:model="pillar" class="form-control">
                        <?php $__currentLoopData = $pillars; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($p->pillar_number); ?>"><?php echo e($p->pillar_name); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <?php $__errorArgs = ['pillar'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
            </div>

            
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--gray-400);margin-bottom:10px;padding-bottom:6px;border-bottom:1px solid var(--gray-100);">Basic Information</div>
            <div style="display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));margin-bottom:14px;">
                <div>
                    <label class="form-label">BP Code <span class="required">*</span></label>
                    <input wire:model.defer="bp_code" type="text" class="form-control" placeholder="e.g. 6">
                    <?php $__errorArgs = ['bp_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div>
                    <label class="form-label">Title</label>
                    <select wire:model.defer="title" class="form-control">
                        <option value="Company">Company</option>
                        <option value="Individual">Individual</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">Sold-to BP Code <span style="font-size:10px;color:var(--gray-400);">/ BP CODE EQUAL OF BP CODE Starting (20) Shipto</span></label>
                    <input wire:model.defer="sold_to_bp_code" type="text" class="form-control" placeholder="Required for Ship-to, e.g. 7711">
                    <?php $__errorArgs = ['sold_to_bp_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    <div style="font-size:11px;color:var(--gray-400);margin-top:4px;">Use this to link Ship-to records to their Sold-to party.</div>
                </div>
                <div style="grid-column:1/-1;">
                    <label class="form-label">Name <span class="required">*</span></label>
                    <input wire:model.defer="name" type="text" class="form-control" placeholder="Full customer name">
                    <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div style="grid-column:1/-1;">
                    <label class="form-label">Address <span class="required">*</span></label>
                    <input wire:model.defer="address" type="text" class="form-control" placeholder="Full address">
                    <?php $__errorArgs = ['address'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div>
                    <label class="form-label">Postal Code <span class="required">*</span></label>
                    <input wire:model.defer="postal_code" type="text" class="form-control" placeholder="e.g. 1103">
                    <?php $__errorArgs = ['postal_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div>
                    <label class="form-label">TAX ID <span class="required">*</span></label>
                    <input wire:model.defer="tax_id" type="text" class="form-control" placeholder="000-000-000-000">
                    <?php $__errorArgs = ['tax_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
            </div>

            
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--gray-400);margin-bottom:10px;padding-bottom:6px;border-bottom:1px solid var(--gray-100);">Payment &amp; Account</div>
            <div style="display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));margin-bottom:14px;">
                <div>
                    <label class="form-label">Payment Terms <span class="required">*</span></label>
                    <input wire:model.defer="payment_terms" type="text" class="form-control" placeholder="e.g. C030">
                    <?php $__errorArgs = ['payment_terms'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div>
                    <label class="form-label">Payment Method <span class="required">*</span></label>
                    <select wire:model.defer="payment_method" class="form-control">
                        <option value="">— Select —</option>
                        <option>Check</option>
                        <option>Cash</option>
                        <option>Bank Transfer</option>
                        <option>COD</option>
                    </select>
                    <?php $__errorArgs = ['payment_method'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div>
                    <label class="form-label">Acct at Customer</label>
                    <input wire:model.defer="acct_at_customer" type="text" class="form-control" placeholder="e.g. 1022000110">
                </div>
            </div>

            
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--gray-400);margin-bottom:10px;padding-bottom:6px;border-bottom:1px solid var(--gray-100);">Location</div>
            <div style="display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));margin-bottom:14px;">
                <div>
                    <label class="form-label">Region <span class="required">*</span></label>
                    <input wire:model.defer="region" type="text" class="form-control" placeholder="e.g. NATIONAL CAPITAL REGION">
                    <?php $__errorArgs = ['region'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div>
                    <label class="form-label">Province <span class="required">*</span></label>
                    <input wire:model.defer="province" type="text" class="form-control" placeholder="e.g. METROPOLITAN MANILA">
                    <?php $__errorArgs = ['province'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div>
                    <label class="form-label">City/Municipality <span class="required">*</span></label>
                    <input wire:model.defer="city_municipality" type="text" class="form-control" placeholder="e.g. QUEZON CITY">
                    <?php $__errorArgs = ['city_municipality'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
            </div>

            
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--gray-400);margin-bottom:10px;padding-bottom:6px;border-bottom:1px solid var(--gray-100);">Sales Agent &amp; Contact</div>
            <div style="display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));margin-bottom:14px;">
                <div>
                    <label class="form-label">Sales Agent Code <span class="required">*</span></label>
                    <input wire:model.defer="sales_agent_code" type="text" class="form-control" placeholder="e.g. 500024">
                    <?php $__errorArgs = ['sales_agent_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div>
                    <label class="form-label">Sales Agent Name <span class="required">*</span></label>
                    <input wire:model.defer="sales_agent_name" type="text" class="form-control" placeholder="Full name">
                    <?php $__errorArgs = ['sales_agent_name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div>
                    <label class="form-label">Contact Person <span class="required">*</span></label>
                    <input wire:model.defer="contact_person" type="text" class="form-control" placeholder="Contact name">
                    <?php $__errorArgs = ['contact_person'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div>
                    <label class="form-label">Mobile Number <span class="required">*</span></label>
                    <input wire:model.defer="mobile_number" type="text" class="form-control" placeholder="e.g. 0917-540-2922">
                    <?php $__errorArgs = ['mobile_number'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div>
                    <label class="form-label">Tel. Number</label>
                    <input wire:model.defer="tel_number" type="text" class="form-control" placeholder="Telephone number">
                </div>
                <div>
                    <label class="form-label">Email Address <span class="required">*</span></label>
                    <input wire:model.defer="email_address" type="email" class="form-control" placeholder="email@example.com">
                    <?php $__errorArgs = ['email_address'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
            </div>

            <div style="display:flex;align-items:center;gap:8px;margin-bottom:20px;">
                <input wire:model.defer="is_active" type="checkbox" id="cust_active" style="accent-color:var(--primary);width:15px;height:15px;">
                <label for="cust_active" style="font-size:13px;cursor:pointer;">Active customer</label>
            </div>

            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                
                <button wire:click="promptSave" wire:loading.attr="disabled" wire:target="promptSave" class="btn btn-primary" style="min-width:80px;">
                    <span wire:loading.remove wire:target="promptSave"><?php echo e($editId ? 'Update' : 'Save'); ?></span>
                    <span wire:loading wire:target="promptSave">
                        <svg class="animate-spin inline mr-1" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        Validating...
                    </span>
                </button>
                <button wire:click="closeForm" wire:loading.attr="disabled" wire:target="closeForm" class="btn btn-outline">
                <span wire:loading.remove wire:target="closeForm">Cancel</span>
                <span wire:loading wire:target="closeForm">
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
        <div class="modal-box" style="max-width:400px;width:90%;">
            <div style="width:48px;height:48px;background:linear-gradient(135deg,#2563EB,#7C3AED);border-radius:12px;display:flex;align-items:center;justify-content:center;margin-bottom:14px;">
                <svg width="24" height="24" fill="none" stroke="#fff" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            </div>
            <div class="modal-title"><?php echo e($confirmTitle); ?></div>
            <p style="color:var(--gray-500);font-size:14px;margin:10px 0 20px;line-height:1.7;"><?php echo $confirmMessage; ?></p>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <button wire:click="save" wire:loading.attr="disabled" wire:target="save" class="btn btn-primary" style="flex:1;min-width:120px;">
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
    <div class="modal-backdrop" wire:click.self="cancelDelete">
        <div class="modal-box" style="max-width:380px;width:90%;">
            <div style="width:48px;height:48px;background:#FEF2F2;border-radius:12px;display:flex;align-items:center;justify-content:center;margin-bottom:14px;">
                <svg width="24" height="24" fill="none" stroke="#EF4444" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </div>
            <div class="modal-title" style="color:#B91C1C;"><?php echo e($confirmTitle); ?></div>
            <p style="color:var(--gray-500);font-size:14px;margin:10px 0 20px;line-height:1.7;"><?php echo $confirmMessage; ?></p>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <button wire:click="deleteCustomer" wire:loading.attr="disabled" wire:target="deleteCustomer" class="btn btn-danger" style="flex:1;min-width:120px;">
                    <span wire:loading.remove wire:target="deleteCustomer">Yes, Delete</span>
                    <span wire:loading wire:target="deleteCustomer">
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
    <?php endif; ?> -->

    <style>
        .required { color:#DC2626; font-weight:700; }
        @keyframes spin { from { transform:rotate(0deg); } to { transform:rotate(360deg); } }
        button:disabled { opacity:0.6; cursor:wait !important; }
        .sortable:hover { background-color:var(--gray-50); }
        @media (max-width:768px) {
            .page-header { flex-direction:column; align-items:flex-start; gap:12px; }
        }
    </style>
</div>
<?php /**PATH C:\xampp8.2\htdocs\star_dr\CBK-STAR\resources\views\livewire\maintenance\customer-list.blade.php ENDPATH**/ ?>