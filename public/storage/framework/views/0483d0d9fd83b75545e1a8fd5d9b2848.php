<div>


<?php if($created): ?>
<div style="background:linear-gradient(135deg,#DCFCE7,#BBF7D0);border:1.5px solid #86EFAC;border-radius:12px;padding:14px 18px;display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;">
    <div style="display:flex;align-items:center;gap:10px;">
        <div style="width:32px;height:32px;background:#16A34A;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <svg width="16" height="16" fill="none" stroke="#fff" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
        </div>
        <div>
            <div style="font-weight:700;font-size:14px;color:#14532D;">Picklist created successfully!</div>
            <div style="font-size:12px;color:#166534;margin-top:1px;">The warehouse team has been notified.</div>
        </div>
    </div>
    <a href="<?php echo e(route('picklists.index')); ?>" style="background:#16A34A;color:#fff;font-size:12px;font-weight:700;padding:7px 14px;border-radius:8px;text-decoration:none;white-space:nowrap;">
        View Picklists →
    </a>
</div>
<?php endif; ?>


<div style="margin-bottom:24px;">
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:4px;">
        <div style="width:28px;height:28px;background:var(--primary);border-radius:8px;display:flex;align-items:center;justify-content:center;">
            <svg width="14" height="14" fill="none" stroke="#fff" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        </div>
        <h1 style="font-size:20px;font-weight:800;color:var(--gray-800);margin:0;">Create Picklist</h1>
    </div>
    <p style="font-size:13px;color:var(--gray-400);margin:0 0 0 38px;">Search by Sales Order or STAR DR number, then generate a picklist form for the warehouse.</p>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;align-items:start;">

    
    <div style="display:flex;flex-direction:column;gap:16px;">

        
        <div class="card" style="padding:20px;">
            <div style="margin-bottom:16px;">
                <div style="font-size:13px;font-weight:700;color:var(--gray-700);margin-bottom:2px;">Find a Booking</div>
                <div style="font-size:12px;color:var(--gray-400);">Enter an SO or STAR DR number to load booking details.</div>
            </div>

            <label style="font-size:11px;font-weight:700;color:var(--gray-500);text-transform:uppercase;letter-spacing:.6px;display:block;margin-bottom:6px;">
                SO Number / STAR DR Number
            </label>

            <div style="display:flex;gap:8px;position:relative;">
                <div style="position:relative;flex:1;">
                    <svg style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--gray-400);pointer-events:none;" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="15" height="15">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input
                        wire:model="doNumber"
                        type="text"
                        class="form-control"
                        placeholder="e.g. SO20260622000001 or DO20260622000001"
                        autocomplete="off"
                        style="padding-left:34px;"
                        wire:keydown.enter="searchBooking"
                        wire:keydown.escape="closeSuggestions">

                    
                    <?php if($showSuggest && count($suggestions) > 0): ?>
                    <div style="position:absolute;top:calc(100% + 6px);left:0;right:0;background:#fff;border:1.5px solid var(--gray-200);border-radius:10px;box-shadow:0 12px 40px rgba(0,0,0,.12);z-index:200;overflow:hidden;">
                        <div style="padding:7px 12px;font-size:10px;font-weight:700;color:var(--gray-400);text-transform:uppercase;letter-spacing:.5px;background:var(--gray-50);border-bottom:1px solid var(--gray-100);">
                            <?php echo e(count($suggestions)); ?> result<?php echo e(count($suggestions) > 1 ? 's' : ''); ?> found
                        </div>
                        <?php $__currentLoopData = $suggestions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div
                            wire:click="selectSuggestion('<?php echo e($s['do_number'] ?? $s['so_number']); ?>')"
                            style="padding:10px 14px;cursor:pointer;border-bottom:1px solid var(--gray-50);transition:background .1s;"
                            onmouseover="this.style.background='#F8FAFF'"
                            onmouseout="this.style.background=''">
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                                <div>
                                    <div style="font-weight:700;font-size:13px;color:var(--primary);"><?php echo e($s['do_number'] ?? '—'); ?></div>
                                    <div style="font-size:11px;color:var(--gray-500);margin-top:2px;">
                                        Sales Order: <?php echo e($s['so_number']); ?> &nbsp;-&nbsp; <?php echo e($s['sold_to_name']); ?>

                                    </div>
                                </div>
                                <span style="background:<?php echo e($s['pillar'] === 'gentrade_20' ? '#EFF6FF' : '#F0FDF4'); ?>;color:<?php echo e($s['pillar'] === 'gentrade_20' ? '#1D4ED8' : '#166534'); ?>;font-size:10px;font-weight:700;padding:3px 8px;border-radius:4px;white-space:nowrap;flex-shrink:0;">
                                    <?php echo e($s['pillar'] === 'gentrade_20' ? 'GT-20' : 'NM-70'); ?>

                                </span>
                            </div>
                        </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                    <?php endif; ?>
                </div>

                <button wire:click="searchBooking" class="btn btn-primary" style="white-space:nowrap;padding:0 16px;">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="15" height="15"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    Search
                </button>
            </div>

            <?php $__errorArgs = ['doNumber'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
            <div class="form-error" style="margin-top:6px;"><?php echo e($message); ?></div>
            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

            
            <?php if($notFound): ?>
            <div style="margin-top:14px;background:#FFFBEB;border:1.5px solid #FCD34D;border-radius:8px;padding:12px 14px;display:flex;gap:10px;align-items:flex-start;">
                <svg width="16" height="16" fill="none" stroke="#92400E" viewBox="0 0 24 24" style="flex-shrink:0;margin-top:1px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                <div>
                    <div style="font-size:13px;font-weight:700;color:#92400E;">No booking found</div>
                    <div style="font-size:12px;color:#78350F;margin-top:2px;">
                        "<strong><?php echo e($doNumber); ?></strong>" has no booked STAR DR. Confirm it in <a href="<?php echo e(route('bookings.index')); ?>" style="color:#92400E;text-decoration:underline;">Create Booking</a> first.
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        
        <?php if($booking): ?>
        <div class="card" style="border:1.5px solid #86EFAC;padding:20px;">

            
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:16px;padding-bottom:14px;border-bottom:1px solid var(--gray-100);">
                <div>
                    <div style="font-size:11px;font-weight:700;color:var(--gray-400);text-transform:uppercase;letter-spacing:.6px;margin-bottom:3px;">STAR DR Number</div>
                    <div style="font-size:20px;font-weight:800;color:var(--primary);"><?php echo e($booking->so_number); ?></div>
                    <div style="font-size:12px;color:var(--gray-500);margin-top:2px;">SO: <?php echo e($booking->do_number ?? '—'); ?></div>
                </div>
                <span style="background:#DCFCE7;color:#166534;font-size:11px;font-weight:700;padding:4px 10px;border-radius:6px;flex-shrink:0;">Booked</span>
            </div>

            
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px;">
                <?php
                    $fields = [
                        ['label' => 'Sold To',       'value' => $booking->sold_to],
                        ['label' => 'Ship To',        'value' => $booking->ship_to],
                        ['label' => 'Storage Loc.',   'value' => $booking->storage_location],
                        ['label' => 'Customer Ref',   'value' => $booking->customer_reference],
                        ['label' => 'Pillar',         'value' => $booking->pillar === 'gentrade_20' ? 'Gentrade (20)' : 'New Market (70)'],
                        ['label' => 'Trans. Code',    'value' => $booking->transaction_code],
                    ];
                ?>
                <?php $__currentLoopData = $fields; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div style="background:var(--gray-50);border-radius:8px;padding:10px 12px;">
                    <div style="font-size:10px;font-weight:700;color:var(--gray-400);text-transform:uppercase;letter-spacing:.5px;margin-bottom:3px;"><?php echo e($f['label']); ?></div>
                    <div style="font-size:13px;font-weight:600;color:var(--gray-800);"><?php echo e($f['value'] ?? '—'); ?></div>
                </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>

            
            <div class="form-group" style="margin-bottom:16px;">
                <label style="font-size:11px;font-weight:700;color:var(--gray-500);text-transform:uppercase;letter-spacing:.6px;display:block;margin-bottom:6px;">
                    Warehouse Notes <span style="font-weight:400;text-transform:none;letter-spacing:0;">(optional)</span>
                </label>
                <textarea wire:model.defer="notes" class="form-control" rows="2"
                    placeholder="Special instructions for the warehouse team…"
                    style="resize:vertical;font-size:13px;"></textarea>
            </div>

            
            <button wire:click="createPicklist" wire:loading.attr="disabled" class="btn btn-primary" style="width:100%;padding:12px;font-size:14px;font-weight:700;justify-content:center;">
                <span wire:loading.remove wire:target="createPicklist" style="display:flex;align-items:center;gap:8px;">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Generate Picklist Form
                </span>
            </button>
        </div>
        <?php endif; ?>

    </div>

    
    <div>
        <?php if($booking && $booking->items->count() > 0): ?>
        <div class="card" style="padding:0;overflow:hidden;">
            <div style="padding:14px 16px;border-bottom:1px solid var(--gray-100);display:flex;justify-content:space-between;align-items:center;">
                <div>
                    <div style="font-size:13px;font-weight:700;color:var(--gray-800);">Items Preview</div>
                    <div style="font-size:11px;color:var(--gray-400);margin-top:1px;">Review before generating</div>
                </div>
                <span style="background:var(--gray-100);color:var(--gray-600);font-size:11px;font-weight:700;padding:3px 10px;border-radius:20px;">
                    <?php echo e($booking->items->count()); ?> line<?php echo e($booking->items->count() > 1 ? 's' : ''); ?>

                </span>
            </div>

            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;">
                    <thead>
                        <tr style="background:var(--gray-50);">
                            <th style="padding:9px 14px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--gray-500);">#</th>
                            <th style="padding:9px 14px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--gray-500);">Material</th>
                            <th style="padding:9px 14px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--gray-500);">Description</th>
                            <th style="padding:9px 14px;text-align:right;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--gray-500);">Qty</th>
                            <th style="padding:9px 14px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--gray-500);">UoM</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $__currentLoopData = $booking->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr style="border-top:1px solid var(--gray-100);<?php echo e($i % 2 === 0 ? '' : 'background:var(--gray-50);'); ?>">
                        <td style="padding:10px 14px;font-size:12px;color:var(--gray-400);font-weight:600;"><?php echo e($item->item_number); ?></td>
                        <td style="padding:10px 14px;">
                            <code style="font-size:12px;font-weight:700;color:var(--primary);background:#EFF6FF;padding:2px 6px;border-radius:4px;"><?php echo e($item->material_code); ?></code>
                        </td>
                        <td style="padding:10px 14px;font-size:12px;color:var(--gray-700);max-width:160px;"><?php echo e($item->material_description ?? '—'); ?></td>
                        <td style="padding:10px 14px;text-align:right;font-weight:700;font-size:13px;color:var(--gray-800);"><?php echo e(number_format($item->quantity, 3)); ?></td>
                        <td style="padding:10px 14px;font-size:12px;color:var(--gray-500);"><?php echo e($item->unit_of_measure); ?></td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>

            
            <div style="padding:12px 16px;border-top:1.5px solid var(--gray-100);background:var(--gray-50);display:flex;justify-content:space-between;align-items:center;">
                <span style="font-size:12px;color:var(--gray-500);">Total Amount</span>
                <span style="font-size:16px;font-weight:800;color:var(--gray-800);">₱<?php echo e(number_format($booking->items->sum('total_amount'), 2)); ?></span>
            </div>
        </div>

        <?php else: ?>
        
        <div style="border:2px dashed var(--gray-200);border-radius:14px;padding:48px 24px;text-align:center;background:var(--gray-50);">
            <div style="width:56px;height:56px;background:#fff;border:1.5px solid var(--gray-200);border-radius:14px;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                <svg width="26" height="26" fill="none" stroke="var(--gray-300)" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </div>
            <div style="font-size:15px;font-weight:700;color:var(--gray-600);margin-bottom:6px;">No booking loaded</div>
            <div style="font-size:13px;color:var(--gray-400);line-height:1.6;max-width:240px;margin:0 auto;">
                Search for an SO or STAR DR number on the left — items will appear here for review before you generate.
            </div>

            <div style="margin-top:20px;background:#fff;border:1px solid var(--gray-200);border-radius:10px;padding:14px;text-align:left;display:inline-block;min-width:240px;">
                <div style="font-size:10px;font-weight:700;color:var(--gray-400);text-transform:uppercase;letter-spacing:.6px;margin-bottom:8px;">Accepted formats</div>
                <div style="display:flex;flex-direction:column;gap:6px;">
                    <div style="display:flex;align-items:center;gap:8px;font-size:12px;color:var(--gray-600);">
                        <span style="color:#16A34A;font-weight:700;">✓</span>
                        SO Number &nbsp;<code style="background:var(--gray-100);padding:1px 6px;border-radius:4px;font-size:11px;">SO20260622000001</code>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;font-size:12px;color:var(--gray-600);">
                        <span style="color:#16A34A;font-weight:700;">✓</span>
                        STAR DR &nbsp;<code style="background:var(--gray-100);padding:1px 6px;border-radius:4px;font-size:11px;">DO20260622000001</code>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;font-size:12px;color:var(--gray-600);">
                        <span style="color:#16A34A;font-weight:700;">✓</span>
                        Customer / Sold-To code
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

</div>

<style>
@keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
</style>

</div><?php /**PATH C:\xampp\htdocs\star_migrations_with_history\resources\views/livewire/picklist/create-picklist.blade.php ENDPATH**/ ?>