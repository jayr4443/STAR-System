<div>


<?php if($created): ?>
<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;background:#F0FDF4;border:0.5px solid #86EFAC;border-radius:10px;padding:12px 16px;margin-bottom:20px;">
    <div style="display:flex;align-items:center;gap:10px;">
        <svg width="18" height="18" fill="none" stroke="#16A34A" viewBox="0 0 24 24" style="flex-shrink:0;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <div>
            <div style="font-size:13px;font-weight:500;color:#14532D;">Picklist created</div>
            <div style="font-size:12px;color:#166534;margin-top:1px;">The warehouse team has been notified.</div>
        </div>
    </div>
    <a href="<?php echo e(route('picklists.index')); ?>" style="font-size:12px;font-weight:500;color:#16A34A;text-decoration:none;white-space:nowrap;padding:5px 12px;border:0.5px solid #86EFAC;border-radius:6px;">
        View picklists →
    </a>
</div>
<?php endif; ?>


<div style="margin-bottom:22px;">
    <div style="display:flex;align-items:center;gap:8px;margin-bottom:3px;">
        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color:var(--gray-500);flex-shrink:0;">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
        </svg>
        <h1 style="font-size:17px;font-weight:600;color:var(--gray-800);margin:0;">Create picklist</h1>
    </div>
    <p style="font-size:12px;color:var(--gray-400);margin:0 0 0 24px;line-height:1.5;">Search by sales order or STAR DR number, then generate a picklist for the warehouse.</p>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;align-items:start;">

    
    <div style="display:flex;flex-direction:column;gap:12px;">

        
        <div class="card" style="padding:16px;position:sticky;top:16px;z-index:20;">
            <label style="font-size:11px;font-weight:500;color:var(--gray-500);text-transform:uppercase;letter-spacing:.6px;display:block;margin-bottom:6px;">
                SO / STAR DR number
            </label>

            <div style="display:flex;gap:8px;position:relative;">
                <div style="position:relative;flex:1;">
                    <svg style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--gray-400);pointer-events:none;" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input
                        wire:model.debounce.400ms="doNumber"
                        type="text"
                        class="form-control"
                        placeholder="e.g. SO20260622000001 or DO20260622000001"
                        autocomplete="off"
                        style="padding-left:32px;font-size:13px;"
                        wire:keydown.enter="searchBooking"
                        wire:keydown.escape="closeSuggestions">

                    
                    <?php if($showSuggest && count($suggestions) > 0): ?>
                    <div style="position:absolute;top:calc(100% + 6px);left:0;right:0;background:#fff;border:0.5px solid var(--gray-200);border-radius:10px;box-shadow:0 8px 24px rgba(0,0,0,.08);z-index:200;overflow:hidden;">
                        <div style="padding:6px 12px;font-size:10px;font-weight:500;color:var(--gray-400);text-transform:uppercase;letter-spacing:.5px;background:var(--gray-50);border-bottom:0.5px solid var(--gray-100);">
                            <?php echo e(count($suggestions)); ?> result<?php echo e(count($suggestions) > 1 ? 's' : ''); ?> found
                        </div>
                        <?php $__currentLoopData = $suggestions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div
                            wire:click="selectSuggestion('<?php echo e($s['do_number'] ?? $s['so_number']); ?>')"
                            style="padding:10px 14px;cursor:pointer;border-bottom:0.5px solid var(--gray-100);transition:background .1s;display:flex;align-items:center;justify-content:space-between;gap:8px;"
                            onmouseover="this.style.background='var(--gray-50)'"
                            onmouseout="this.style.background=''">
                            <div>
                                <div style="font-size:13px;font-weight:500;color:var(--primary);"><?php echo e($s['do_number'] ?? '—'); ?></div>
                                <div style="font-size:11px;color:var(--gray-500);margin-top:2px;">
                                    <?php echo e($s['so_number']); ?> &nbsp;·&nbsp; <?php echo e($s['sold_to_name']); ?>

                                </div>
                            </div>
                            <span style="background:<?php echo e($s['pillar'] === 'gentrade_20' ? '#EFF6FF' : '#F0FDF4'); ?>;color:<?php echo e($s['pillar'] === 'gentrade_20' ? '#1D4ED8' : '#166534'); ?>;font-size:10px;font-weight:500;padding:2px 8px;border-radius:999px;white-space:nowrap;flex-shrink:0;">
                                <?php echo e($s['pillar'] === 'gentrade_20' ? 'GT-20' : 'NM-70'); ?>

                            </span>
                        </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                    <?php endif; ?>
                </div>

                <button wire:click="searchBooking" class="btn btn-primary" style="white-space:nowrap;padding:0 14px;font-size:13px;">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="13" height="13" style="margin-right:5px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    Search
                </button>
            </div>

            <?php $__errorArgs = ['doNumber'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
            <div class="form-error" style="margin-top:6px;font-size:12px;"><?php echo e($message); ?></div>
            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

            
            <?php if($notFound): ?>
            <div style="margin-top:12px;background:#FFFBEB;border:0.5px solid #FCD34D;border-radius:8px;padding:11px 13px;display:flex;gap:9px;align-items:flex-start;">
                <svg width="14" height="14" fill="none" stroke="#92400E" viewBox="0 0 24 24" style="flex-shrink:0;margin-top:2px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                <div>
                    <div style="font-size:12px;font-weight:500;color:#92400E;">No booking found</div>
                    <div style="font-size:12px;color:#78350F;margin-top:2px;">
                        "<strong><?php echo e($doNumber); ?></strong>" has no booked STAR DR. Confirm it in <a href="<?php echo e(route('bookings.index')); ?>" style="color:#92400E;">Create Booking</a> first.
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        
        <?php if($booking): ?>
        <div class="card" style="padding:16px;border:0.5px solid #86EFAC;">

            
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:14px;padding-bottom:12px;border-bottom:0.5px solid var(--gray-100);">
                <div>
                    <div style="font-size:10px;font-weight:500;color:var(--gray-400);text-transform:uppercase;letter-spacing:.6px;margin-bottom:3px;">STAR DR number</div>
                    <div style="font-size:18px;font-weight:600;color:var(--primary);"><?php echo e($booking->so_number); ?></div>
                    <div style="font-size:12px;color:var(--gray-500);margin-top:2px;">DO: <?php echo e($booking->do_number ?? '—'); ?></div>
                </div>
                <span style="background:#F0FDF4;color:#166534;font-size:11px;font-weight:500;padding:3px 10px;border-radius:999px;border:0.5px solid #86EFAC;flex-shrink:0;">Booked</span>
            </div>

            
            <?php
                $soldName = $booking->sold_to_name ?? $booking->customer?->name ?? '—';
                $soldBp   = $booking->sold_to ?? $booking->customer?->bp_code ?? '—';
                $shipName = $booking->ship_to_name ?? $booking->sold_to_name ?? $booking->customer?->name ?? '—';
                $shipBp   = $booking->ship_to ?? $booking->sold_to ?? $booking->customer?->bp_code ?? '—';

                $isSameShipTo  = filled($shipBp) && filled($soldBp) && (string)$shipBp === (string)$soldBp;
                $relationLabel = $isSameShipTo ? 'Same as sold-to' : 'Linked sold-to';

                $soldRegion  = $booking->sold_to_region ?? '';
                $shipRegion  = $booking->ship_to_region ?? $soldRegion;
                $soldAddress = $booking->sold_to_address ?? '';
                $shipAddress = $booking->ship_to_address ?? ($isSameShipTo ? $soldAddress : '');
            ?>

            
            <div style="margin-bottom:14px;">
                <div style="font-size:10px;font-weight:500;color:var(--gray-400);text-transform:uppercase;letter-spacing:.6px;margin-bottom:10px;">Customer</div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">

                    
                    <div>
                        <div style="font-size:10px;font-weight:500;color:var(--gray-400);text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px;">Sold to</div>
                        <div style="font-size:13px;font-weight:500;color:var(--gray-800);margin-bottom:5px;line-height:1.35;"><?php echo e($soldName ?: '—'); ?></div>
                        <div style="font-size:12px;color:var(--gray-500);margin-bottom:3px;">BP: <?php echo e($soldBp ?: '—'); ?></div>
                        <div style="font-size:12px;color:var(--gray-500);margin-bottom:3px;"><?php echo e(filled($soldRegion) ? $soldRegion : 'No region.'); ?></div>
                        <div style="font-size:12px;color:var(--gray-500);line-height:1.4;"><?php echo e(filled($soldAddress) ? $soldAddress : 'No address.'); ?></div>
                    </div>

                    
                    <div>
                        <div style="display:flex;align-items:center;gap:5px;margin-bottom:6px;">
                            <div style="font-size:10px;font-weight:500;color:var(--gray-400);text-transform:uppercase;letter-spacing:.5px;">Ship to</div>
                            <span style="background:#EFF6FF;color:#1D4ED8;font-size:10px;font-weight:500;padding:1px 7px;border-radius:999px;"><?php echo e($relationLabel); ?></span>
                        </div>
                        <div style="font-size:13px;font-weight:500;color:var(--gray-800);margin-bottom:5px;line-height:1.35;"><?php echo e($shipName ?: '—'); ?></div>
                        <div style="font-size:12px;color:var(--gray-500);margin-bottom:3px;">BP: <?php echo e($shipBp ?: '—'); ?></div>
                        <div style="font-size:12px;color:var(--gray-500);margin-bottom:3px;"><?php echo e(filled($shipRegion) ? $shipRegion : 'No region.'); ?></div>
                        <div style="font-size:12px;color:var(--gray-500);line-height:1.4;"><?php echo e(filled($shipAddress) ? $shipAddress : 'No address.'); ?></div>
                    </div>
                </div>
            </div>

            <div style="border-top:0.5px solid var(--gray-100);margin-bottom:14px;padding-top:12px;">
                <div style="display:flex;gap:20px;">

                    
                    <div style="flex:1;">
                        <div style="font-size:10px;font-weight:500;color:var(--gray-400);text-transform:uppercase;letter-spacing:.6px;margin-bottom:4px;">Pillar</div>
                        <div style="font-size:13px;font-weight:500;color:var(--gray-800);">
                            <?php echo e(match($booking->pillar) {
                                'gentrade_20'   => 'Gen. Trade (20)',
                                'new_market_10' => 'NM Consign (10)',
                                'new_market_70' => 'New Market (70)',
                                default         => $booking->pillar ?? '—'
                            }); ?>

                        </div>
                    </div>

                    
                    <div style="flex:1;">
                        <div style="font-size:10px;font-weight:500;color:var(--gray-400);text-transform:uppercase;letter-spacing:.6px;margin-bottom:4px;">Storage location</div>
                        <div style="font-size:13px;font-weight:500;color:var(--gray-800);"><?php echo e($booking->storage_location ?? '—'); ?></div>
                    </div>

                    
                    <div style="flex:1;">
                        <div style="font-size:10px;font-weight:500;color:var(--gray-400);text-transform:uppercase;letter-spacing:.6px;margin-bottom:4px;">Customer ref</div>
                        <div style="font-size:13px;font-weight:500;color:var(--gray-800);"><?php echo e($booking->customer_reference ?: '—'); ?></div>
                    </div>

                </div>
            </div>

            
            <div class="form-group" style="margin-bottom:14px;">
                <label style="font-size:11px;font-weight:500;color:var(--gray-500);text-transform:uppercase;letter-spacing:.6px;display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;">
                    <span>Warehouse notes <span style="font-weight:400;text-transform:none;letter-spacing:0;color:var(--gray-400);">(optional)</span></span>
                    <?php
if (! isset($_instance)) {
    $html = \Livewire\Livewire::mount('a-i.ai-note-generator', ['type' => 'booking', 'entityId' => $booking?->id, 'targetField' => 'notes'])->html();
} elseif ($_instance->childHasBeenRendered('l4181589691-0')) {
    $componentId = $_instance->getRenderedChildComponentId('l4181589691-0');
    $componentTag = $_instance->getRenderedChildComponentTagName('l4181589691-0');
    $html = \Livewire\Livewire::dummyMount($componentId, $componentTag);
    $_instance->preserveRenderedChild('l4181589691-0');
} else {
    $response = \Livewire\Livewire::mount('a-i.ai-note-generator', ['type' => 'booking', 'entityId' => $booking?->id, 'targetField' => 'notes']);
    $html = $response->html();
    $_instance->logRenderedChild('l4181589691-0', $response->id(), \Livewire\Livewire::getRootElementTagName($html));
}
echo $html;
?>
                </label>
                <textarea wire:model.defer="notes" class="form-control" rows="2"
                    placeholder="Special instructions for the warehouse team…"
                    style="resize:vertical;font-size:13px;"></textarea>
            </div>

            
            
            <button wire:click="createPicklist" wire:loading.attr="disabled" class="btn btn-primary" style="width:100%;padding:10px;font-size:13px;font-weight:500;justify-content:center;display:flex;align-items:center;gap:7px;">
                <span wire:loading.remove wire:target="createPicklist" style="display:contents;">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Generate picklist form
                </span>
                <span wire:loading wire:target="createPicklist" style="display:contents;">
                    <svg style="animation:spin .8s linear infinite;" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h5M20 20v-5h-5M4 9a9 9 0 0115-3.4M20 15a9 9 0 01-15 3.4"/></svg>
                    Generating…
                </span>
            </button>
        </div>
        <?php endif; ?>

    </div>

    
    <div>
        <?php if($booking && $booking->items->count() > 0): ?>
        <div class="card" style="padding:0;overflow:hidden;">
            <div style="padding:12px 16px;border-bottom:0.5px solid var(--gray-100);display:flex;justify-content:space-between;align-items:center;">
                <div>
                    <div style="font-size:13px;font-weight:500;color:var(--gray-800);">Items preview</div>
                    <div style="font-size:11px;color:var(--gray-400);margin-top:1px;">Review before generating</div>
                </div>
                <span style="background:var(--gray-100);color:var(--gray-500);font-size:11px;font-weight:500;padding:2px 10px;border-radius:999px;">
                    <?php echo e($booking->items->count()); ?> line<?php echo e($booking->items->count() > 1 ? 's' : ''); ?>

                </span>
            </div>

            <?php
                $itemsTotal = $booking->items->count();
                $itemsPerPage = $itemsPerPage ?? 10;
                $itemsTotalPages = max(1, (int) ceil($itemsTotal / $itemsPerPage));
                $itemsPage = min(max(1, $itemsPage ?? 1), $itemsTotalPages);
                $itemsStart = ($itemsPage - 1) * $itemsPerPage;
                $previewItems = $booking->items->slice($itemsStart, $itemsPerPage)->values();
                $showingFrom = $itemsTotal > 0 ? $itemsStart + 1 : 0;
                $showingTo = min($itemsStart + $itemsPerPage, $itemsTotal);
            ?>

            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;">
                    <thead>
                        <tr style="background:var(--gray-50);">
                            <th style="padding:8px 14px;text-align:left;font-size:10px;font-weight:500;text-transform:uppercase;letter-spacing:.5px;color:var(--gray-400);">#</th>
                            <th style="padding:8px 14px;text-align:left;font-size:10px;font-weight:500;text-transform:uppercase;letter-spacing:.5px;color:var(--gray-400);">Material</th>
                            <th style="padding:8px 14px;text-align:left;font-size:10px;font-weight:500;text-transform:uppercase;letter-spacing:.5px;color:var(--gray-400);">Description</th>
                            <th style="padding:8px 14px;text-align:right;font-size:10px;font-weight:500;text-transform:uppercase;letter-spacing:.5px;color:var(--gray-400);">Qty</th>
                            <th style="padding:8px 14px;text-align:left;font-size:10px;font-weight:500;text-transform:uppercase;letter-spacing:.5px;color:var(--gray-400);">UoM</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $__currentLoopData = $previewItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr style="border-top:0.5px solid var(--gray-100);<?php echo e(($itemsStart + $i) % 2 !== 0 ? 'background:var(--gray-50);' : ''); ?>">
                        <td style="padding:10px 14px;font-size:12px;color:var(--gray-400);"><?php echo e($item->item_number); ?></td>
                        <td style="padding:10px 14px;">
                            <code style="font-size:11px;font-weight:500;color:var(--primary);background:#EFF6FF;padding:2px 6px;border-radius:4px;"><?php echo e($item->material_code); ?></code>
                        </td>
                        <td style="padding:10px 14px;font-size:12px;color:var(--gray-600);max-width:160px;"><?php echo e($item->material_description ?? '—'); ?></td>
                        <td style="padding:10px 14px;text-align:right;font-weight:500;font-size:13px;color:var(--gray-800);"><?php echo e(number_format($item->quantity, 0)); ?></td>
                        <td style="padding:10px 14px;font-size:12px;color:var(--gray-400);"><?php echo e($item->unit_of_measure); ?></td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>

            
            <div style="padding:10px 16px;border-top:0.5px solid var(--gray-100);background:#fff;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
                <div style="font-size:11px;color:var(--gray-400);">
                    Showing <?php echo e($showingFrom); ?>–<?php echo e($showingTo); ?> of <?php echo e($itemsTotal); ?> item<?php echo e($itemsTotal > 1 ? 's' : ''); ?>

                </div>

                <?php if($itemsTotalPages > 1): ?>
                <div style="display:flex;align-items:center;gap:6px;">
                    <button type="button" wire:click="previousItemsPage" <?php if($itemsPage <= 1): echo 'disabled'; endif; ?>
                        style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:<?php echo e($itemsPage <= 1 ? 'var(--gray-50)' : '#fff'); ?>;color:<?php echo e($itemsPage <= 1 ? 'var(--gray-300)' : 'var(--gray-600)'); ?>;font-size:11px;font-weight:500;cursor:<?php echo e($itemsPage <= 1 ? 'not-allowed' : 'pointer'); ?>;">
                        Prev
                    </button>

                    <?php for($page = 1; $page <= $itemsTotalPages; $page++): ?>
                        <?php if($page === 1 || $page === $itemsTotalPages || abs($page - $itemsPage) <= 1): ?>
                            <button type="button" wire:click="gotoItemsPage(<?php echo e($page); ?>)"
                                style="min-width:28px;padding:5px 8px;border:0.5px solid <?php echo e($page === $itemsPage ? 'var(--primary)' : 'var(--gray-200)'); ?>;border-radius:6px;background:<?php echo e($page === $itemsPage ? 'var(--primary)' : '#fff'); ?>;color:<?php echo e($page === $itemsPage ? '#fff' : 'var(--gray-600)'); ?>;font-size:11px;font-weight:500;cursor:pointer;">
                                <?php echo e($page); ?>

                            </button>
                        <?php elseif($page === 2 || $page === $itemsTotalPages - 1): ?>
                            <span style="font-size:11px;color:var(--gray-300);padding:0 2px;">…</span>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <button type="button" wire:click="nextItemsPage" <?php if($itemsPage >= $itemsTotalPages): echo 'disabled'; endif; ?>
                        style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:<?php echo e($itemsPage >= $itemsTotalPages ? 'var(--gray-50)' : '#fff'); ?>;color:<?php echo e($itemsPage >= $itemsTotalPages ? 'var(--gray-300)' : 'var(--gray-600)'); ?>;font-size:11px;font-weight:500;cursor:<?php echo e($itemsPage >= $itemsTotalPages ? 'not-allowed' : 'pointer'); ?>;">
                        Next
                    </button>
                </div>
                <?php endif; ?>
            </div>

            <div style="padding:11px 16px;border-top:0.5px solid var(--gray-100);background:var(--gray-50);display:flex;justify-content:space-between;align-items:center;">
                <span style="font-size:12px;color:var(--gray-400);">Total amount</span>
                <span style="font-size:15px;font-weight:600;color:var(--gray-800);">₱<?php echo e(number_format($booking->items->sum('total_amount'), 2)); ?></span>
            </div>
        </div>

        <?php else: ?>
        
        <div style="border:0.5px dashed var(--gray-200);border-radius:12px;padding:40px 24px;text-align:center;background:var(--gray-50);">
            <svg width="28" height="28" fill="none" stroke="var(--gray-300)" viewBox="0 0 24 24" style="margin:0 auto 12px;display:block;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <div style="font-size:13px;font-weight:500;color:var(--gray-500);margin-bottom:5px;">No booking loaded</div>
            <div style="font-size:12px;color:var(--gray-400);line-height:1.6;max-width:220px;margin:0 auto 16px;">
                Search for an SO or STAR DR number — items will appear here for review.
            </div>

            <div style="background:#fff;border:0.5px solid var(--gray-200);border-radius:8px;padding:12px;text-align:left;display:inline-block;min-width:220px;">
                <div style="font-size:10px;font-weight:500;color:var(--gray-400);text-transform:uppercase;letter-spacing:.6px;margin-bottom:8px;">Accepted formats</div>
                <div style="display:flex;flex-direction:column;gap:5px;">
                    <div style="display:flex;align-items:center;gap:7px;font-size:12px;color:var(--gray-500);">
                        <svg width="12" height="12" fill="none" stroke="#16A34A" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <code style="background:var(--gray-100);padding:1px 6px;border-radius:4px;font-size:11px;">SO20260622000001</code>
                    </div>
                    <div style="display:flex;align-items:center;gap:7px;font-size:12px;color:var(--gray-500);">
                        <svg width="12" height="12" fill="none" stroke="#16A34A" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <code style="background:var(--gray-100);padding:1px 6px;border-radius:4px;font-size:11px;">DO20260622000001</code>
                    </div>
                    <div style="display:flex;align-items:center;gap:7px;font-size:12px;color:var(--gray-500);">
                        <svg width="12" height="12" fill="none" stroke="#16A34A" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        Customer / sold-to code
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

</div>



</div><?php /**PATH C:\Users\joshua.rolloque\Downloads\CBK-STAR-main\resources\views/livewire/picklist/create-picklist.blade.php ENDPATH**/ ?>