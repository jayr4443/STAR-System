<div>


<?php if(session('success')): ?>
<div class="alert alert-success" style="margin-bottom:16px;">
    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
    <?php echo e(session('success')); ?>

</div>
<?php endif; ?>
<?php if(session('error')): ?>
<div class="alert alert-error" style="margin-bottom:16px;"><?php echo e(session('error')); ?></div>
<?php endif; ?>


<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:12px;">
    <div>
        <h1 style="font-size:20px; font-weight:800; color:var(--gray-800);">User Management</h1>
        <p style="color:var(--gray-400); font-size:13px; margin-top:2px;">Manage system users and their roles</p>
    </div>
    <button wire:click="openCreate" class="btn btn-primary">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Add User
    </button>
</div>


<div class="card" style="padding:16px; margin-bottom:18px;">
    <div style="display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end;">
        <div style="flex:1; min-width:200px;">
            <label style="font-size:11px; font-weight:700; color:var(--gray-500); text-transform:uppercase; letter-spacing:.6px; display:block; margin-bottom:4px;">Search</label>
            <div style="position:relative;">
                <svg style="position:absolute;left:9px;top:50%;transform:translateY(-50%);color:var(--gray-400);" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/></svg>
                <input wire:model.debounce.300ms="search" type="text" placeholder="Name, email, username, employee ID..."
                       class="form-control" style="padding-left:30px;">
            </div>
        </div>
        <div style="min-width:160px;">
            <label style="font-size:11px; font-weight:700; color:var(--gray-500); text-transform:uppercase; letter-spacing:.6px; display:block; margin-bottom:4px;">Role</label>
            <select wire:model="filterRole" class="form-control">
                <option value="">All Roles</option>
                <?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $role): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($role->id); ?>"><?php echo e($role->name); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <div style="min-width:140px;">
            <label style="font-size:11px; font-weight:700; color:var(--gray-500); text-transform:uppercase; letter-spacing:.6px; display:block; margin-bottom:4px;">Status</label>
            <select wire:model="filterStatus" class="form-control">
                <option value="">All Status</option>
                <option value="1">Active</option>
                <option value="0">Inactive</option>
            </select>
        </div>
    </div>
</div>


<div class="card" style="padding:0; overflow:hidden;">
    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; color:var(--gray-500);">Name / Email</th>
                    <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; color:var(--gray-500);">Username</th>
                    <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; color:var(--gray-500);">Company</th>
                    <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; color:var(--gray-500);">Position</th>
                    <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; color:var(--gray-500);">Department</th>
                    <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; color:var(--gray-500);">Role</th>
                    <th style="padding:12px 16px; text-align:center; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; color:var(--gray-500);">Status</th>
                    <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; color:var(--gray-500);">Created</th>
                    <th style="padding:12px 16px; width:100px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr style="border-top:1px solid var(--gray-100); <?php echo e(!$user->is_active ? 'opacity:.55;' : ''); ?>" wire:key="user-<?php echo e($user->id); ?>">
                    <td style="padding:12px 16px;">
                        <div style="display:flex; align-items:center; gap:10px;">
                            <div style="width:34px; height:34px; border-radius:50%; background:<?php echo e($user->is_active ? 'var(--primary)' : 'var(--gray-300)'); ?>; display:flex; align-items:center; justify-content:center; font-size:12px; font-weight:800; color:#fff; flex-shrink:0;">
                                <?php echo e(strtoupper(substr($user->name, 0, 2))); ?>

                            </div>
                            <div>
                                <div style="font-weight:600; font-size:13px;"><?php echo e($user->name); ?></div>
                                <?php if($user->email): ?>
                                <div style="font-size:11px; color:var(--gray-400);"><?php echo e($user->email); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td style="padding:12px 16px; font-family:monospace; font-size:12px; color:var(--gray-500);">
                        <?php echo e($user->username ?? '—'); ?>

                    </td>
                    <td style="padding:12px 16px; font-size:13px;"><?php echo e($user->company ?? '—'); ?></td>
                    <td style="padding:12px 16px; font-size:13px;"><?php echo e($user->position ?? '—'); ?></td>
                    <td style="padding:12px 16px; font-size:13px;"><?php echo e($user->department ?? '—'); ?></td>

                    <td style="padding:12px 16px;">
                        <?php
                            $roleSlug = $user->role_slug ?? null;
                            $roleName = $user->role_name ?? null;

                            $roleColors = [
                                'admin'       => ['#FEF2F2','#B91C1C'],
                                'sales_admin' => ['#EFF6FF','#1D4ED8'],
                                'warehouse'   => ['#FFFBEB','#92400E'],
                                'dpc'         => ['#F0FDF4','#166534'],
                                'finance'     => ['#FDF4FF','#7E22CE'],
                            ];

                            $rc = $roleColors[$roleSlug] ?? ['#F1F5F9','#475569'];
                        ?>

                        <?php if($roleName): ?>
                            <span style="background:<?php echo e($rc[0]); ?>; color:<?php echo e($rc[1]); ?>; padding:3px 10px; border-radius:4px; font-size:11px; font-weight:700;">
                                <?php echo e($roleName); ?>

                            </span>
                        <?php else: ?>
                            <span style="color:var(--gray-400); font-size:12px;">No role</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:12px 16px; text-align:center;">
                        <?php if($user->is_active): ?>
                        <span style="background:#F0FDF4; color:#166534; padding:3px 10px; border-radius:4px; font-size:11px; font-weight:600;">Active</span>
                        <?php else: ?>
                        <span style="background:#FEF2F2; color:#B91C1C; padding:3px 10px; border-radius:4px; font-size:11px; font-weight:600;">Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:12px 16px; font-size:12px; color:var(--gray-400);">
                        <?php echo e($user->created_at ? \Carbon\Carbon::parse($user->created_at)->format('M d, Y') : '—'); ?>

                    </td>
                    <td style="padding:12px 16px; text-align:right;">
                        <div style="display:flex; gap:6px; justify-content:flex-end;">
                            
                            <?php if(empty($user->guid ?? null)): ?>
                            <button wire:click="openEdit(<?php echo e($user->id); ?>)" class="btn btn-outline btn-xs" title="Edit user">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="13" height="13"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </button>
                            <?php endif; ?>
                            <?php if($user->id !== auth()->id()): ?>
                            <button wire:click="confirmDeactivate(<?php echo e($user->id); ?>)"
                                    class="btn btn-xs <?php echo e($user->is_active ? 'btn-danger' : 'btn-outline'); ?>"
                                    title="<?php echo e($user->is_active ? 'Deactivate' : 'Activate'); ?> user">
                                <?php if($user->is_active): ?>
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="13" height="13"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                <?php else: ?>
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="13" height="13"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <?php endif; ?>
                            </button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                    <td colspan="8" style="padding:48px 16px; text-align:center; color:var(--gray-400); font-size:14px;">
                        No users found.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if($users->hasPages()): ?>
    <div style="padding:12px 16px; border-top:1px solid var(--gray-100);">
        <?php echo e($users->links()); ?>

    </div>
    <?php endif; ?>
