<div>
    <div class="page-header">
        <div class="page-title">Create Picklist</div>
        <div class="page-subtitle">Step 3 · Search by Sales Order or STAR DR number, then generate picklist form</div>
    </div>

    <?php if($created): ?>
    <div class="alert alert-success mb-4">
        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        Picklist created successfully!
        <a href="<?php echo e(route('picklists.index')); ?>" style="margin-left:8px;color:#166534;font-weight:700;text-decoration:underline;">View all picklists →</a>
    </div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;align-items:start;">

        
        <div>
            
            <div class="card mb-4">
                <div class="card-header">
                    <div class="card-title">Search Booking</div>
                    <span class="badge badge-primary">By SO Number or STAR DR</span>
                </div>

                
                <div style="position:relative;">
                    <label class="form-label">Sales Order (SO) / STAR DR Number</label>
                    <div style="display:flex;gap:10px;">
                        <div style="position:relative;flex:1;">
                            <input
                                wire:model="doNumber"
                                type="text"
                                class="form-control"
                                placeholder="Start typing SO or DR number…"
                                autocomplete="off"
                                wire:keydown.enter="searchBooking"
                                wire:keydown.escape="closeSuggestions">

                            
                            <?php if($showSuggest && count($suggestions) > 0): ?>
                            <div style="position:absolute;top:calc(100% + 4px);left:0;right:0;background:#fff;border:1.5px solid var(--gray-200);border-radius:10px;box-shadow:0 8px 30px rgba(0,0,0,.1);z-index:200;overflow:hidden;">
                                <div style="padding:6px 12px;font-size:10px;font-weight:700;color:var(--gray-400);text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid var(--gray-100);">
                                    <?php echo e(count($suggestions)); ?> booked DR(s) found
                                </div>
                                <?php $__currentLoopData = $suggestions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div
                                    wire:click="selectSuggestion('<?php echo e($s['do_number'] ?? $s['so_number']); ?>')"
                                    style="padding:10px 14px;cursor:pointer;transition:background .1s;border-bottom:1px solid var(--gray-50);"
                                    onmouseover="this.style.background='var(--gray-50)'"
                                    onmouseout="this.style.background=''">
                                    <div style="display:flex;align-items:center;justify-content:space-between;">
                                        <div>
                                            <div style="font-weight:700;font-size:13px;color:var(--primary);">
                                                <?php echo e($s['do_number'] ?? '—'); ?>

                                            </div>
                                            <div style="font-size:11px;color:var(--gray-500);margin-top:1px;">
                                                DR: <?php echo e($s['so_number']); ?> · <?php echo e($s['sold_to']); ?>

                                            </div>
                                        </div>
                                        <span class="badge badge-success" style="font-size:10px;">
                                            <?php echo e($s['pillar'] === 'gentrade_20' ? 'GT-20' : 'NM-70'); ?>

                                        </span>
                                    </div>
                                </div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <button wire:click="searchBooking" class="btn btn-primary" style="white-space:nowrap;">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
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
                </div>

                
                <?php if($notFound): ?>
                <div class="alert alert-warn mt-4" style="margin-top:14px;">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                    No booked STAR DR found for "<strong><?php echo e($doNumber); ?></strong>". Make sure it's been confirmed in Create Booking first.
                </div>
                <?php endif; ?>
            </div>

            
            <?php if($booking): ?>
            <div class="card" style="border-color:#BBF7D0;">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:16px;">
                    <div>
                        <div style="font-size:18px;font-weight:800;color:var(--primary);"><?php echo e($booking->so_number); ?></div>
                        <div style="font-size:12px;color:var(--gray-500);margin-top:2px;">SO: <?php echo e($booking->do_number ?? '—'); ?></div>
                    </div>
                    <span class="badge badge-booked">Booked</span>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;font-size:13px;margin-bottom:16px;">
                    <div><span style="color:var(--gray-500);">Sold To</span><br><strong><?php echo e($booking->sold_to); ?></strong></div>
                    <div><span style="color:var(--gray-500);">Ship To</span><br><strong><?php echo e($booking->ship_to); ?></strong></div>
                    <div><span style="color:var(--gray-500);">Storage</span><br><strong><?php echo e($booking->storage_location); ?></strong></div>
                    <div><span style="color:var(--gray-500);">Customer Ref</span><br><strong><?php echo e($booking->customer_reference); ?></strong></div>
                    <div><span style="color:var(--gray-500);">Pillar</span><br><strong><?php echo e($booking->pillar === 'gentrade_20' ? 'Gentrade (20)' : 'New Market (70)'); ?></strong></div>
                    <div><span style="color:var(--gray-500);">Trans. Code</span><br><strong><?php echo e($booking->transaction_code); ?></strong></div>
                </div>

                <div class="form-group">
                    <label class="form-label">Notes (optional)</label>
                    <textarea wire:model.defer="notes" class="form-control" rows="2" placeholder="Special warehouse instructions…" style="resize:vertical;"></textarea>
                </div>

                <button wire:click="createPicklist" class="btn btn-primary" style="width:100%;">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Generate Picklist Form
                </button>
            </div>
            <?php endif; ?>
        </div>

        
        <div>
            <?php if($booking && $booking->items->count() > 0): ?>
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Items Preview</div>
                    <span class="badge badge-gray"><?php echo e($booking->items->count()); ?> line(s)</span>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead><tr>
                            <th>#</th>
                            <th>Material Code</th>
                            <th>Description</th>
                            <th style="text-align:right;">Qty</th>
                            <th>UoM</th>
                            <th>Storage</th>
                        </tr></thead>
                        <tbody>
                        <?php $__currentLoopData = $booking->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td style="color:var(--gray-500);font-size:12px;"><?php echo e($item->item_number); ?></td>
                            <td><code style="font-size:12px;font-weight:700;color:var(--primary);"><?php echo e($item->material_code); ?></code></td>
                            <td style="font-size:12px;"><?php echo e($item->material_description ?? '—'); ?></td>
                            <td style="text-align:right;font-weight:600;"><?php echo e(number_format($item->quantity, 3)); ?></td>
                            <td style="font-size:12px;color:var(--gray-500);"><?php echo e($item->unit_of_measure); ?></td>
                            <td style="font-size:12px;"><?php echo e($item->storage_location); ?></td>
                        </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                        <tfoot>
                            <tr style="background:var(--gray-50);">
                                <td colspan="6" style="padding:10px 14px;font-size:12px;">
                                    <span style="color:var(--gray-500);">Total amount:</span>
                                    <strong style="margin-left:6px;">₱<?php echo e(number_format($booking->items->sum('total_amount'), 2)); ?></strong>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <?php elseif(!$booking): ?>
            
            <div class="card" style="background:var(--gray-50);border-style:dashed;">
                <div style="text-align:center;padding:32px 16px;">
                    <div style="width:52px;height:52px;background:var(--gray-100);border-radius:14px;display:flex;align-items:center;justify-content:center;margin:0 auto 14px;">
                        <svg width="26" height="26" fill="none" stroke="var(--gray-400)" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <div style="font-weight:700;font-size:14px;color:var(--gray-600);margin-bottom:6px;">Search for a Booking</div>
                    <div style="font-size:13px;color:var(--gray-400);line-height:1.6;">
                        Type a Sales Order (SO) number or STAR DR number in the search box.<br>
                        Suggestions appear automatically as you type.
                    </div>
                    <div style="margin-top:16px;padding:12px;background:#fff;border-radius:8px;border:1px solid var(--gray-200);text-align:left;">
                        <div style="font-size:11px;font-weight:700;color:var(--gray-500);text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px;">What you can search by:</div>
                        <div style="font-size:12px;color:var(--gray-600);line-height:1.8;">
                            ✓ SO Number (e.g. <code style="background:var(--gray-100);padding:1px 5px;border-radius:3px;">SO-2024-00001</code>)<br>
                            ✓ STAR DR Number (e.g. <code style="background:var(--gray-100);padding:1px 5px;border-radius:3px;">DR-2024-00001</code>)<br>
                            ✓ Customer/Sold-To code
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php /**PATH C:\xampp\htdocs\star_migrations\resources\views/livewire/picklist/create-picklist.blade.php ENDPATH**/ ?>