</div>


<?php if($showModal): ?>
<div style="position:fixed;inset:0;z-index:500;display:flex;align-items:center;justify-content:center;padding:20px;" x-data>
    <div style="position:absolute;inset:0;background:rgba(0,0,0,.5);" wire:click="closeModal"></div>
    <div style="position:relative;background:#fff;border-radius:14px;width:100%;max-width:580px;max-height:90vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,.2);">
        <div style="padding:20px 24px; border-bottom:1px solid var(--gray-100); display:flex; justify-content:space-between; align-items:center;">
            <div style="font-size:17px; font-weight:800; color:var(--gray-800);">
                <?php echo e($isEditing ? 'Edit User' : 'Add New User'); ?>

            </div>
            <button wire:click="closeModal" style="background:none;border:none;cursor:pointer;color:var(--gray-400);padding:4px;">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div style="padding:24px;">
            
            <div class="form-group">
                <label class="form-label">Full Name *</label>
                <input wire:model.defer="form_name" type="text" class="form-control" placeholder="e.g. Juan dela Cruz" autocomplete="name">
                <?php $__errorArgs = ['form_name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                
                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input wire:model.defer="form_email" type="email" class="form-control" placeholder="user@company.com" autocomplete="off">
                    <?php $__errorArgs = ['form_email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input wire:model.defer="form_username" type="text" class="form-control" placeholder="Optional" autocomplete="off">
                    <?php $__errorArgs = ['form_username'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
            </div>

            
            <div class="form-group">
                <label class="form-label">Role *</label>
                <select wire:model.defer="form_role_id" class="form-control">
                    <option value="">— Select a role —</option>
                    <?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $role): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($role->id); ?>"><?php echo e($role->name); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <?php $__errorArgs = ['form_role_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                <?php
                    $roleDesc = [
                        'admin'       => 'Full access to all modules including user management.',
                        'sales_admin' => 'Can create bookings and sales documents.',
                        'warehouse'   => 'Can view booking queue.',
                        'dpc'         => 'Can create picklists, delete DOs, and generate documents.',
                        'finance'     => 'View-only access to bookings, picklists, and documents.',
                    ];
                    $selectedRole = $roles->firstWhere('id', (int)$form_role_id);
                    $desc = $selectedRole ? ($roleDesc[$selectedRole->slug] ?? $selectedRole->description) : null;
                ?>
                <?php if($desc): ?>
                <div style="font-size:11px; color:var(--gray-400); margin-top:4px;">ℹ️ <?php echo e($desc); ?></div>
                <?php endif; ?>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                
                <div class="form-group">
                    <label class="form-label">Company</label>
                    <input wire:model.defer="form_company" type="text" class="form-control" placeholder="e.g. Sales">
                    <?php $__errorArgs = ['form_company'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Position</label>
                    <input wire:model.defer="form_position" type="text" class="form-control" placeholder="e.g. Sales">
                    <?php $__errorArgs = ['form_position'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Department</label>
                    <input wire:model.defer="form_department" type="text" class="form-control" placeholder="e.g. Sales">
                    <?php $__errorArgs = ['form_department'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Employee ID</label>
                    <input wire:model.defer="form_employee_id" type="text" class="form-control" placeholder="e.g. HBI00200">
                    <?php $__errorArgs = ['form_employee_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
            </div>

            
            <div style="background:var(--gray-50); border:1px solid var(--gray-200); border-radius:8px; padding:14px; margin-bottom:14px;">
                <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.6px; color:var(--gray-400); margin-bottom:12px;">
                    <?php echo e($isEditing ? 'Change Password (leave blank to keep current)' : 'Password'); ?>

                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div>
                        <label class="form-label" style="font-size:11px;">Password <?php echo e($isEditing ? '' : '*'); ?></label>
                        <input wire:model.defer="form_password" type="password" class="form-control"
                               placeholder="<?php echo e($isEditing ? 'Leave blank to keep' : 'Min. 8 characters'); ?>"
                               autocomplete="new-password">
                        <?php $__errorArgs = ['form_password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>
                    <div>
                        <label class="form-label" style="font-size:11px;">Confirm Password <?php echo e($isEditing ? '' : '*'); ?></label>
                        <input wire:model.defer="form_password_confirm" type="password" class="form-control"
                               placeholder="Re-enter password" autocomplete="new-password">
                    </div>
                </div>
            </div>

            
            <?php if($isEditing): ?>
            <div class="form-group">
                <label style="display:flex; align-items:center; gap:10px; cursor:pointer; user-select:none;">
                    <input wire:model.defer="form_is_active" type="checkbox"
                           style="width:16px;height:16px;accent-color:var(--primary);cursor:pointer;">
                    <span style="font-size:13px; font-weight:600; color:var(--gray-700);">Account is Active</span>
                </label>
            </div>
            <?php endif; ?>

            
            <div style="display:flex; gap:10px; justify-content:flex-end; padding-top:8px; border-top:1px solid var(--gray-100); margin-top:8px;">
                <button wire:click="closeModal" class="btn btn-outline">Cancel</button>
                <button wire:click="save" wire:loading.attr="disabled" wire:target="save" class="btn btn-primary">
                    <span wire:loading.remove wire:target="save"><?php echo e($isEditing ? 'Update User' : 'Create User'); ?></span>
                    <span wire:loading wire:target="save">Saving...</span>
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>


<?php if($showDeactivateModal): ?>
<div style="position:fixed;inset:0;z-index:600;display:flex;align-items:center;justify-content:center;padding:20px;">
    <div style="position:absolute;inset:0;background:rgba(0,0,0,.5);" wire:click="closeDeactivateModal"></div>
    <div style="position:relative;background:#fff;border-radius:12px;width:100%;max-width:380px;box-shadow:0 20px 60px rgba(0,0,0,.2);padding:24px;text-align:center;">
        <div style="width:48px;height:48px;background:#FEF2F2;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 14px;">
            <svg fill="none" stroke="#B91C1C" viewBox="0 0 24 24" width="22" height="22"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div style="font-size:16px; font-weight:800; color:var(--gray-800); margin-bottom:8px;">
            Toggle User Status
        </div>
        <p style="font-size:13px; color:var(--gray-500); margin-bottom:20px; line-height:1.5;">
            Are you sure you want to change the status of <strong><?php echo e($deactivateUserName); ?></strong>?
            The user will <?php echo e(optional(User::find($deactivateUserId))->is_active ? 'lose access to the system' : 'regain access'); ?>.
        </p>
        <div style="display:flex; gap:10px; justify-content:center;">
            <button wire:click="closeDeactivateModal" class="btn btn-outline">Cancel</button>
            <button wire:click="toggleActive" wire:loading.attr="disabled" class="btn btn-danger">
                <span wire:loading.remove>Confirm</span>
                <span wire:loading>Processing...</span>
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

</div>
<?php /**PATH C:\Users\joshua.rolloque\Downloads\STAR_SYSTEM_updated_delivery\resources\views/livewire/admin/user-management.blade.php ENDPATH**/ ?>