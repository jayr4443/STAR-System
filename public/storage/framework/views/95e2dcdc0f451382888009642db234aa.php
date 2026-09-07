<div>


<?php if($created && $createdBookingId): ?>
<div style="text-align:center;padding:48px 24px;background:#fff;border-radius:14px;border:1px solid #BBF7D0;box-shadow:0 4px 20px rgba(0,0,0,.06);">
    <div style="width:64px;height:64px;background:#DCFCE7;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
        <svg width="30" height="30" fill="none" stroke="#16A34A" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
    </div>
    <div style="font-size:22px;font-weight:800;color:#166534;margin-bottom:6px;"><?php echo e($workflowMode === 'replacement' ? 'Replacement Created' : 'Sales Document Created'); ?></div>
    <p style="color:var(--gray-500);font-size:14px;margin-bottom:28px;max-width:420px;margin-left:auto;margin-right:auto;line-height:1.6;"><?php echo e($workflowMode === 'replacement' ? 'The ZSER replacement and its POA were created successfully.' : 'The sales document has been successfully booked. You can print the DR or go back to all bookings.'); ?></p>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
        <a href="<?php echo e(route('picklists.print.booking', $createdBookingId)); ?>" target="_blank" style="background:#F59E0B;color:#111;border:none;padding:10px 20px;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:6px;">
            🖨 Print SO
        </a>
        <?php if($createdPoaId): ?>
        <a href="<?php echo e(route('poa.print', $createdPoaId)); ?>" target="_blank" style="background:#1E3A8A;color:#fff;border:none;padding:10px 20px;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:6px;">
            Print POA
        </a>
        <?php endif; ?>
        <a href="<?php echo e($workflowMode === 'replacement' ? route('replacements.index') : route('bookings.index')); ?>" class="btn btn-primary"><?php echo e($workflowMode === 'replacement' ? 'View Replacements' : 'View All Bookings'); ?></a>
        <button wire:click="createAnother" wire:loading.attr="disabled" wire:target="createAnother" class="btn btn-outline">
            <span wire:loading.remove wire:target="createAnother"><?php echo e($workflowMode === 'replacement' ? 'Create Another Replacement' : 'Create Another'); ?></span>
            <span wire:loading wire:target="createAnother">
                <svg class="animate-spin" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block; vertical-align:middle;">
                    <circle cx="12" cy="12" r="10"/>
                    <path d="M12 2a10 10 0 0 1 10 10"/>
                </svg>
                Creating...
            </span>
        </button>
    </div>
</div>
<?php endif; ?>


<?php if(!($created && $createdBookingId)): ?>


<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
    <div>
        <h1 style="font-size:20px;font-weight:800;color:var(--gray-800);"><?php echo e($workflowMode === 'replacement' ? 'New Replacement' : 'Create Sales Document'); ?></h1>
        <p style="color:var(--gray-400);font-size:13px;margin-top:2px;"><?php echo e($workflowMode === 'replacement' ? match($step) { 1 => 'Step 1 · Find the original order', 2 => 'Step 2 · Select items and verify SAP scrap', default => 'Step 3 · Complete details and review' } : ($step === 1 ? 'Step 1 · Order Type & Organizational Data' : 'Step 2 · Item Data & Conditions')); ?></p>
    </div>
    <?php if($workflowMode === 'replacement'): ?>
    <div class="rx-progress" aria-label="Replacement progress">
        <?php $__currentLoopData = ['Original Order', 'Items & Scrap', 'Review']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $number => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php $progressStep = $number + 1; ?>
            <div class="rx-progress-item <?php echo e($step >= $progressStep ? 'is-active' : ''); ?> <?php echo e($step === $progressStep ? 'is-current' : ''); ?>">
                <span><?php echo e($progressStep); ?></span><strong><?php echo e($label); ?></strong>
            </div>
            <?php if($progressStep < 3): ?><i class="rx-progress-line <?php echo e($step > $progressStep ? 'is-active' : ''); ?>"></i><?php endif; ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <?php else: ?>
    <div style="display:flex;align-items:center;gap:6px;">
        <div style="display:flex;align-items:center;gap:6px;">
            <div style="width:28px;height:28px;border-radius:50%;background:<?php echo e($step >= 1 ? 'var(--primary)' : 'var(--gray-200)'); ?>;color:#fff;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;">1</div>
            <span style="font-size:12px;font-weight:<?php echo e($step===1 ? '700' : '500'); ?>;color:<?php echo e($step===1 ? 'var(--gray-800)' : 'var(--gray-400)'); ?>;">Header</span>
        </div>
        <div style="width:28px;height:1px;background:var(--gray-200);"></div>
        <div style="display:flex;align-items:center;gap:6px;">
            <div style="width:28px;height:28px;border-radius:50%;background:<?php echo e($step >= 2 ? 'var(--primary)' : 'var(--gray-200)'); ?>;color:<?php echo e($step >= 2 ? '#fff' : 'var(--gray-400)'); ?>;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;">2</div>
            <span style="font-size:12px;font-weight:<?php echo e($step===2 ? '700' : '500'); ?>;color:<?php echo e($step===2 ? 'var(--gray-800)' : 'var(--gray-400)'); ?>;">Item Data</span>
        </div>
    </div>
    <?php endif; ?>
</div>


<?php if($step === 1): ?>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:20px;align-items:start;">

    
    <div class="card">
        <div class="card-header">
            <div class="card-title"><?php echo e($workflowMode === 'replacement' ? 'Find Original Order' : 'Order Type'); ?></div>
        </div>

        <?php if($order_type !== 'ZSER'): ?>
        <div style="background:#EFF6FF;border:1px solid #BFDBFE;border-radius:8px;padding:12px 14px;margin-bottom:16px;">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:#1E40AF;margin-bottom:8px;">📋 Document Numbers (Auto-Assigned)</div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div>
                    <div style="font-size:10px;color:#6B7280;margin-bottom:3px;">SALES ORDER (SO) #</div>
                    <div style="font-size:13px;font-weight:800;color:#1E3A8A;background:#fff;border:1px solid #BFDBFE;border-radius:6px;padding:6px 10px;letter-spacing:.5px;">
                        <?php echo e($preview_so_number ?: 'Auto-generated'); ?>

                    </div>
                </div>
                <div>
                    <div style="font-size:10px;color:#6B7280;margin-bottom:3px;">DELIVERY ORDER (DO) #</div>
                    <div style="font-size:13px;font-weight:800;color:#1E3A8A;background:#fff;border:1px solid #BFDBFE;border-radius:6px;padding:6px 10px;letter-spacing:.5px;">
                        <?php echo e($preview_do_number ?: 'Auto-generated'); ?>

                    </div>
                </div>
            </div>
            <div style="font-size:11px;color:#6B7280;margin-top:6px;">These numbers are assigned automatically when the document is created.</div>
        </div>
        <?php endif; ?>

        <div class="order-type-grid" x-data="{ selectedOrderType: <?php if ((object) ('order_type') instanceof \Livewire\WireDirective) : ?>window.Livewire.find('<?php echo e($_instance->id); ?>').entangle('<?php echo e('order_type'->value()); ?>')<?php echo e('order_type'->hasModifier('defer') ? '.defer' : ''); ?><?php else : ?>window.Livewire.find('<?php echo e($_instance->id); ?>').entangle('<?php echo e('order_type'); ?>')<?php endif; ?> }">
            <?php if($workflowMode === 'replacement'): ?>
                <div class="order-type-card" style="grid-column:1 / -1;border-color:#2563EB;background:#EFF6FF;cursor:default;">
                    <div style="display:grid;width:30px;height:30px;place-items:center;border-radius:8px;background:#1E3A8A;color:#fff;font-size:11px;font-weight:800;">R</div>
                    <div>
                        <div style="font-size:13px;font-weight:800;color:#1E3A8A;">ZSER · Customer Replacement</div>
                        <div style="font-size:11px;color:var(--gray-500);">Create a replacement SO/DO and POA from the original transaction.</div>
                    </div>
                </div>
            <?php else: ?>
            <?php $__currentLoopData = [
                'XFRO' => 'Full Rebate Orders',
                'XFRR' => 'Full Rebate Returns',
                'XFRW' => 'Web Star Order',
                'ZCRE' => 'CBK RE Outright',
            ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <label class="order-type-card">
                    <input x-model="selectedOrderType" type="radio" value="<?php echo e($code); ?>" style="accent-color:var(--primary);" <?php if($order_type === $code): echo 'checked'; endif; ?>>
                    <div>
                        <div style="font-size:13px;font-weight:700;color:var(--primary);"><?php echo e($code); ?></div>
                        <div style="font-size:11px;color:var(--gray-500);"><?php echo e($label); ?></div>
                    </div>
                </label>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php endif; ?>

            <?php if($order_type === 'ZSER'): ?>
            <div style="grid-column:1 / -1;width:100%;background:var(--gray-50);border:1px solid var(--gray-200);border-radius:8px;padding:14px;margin:8px 0 8px 0;">                <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--gray-500);margin-bottom:10px;">
                    Enter Original Document Number
                </div>

                <div style="display:flex;gap:8px;align-items:flex-start;">
                    <div style="flex:1;position:relative;">
                        <input
                            wire:model.debounce.300ms="originalDocumentNo"
                            type="text"
                            class="form-control"
                            placeholder="Enter original SO or DO number"
                            style="padding-right:38px;"
                        >

                        
                        <span
                            wire:loading
                            wire:target="loadOriginalOrderForReplacement"
                            style="display:none;position:absolute;right:12px;top:50%;transform:translateY(-50%);color:var(--primary);"
                        >
                            <svg class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10" opacity=".25"/>
                                <path d="M12 2a10 10 0 0 1 10 10"/>
                            </svg>
                        </span>

                        
                        <?php if($originalLookupLoaded): ?>
                            <span
                                wire:loading.remove
                                wire:target="loadOriginalOrderForReplacement"
                                style="position:absolute;right:12px;top:50%;transform:translateY(-50%);display:inline-flex;color:#16A34A;"
                            >
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                            </span>
                        <?php endif; ?>

                        <?php $__errorArgs = ['originalDocumentNo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                            <div class="form-error"><?php echo e($message); ?></div>
                        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>

                    <button type="button" wire:click="loadOriginalOrderForReplacement" class="btn btn-primary">
                        <span wire:loading.remove wire:target="loadOriginalOrderForReplacement">
                            <?php echo e($originalBookingSummary ? 'Reload Order' : 'Find Order'); ?>

                        </span>
                        <span wire:loading wire:target="loadOriginalOrderForReplacement">
                            Loading...
                        </span>
                    </button>
                </div>
                <div class="rx-field-help">Use the exact SO or DO number from the original customer transaction.</div>
            </div>
            <?php endif; ?>
        </div>

        <?php if($order_type !== 'ZSER'): ?>
            <div style="background:var(--gray-50);border:1px solid var(--gray-200);border-radius:8px;padding:14px;">
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--gray-400);margin-bottom:10px;">Organizational Data</div>
            <div class="grid-2" style="gap:10px;">
                <div>
                    <label class="form-label" style="font-size:11px;">Sales Organization <span class="required-mark">*</span></label>
                    <input wire:model.defer="sales_organization" type="text" class="form-control" placeholder="e.g. 1XXX" <?php if($this->replacementLocked): echo 'disabled'; endif; ?>>
                    <?php $__errorArgs = ['sales_organization'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div>
                    <label class="form-label" style="font-size:11px;">Pillar <span class="required-mark">*</span></label>
                    <select wire:model.defer="pillar" class="form-control" <?php if($this->replacementLocked): echo 'disabled'; endif; ?>>
                        <?php $__currentLoopData = $availablePillars; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($p['number']); ?>"><?php echo e($p['name']); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <div style="font-size:10px;color:var(--gray-400);margin-top:3px;">Drives which Product Price / Discount maintenance record is used for pricing — including SAP Scrap uploads.</div>
                </div>
                <div>
                    <label class="form-label" style="font-size:11px;">Division</label>
                    <input wire:model.defer="division" type="text" class="form-control" placeholder="00" <?php if($this->replacementLocked): echo 'disabled'; endif; ?>>
                </div>
                <div>
                    <label class="form-label" style="font-size:11px;">Sales Office</label>
                    <input wire:model.defer="sales_office" type="text" class="form-control" placeholder="Optional" <?php if($this->replacementLocked): echo 'disabled'; endif; ?>>
                </div>
            </div>
        </div>
        <?php elseif($originalLookupLoaded): ?>
        <div class="rx-readonly-summary">
            <div><span>Sales organization</span><strong><?php echo e($sales_organization); ?></strong></div>
            <div><span>Pillar</span><strong><?php echo e($originalBookingSummary['pillar'] ?? $pillar); ?></strong></div>
            <div><span>Division</span><strong><?php echo e($division ?: '—'); ?></strong></div>
            <div><span>Storage location</span><strong><?php echo e($storage_location); ?></strong></div>
        </div>
        <?php endif; ?>
    </div>

    
    <div class="card">
        <div class="card-header">
            <div class="card-title"><?php echo e($order_type === 'ZSER' ? 'Original Order Summary' : 'Customer Data'); ?></div>
            <span class="badge badge-primary"><?php echo e($order_type === 'ZSER' ? 'Read only' : 'Sold-to / Ship-to'); ?></span>
        </div>

        <?php if($order_type === 'ZSER'): ?>
            <?php if($originalLookupLoaded): ?>
            <div class="rx-order-summary">
                <div class="rx-order-summary-main">
                    <span>Original transaction</span>
                    <strong><?php echo e($originalBookingSummary['so_number'] ?? '—'); ?> / <?php echo e($originalBookingSummary['do_number'] ?? '—'); ?></strong>
                    <small><?php echo e($originalBookingSummary['item_count'] ?? 0); ?> original item(s)</small>
                </div>
                <div><span>Sold-to</span><strong><?php echo e($sold_to_name ?: '—'); ?></strong><small>BP <?php echo e($sold_to ?: '—'); ?></small></div>
                <div><span>Ship-to</span><strong><?php echo e($ship_to_name ?: $sold_to_name ?: '—'); ?></strong><small><?php echo e($ship_to_address ?: 'No address available'); ?></small></div>
            </div>
            <div class="rx-ready-note"><span>✓</span><div><strong>Original order loaded</strong><small>Customer and organizational data will be copied automatically. Next, select only the items that need replacement.</small></div></div>
            <?php else: ?>
            <div class="rx-empty-state">
                <span>1</span>
                <strong>Start with the original SO or DO</strong>
                <p>Enter its document number in the lookup panel. Customer, organization, and available items will be loaded automatically.</p>
            </div>
            <?php endif; ?>

            <button wire:click="proceedToItems" wire:loading.attr="disabled" wire:target="proceedToItems" class="btn btn-primary" style="width:100%;margin-top:16px;" <?php if(!$originalLookupLoaded): echo 'disabled'; endif; ?>>
                <span wire:loading.remove wire:target="proceedToItems">Continue to Item Selection →</span>
                <span wire:loading wire:target="proceedToItems">Loading items...</span>
            </button>
        <?php else: ?>
        <div class="form-group">
            <label class="form-label">Sold-To Party <span class="required-mark">*</span></label>
            <div style="position:relative;" x-data="{ active: -1, choosing: false }"
                @keydown.arrow-down.prevent="const options = Array.from($refs.options?.querySelectorAll('[role=option]') || []); if (options.length) { active = (active + 1) % options.length; options[active].scrollIntoView({ block: 'nearest' }); }"
                @keydown.arrow-up.prevent="const options = Array.from($refs.options?.querySelectorAll('[role=option]') || []); if (options.length) { active = active <= 0 ? options.length - 1 : active - 1; options[active].scrollIntoView({ block: 'nearest' }); }"
                @keydown.enter.prevent="if (active >= 0) $refs.options?.querySelectorAll('[role=option]')[active]?.click()"
                @keydown.escape="active = -1; $wire.set('showCustSuggest', false)">
                <svg style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--gray-400);pointer-events:none;" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/></svg>
                <input x-ref="search" wire:model.debounce.300ms="sold_to_search" @input="active = -1; choosing = false" type="text" class="form-control" placeholder="Search Sold-To name or BP code…" autocomplete="off" role="combobox" aria-autocomplete="list" aria-controls="sold-to-options" :aria-activedescendant="active >= 0 ? 'sold-to-option-' + active : null" style="padding-left:32px;" <?php if($this->replacementLocked): echo 'disabled'; endif; ?>>

                <?php if($showCustSuggest && count($customerSuggestions) > 0): ?>
                <div x-ref="options" x-show="!choosing" id="sold-to-options" role="listbox" style="position:absolute;top:calc(100% + 4px);left:0;right:0;background:#fff;border:1.5px solid var(--gray-200);border-radius:10px;box-shadow:0 8px 30px rgba(0,0,0,.1);z-index:200;overflow:hidden;max-height:260px;overflow-y:auto;">
                    <?php $__currentLoopData = $customerSuggestions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cs): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div id="sold-to-option-<?php echo e($loop->index); ?>" role="option" :aria-selected="active === <?php echo e($loop->index); ?>" :class="{ 'ux-keyboard-active': active === <?php echo e($loop->index); ?> }" @mouseenter="active = <?php echo e($loop->index); ?>" @click="choosing = true; $refs.search.value = <?php echo \Illuminate\Support\Js::from($cs['name'])->toHtml() ?>" wire:click="selectCustomer(<?php echo e($cs['id']); ?>)" style="padding:10px 14px;cursor:pointer;border-bottom:1px solid var(--gray-100);">
                        <div style="font-weight:700;font-size:13px;color:var(--primary);"><?php echo e($cs['name']); ?></div>
                        <div style="font-size:11px;color:var(--gray-400);">BP: <?php echo e($cs['bp_code']); ?> · <?php echo e($cs['city']); ?> · Pillar <?php echo e($cs['pillar']); ?></div>
                    </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <?php endif; ?>
            </div>

            <?php if($sold_to_name && !$this->replacementLocked): ?>
            <div style="margin-top:8px;padding:10px 12px;background:#EFF6FF;border:1px solid #BFDBFE;border-radius:8px;">
                <div style="font-weight:700;font-size:13px;color:var(--gray-800);"><?php echo e($sold_to_region); ?></div>
                <div style="font-size:11px;color:var(--gray-500);">BP Code: <?php echo e($sold_to); ?></div>
            </div>
            <?php endif; ?>
            <?php $__errorArgs = ['sold_to'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        <div class="form-group">
            <label class="form-label" style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                <span>Ship-To Party</span>
                <?php if($shipToRelation): ?>
                    <span style="font-size:10px;font-weight:700;padding:3px 8px;border-radius:999px;background:<?php echo e($shipToRelation === 'linked' ? '#DCFCE7' : ($shipToRelation === 'same' ? '#DBEAFE' : '#FEF3C7')); ?>;color:<?php echo e($shipToRelation === 'linked' ? '#166534' : ($shipToRelation === 'same' ? '#1E40AF' : '#92400E')); ?>;">
                        <?php echo e($shipToRelation === 'linked' ? 'Linked Ship-To' : ($shipToRelation === 'same' ? 'Same as Sold-To' : 'Manual Ship-To')); ?>

                    </span>
                <?php endif; ?>
            </label>

            <div style="position:relative;" x-data="{ active: -1, choosing: false }"
                @keydown.arrow-down.prevent="const options = Array.from($refs.options?.querySelectorAll('[role=option]') || []); if (options.length) { active = (active + 1) % options.length; options[active].scrollIntoView({ block: 'nearest' }); }"
                @keydown.arrow-up.prevent="const options = Array.from($refs.options?.querySelectorAll('[role=option]') || []); if (options.length) { active = active <= 0 ? options.length - 1 : active - 1; options[active].scrollIntoView({ block: 'nearest' }); }"
                @keydown.enter.prevent="if (active >= 0) $refs.options?.querySelectorAll('[role=option]')[active]?.click()"
                @keydown.escape="active = -1; $wire.set('showShipToSuggest', false)">
                <svg style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--gray-400);pointer-events:none;" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/></svg>
                <input x-ref="search" wire:model.debounce.300ms="ship_to_search"
                    @input="active = -1; choosing = false"
                    type="text"
                    class="form-control"
                    placeholder="Auto-filled from Sold-To, or search another Ship-To…"
                    autocomplete="off"
                    role="combobox"
                    aria-autocomplete="list"
                    aria-controls="ship-to-options"
                    :aria-activedescendant="active >= 0 ? 'ship-to-option-' + active : null"
                    style="padding-left:32px;"
                    <?php if($this->replacementLocked): echo 'disabled'; endif; ?>>

                <?php if($showShipToSuggest && count($shipToSuggestions) > 0): ?>
                <div x-ref="options" x-show="!choosing" id="ship-to-options" role="listbox" class="ux-suggest-menu">
                    <?php $__currentLoopData = $shipToSuggestions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ship): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div id="ship-to-option-<?php echo e($loop->index); ?>" role="option" :aria-selected="active === <?php echo e($loop->index); ?>" :class="{ 'ux-keyboard-active': active === <?php echo e($loop->index); ?> }" @mouseenter="active = <?php echo e($loop->index); ?>" @click="choosing = true; $refs.search.value = <?php echo \Illuminate\Support\Js::from($ship['name'])->toHtml() ?>" wire:click="selectShipTo(<?php echo e($ship['id']); ?>)" class="ux-suggest-item">
                        <div class="ux-suggest-title"><?php echo e($ship['name']); ?></div>
                        <div class="ux-suggest-meta">BP: <?php echo e($ship['bp_code']); ?> • <?php echo e($ship['address'] ?? 'No address'); ?></div>
                    </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <?php endif; ?>
            </div>

            <?php if($ship_to_name && !$this->replacementLocked): ?>
            <div style="margin-top:8px;padding:10px 12px;background:#F8FAFC;border:1px solid var(--gray-200);border-radius:8px;">
                <div style="font-weight:700;font-size:13px;color:var(--gray-800);"><?php echo e($ship_to_region); ?></div>
                <div style="font-size:11px;color:var(--gray-500);">BP Code: <?php echo e($ship_to); ?></div>
            </div>
            <?php endif; ?>
        </div>

        <?php if(($sold_to_name || $ship_to_name) && !$this->replacementLocked): ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin:12px 0 16px;">
            <div style="background:#F8FAFC;border:1px solid var(--gray-200);border-radius:10px;padding:12px;">
                <div style="font-size:10px;font-weight:800;color:var(--gray-500);text-transform:uppercase;letter-spacing:.6px;margin-bottom:6px;">Sold-To Address</div>
                <div style="color:var(--gray-700);line-height:1.5;font-size:12px;min-height:36px;"><?php echo e($sold_to_address ?: 'No address available.'); ?></div>
            </div>
            <div style="background:#F8FAFC;border:1px solid var(--gray-200);border-radius:10px;padding:12px;">
                <div style="font-size:10px;font-weight:800;color:var(--gray-500);text-transform:uppercase;letter-spacing:.6px;margin-bottom:6px;">Ship-To Address</div>
                <div style="color:var(--gray-700);line-height:1.5;font-size:12px;min-height:36px;"><?php echo e($ship_to_address ?: 'No address available.'); ?></div>
            </div>
        </div>
        <?php endif; ?>

        <div class="grid-2" style="gap:10px;">
            <div class="form-group" style="margin:0;">
                <label class="form-label">Customer Reference</label>
                <input wire:model.defer="customer_reference" type="text" class="form-control" placeholder="PO number" <?php if($this->replacementLocked): echo 'disabled'; endif; ?>>
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">Reference Date</label>
                <input wire:model.defer="customer_reference_date" type="date" class="form-control" <?php if($this->replacementLocked): echo 'disabled'; endif; ?>>
            </div>
        </div>

        <div class="form-group" style="margin-top:10px;">
            <label class="form-label">Storage Location <span class="required-mark">*</span></label>
            <input wire:model.defer="storage_location" type="text" class="form-control" placeholder="e.g. 1001" <?php if($this->replacementLocked): echo 'disabled'; endif; ?>>
            <?php $__errorArgs = ['storage_location'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        <div class="form-group" style="margin-bottom:6px;">
            <label class="form-label">Notes</label>
            <textarea wire:model.defer="notes" class="form-control" rows="2" placeholder="Special instructions…" style="resize:vertical;" <?php if($this->replacementLocked): echo 'disabled'; endif; ?>></textarea>
        </div>

        <button
            wire:click="proceedToItems"
            wire:loading.attr="disabled"
            wire:target="proceedToItems"
            class="btn btn-primary"
            style="width:100%;margin-top:4px;<?php echo e($order_type === 'ZSER' && !$originalLookupLoaded ? 'opacity:.55;cursor:not-allowed;' : ''); ?>"
            <?php if($order_type === 'ZSER' && !$originalLookupLoaded): echo 'disabled'; endif; ?>
        >
            <span wire:loading.remove wire:target="proceedToItems" class="sales-document-button-label">
                <?php echo e($order_type === 'ZSER' ? 'Continue to Replacement Items' : 'Continue to Item Data'); ?>

                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </span>
            <span wire:loading wire:target="proceedToItems">
                <svg class="animate-spin" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block; vertical-align:middle;">
                    <circle cx="12" cy="12" r="10"/>
                    <path d="M12 2a10 10 0 0 1 10 10"/>
                </svg>
                Loading...
            </span>
        </button>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>


<?php if($step === 2): ?>
<?php if($order_type === 'ZSER'): ?>
<?php
    $replacementPagination = $this->replacementPagination;
    $replacementPagedItems = $this->replacementPagedItems;
    $scrapProcessed = !empty($scrapUploadSummary);
    $selectedReplacementItems = collect($items)->filter(fn ($item) => (bool) ($item['selected'] ?? false) && (float) ($item['quantity'] ?? 0) > 0);
    $selectedReplacementCount = $selectedReplacementItems->count();
    $hasQuantityIssue = $selectedReplacementItems->contains(fn ($item) => (float) ($item['quantity'] ?? 0) > (float) ($item['scrap_available_quantity'] ?? 0));
?>

<div class="rx-step">
    <div class="rx-top-grid">
    <div class="rx-context">
        <span class="rx-badge">ZSER Service Customer Order</span>
        <div>
            <div class="rx-label">New Replacement Document</div>
            <div class="rx-value"><?php echo e($preview_so_number ?: 'Will be generated'); ?> / <?php echo e($preview_do_number ?: 'Will be generated'); ?></div>
        </div>
        <div>
            <div class="rx-label">Original Reference</div>
            <div class="rx-value"><?php echo e($originalBookingSummary['so_number'] ?? '-'); ?> / <?php echo e($originalBookingSummary['do_number'] ?? '-'); ?></div>
        </div>
        <div>
            <div class="rx-label">Customer</div>
            <div class="rx-value"><?php echo e($sold_to_name ?: $sold_to); ?></div>
        </div>
    </div>

    <div class="card rx-card">
        <div class="rx-section-head">
            <div>
                <div class="rx-title">SAP Scrap Upload</div>
                <div class="rx-hint">Upload the MB51 scrap export to verify how many units are available for replacement.</div>
            </div>
            <span class="rx-badge <?php echo e($scrapProcessed ? 'rx-ok' : ''); ?>"><?php echo e($scrapProcessed ? 'Processed' : 'Required'); ?></span>
        </div>

        <div class="rx-upload">
            <div class="rx-upload-row">
                <label for="replacement_scrap_file" class="rx-file">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    <span>
                        <?php if($scrapFile): ?>
                            <?php echo e($scrapFile->getClientOriginalName()); ?>

                        <?php else: ?>
                            Choose CSV / XLSX file...
                        <?php endif; ?>
                    </span>
                    <input wire:model="scrapFile" type="file" id="replacement_scrap_file" accept=".csv,.xlsx,.xls" style="display:none;">
                </label>

                <button
                    wire:click="processScrapFile"
                    wire:loading.attr="disabled"
                    wire:target="processScrapFile,scrapFile"
                    class="btn btn-primary"
                    style="white-space:nowrap;"
                    <?php if(!$scrapFile): echo 'disabled'; endif; ?>>
                    <span wire:loading.remove wire:target="processScrapFile"><?php echo e($scrapProcessed ? 'Process Again' : 'Process File'); ?></span>
                    <span wire:loading wire:target="processScrapFile">Processing...</span>
                </button>
            </div>

            <div class="rx-upload-note <?php echo e($scrapProcessed ? 'is-done' : ''); ?>">
                <?php if($scrapProcessed): ?>
                    Processed <?php echo e($scrapUploadSummary['total_rows'] ?? 0); ?> row(s). <?php echo e($scrapUploadSummary['matched'] ?? 0); ?> matched the original SO/DO item list.
                    <?php if(!empty($scrapUploadSummary['unmatched'])): ?>
                        <div style="margin-top:4px;"><strong>Not on the original order:</strong> <?php echo e(implode(', ', array_slice($scrapUploadSummary['unmatched'], 0, 10))); ?><?php echo e(count($scrapUploadSummary['unmatched']) > 10 ? '...' : ''); ?>. These rows were not added.</div>
                    <?php endif; ?>
                <?php else: ?>
                    Required columns: Material and Quantity. CSV, XLS, and XLSX files up to 10 MB are accepted.
                    <a class="rx-template-link" href="<?php echo e(asset('templates/replacement-scrap-template.csv')); ?>" download>Download sample CSV</a>
                <?php endif; ?>
            </div>

            <?php $__errorArgs = ['scrapFile'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error" style="margin-top:8px;"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
    </div>

    </div>

    <div class="card rx-card">
        <div class="rx-toolbar">
            <div>
                <div class="rx-title">Replacement Items</div>
                <div class="rx-hint">Select only the original-order items that the customer needs replaced.</div>
            </div>
            <span class="rx-count"><?php echo e($selectedReplacementCount); ?> of <?php echo e(count($items)); ?> selected</span>
        </div>

        <?php if(count($items) > 0): ?>
        <div class="rx-table-wrap">
            <table class="rx-table">
                <thead>
                    <tr>
                        <th style="width:56px;">Select</th>
                        <th style="width:80px;">Item No.</th>
                        <th>Material</th>
                        <th style="width:120px;">Original Qty</th>
                        <th style="width:130px;">Scrap Available</th>
                        <th style="width:150px;">Replacement Qty</th>
                        <th style="width:260px;">Remarks <em style="font-weight:400;color:var(--gray-400);text-transform:none;">optional</em></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__currentLoopData = $replacementPagedItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $isSelected = (bool) ($item['selected'] ?? false);
                        $requestedQty = (float) ($item['quantity'] ?? 0);
                        $scrapQty = (float) ($item['scrap_available_quantity'] ?? 0);
                        $quantityStatus = !$scrapProcessed ? 'pending' : ($requestedQty > $scrapQty ? 'error' : ($isSelected ? 'ok' : 'idle'));
                    ?>
                    <tr class="rx-item-row <?php echo e($isSelected ? 'is-selected' : ''); ?>">
                        <td><input type="checkbox" wire:click="toggleReplacementItem(<?php echo e($i); ?>)" <?php if($isSelected): echo 'checked'; endif; ?> aria-label="Select <?php echo e($item['material_code']); ?>"></td>
                        <td><?php echo e($item['item_number']); ?></td>
                        <td>
                            <strong class="rx-material-code"><?php echo e($item['material_code']); ?></strong>
                            <small class="rx-material-name"><?php echo e($item['material_description']); ?></small>
                        </td>
                        <td><?php echo e(number_format((float) ($item['original_quantity'] ?? 0), 3)); ?> <?php echo e($item['unit_of_measure']); ?></td>
                        <td><span class="rx-qty-status is-<?php echo e($quantityStatus); ?>"><?php echo e($scrapProcessed ? number_format($scrapQty, 3).' '.$item['unit_of_measure'] : 'Upload required'); ?></span></td>
                        <td>
                            <input
                                wire:model.live.debounce.300ms="items.<?php echo e($i); ?>.quantity"
                                type="number"
                                min="0"
                                max="<?php echo e($scrapProcessed ? min((float) ($item['original_quantity'] ?? 0), $scrapQty) : (float) ($item['original_quantity'] ?? 0)); ?>"
                                step="0.001"
                                class="form-control"
                                style="text-align:right;"
                                <?php if(!$isSelected): echo 'disabled'; endif; ?>>
                        </td>
                        <td>
                            <input
                                wire:model.defer="items.<?php echo e($i); ?>.remarks"
                                type="text"
                                class="form-control"
                                placeholder="Reason or item note"
                                <?php if(!$isSelected): echo 'disabled'; endif; ?>>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        </div>

        <?php if($replacementPagination['total'] > $replacementPagination['per_page']): ?>
        <div class="bk-pagination">
            <span class="bk-page-info"><?php echo e($replacementPagination['first_item']); ?>-<?php echo e($replacementPagination['last_item']); ?> of <?php echo e($replacementPagination['total']); ?></span>
            <div class="bk-page-btns">
                <?php if($replacementPagination['current'] <= 1): ?>
                    <span class="pg-btn pg-disabled">‹</span>
                <?php else: ?>
                    <button type="button" wire:click="previousReplacementItemsPage" class="pg-btn">‹</button>
                <?php endif; ?>

                <?php if($replacementPagination['start'] > 1): ?>
                    <button type="button" wire:click="gotoReplacementItemsPage(1)" class="pg-btn">1</button>
                    <?php if($replacementPagination['start'] > 2): ?><span class="pg-ellipsis">...</span><?php endif; ?>
                <?php endif; ?>

                <?php for($p = $replacementPagination['start']; $p <= $replacementPagination['end']; $p++): ?>
                    <?php if($p === $replacementPagination['current']): ?>
                        <span class="pg-btn pg-active"><?php echo e($p); ?></span>
                    <?php else: ?>
                        <button type="button" wire:click="gotoReplacementItemsPage(<?php echo e($p); ?>)" class="pg-btn"><?php echo e($p); ?></button>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if($replacementPagination['end'] < $replacementPagination['last']): ?>
                    <?php if($replacementPagination['end'] < $replacementPagination['last'] - 1): ?><span class="pg-ellipsis">...</span><?php endif; ?>
                    <button type="button" wire:click="gotoReplacementItemsPage(<?php echo e($replacementPagination['last']); ?>)" class="pg-btn"><?php echo e($replacementPagination['last']); ?></button>
                <?php endif; ?>

                <?php if($replacementPagination['current'] >= $replacementPagination['last']): ?>
                    <span class="pg-btn pg-disabled">›</span>
                <?php else: ?>
                    <button type="button" wire:click="nextReplacementItemsPage" class="pg-btn">›</button>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
        <?php else: ?>
            <div class="rx-empty">The original order has no items available for replacement.</div>
        <?php endif; ?>

        <?php $__errorArgs = ['items'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error" style="margin-top:10px;"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>

    <div class="rx-requirements">
        <span class="<?php echo e($originalLookupLoaded ? 'is-done' : ''); ?>"><?php echo e($originalLookupLoaded ? '✓' : '○'); ?> Original order loaded</span>
        <span class="<?php echo e($selectedReplacementCount > 0 ? 'is-done' : ''); ?>"><?php echo e($selectedReplacementCount > 0 ? '✓' : '○'); ?> Replacement items selected</span>
        <span class="<?php echo e($scrapProcessed ? 'is-done' : ''); ?>"><?php echo e($scrapProcessed ? '✓' : '○'); ?> SAP scrap verified</span>
        <?php if($hasQuantityIssue): ?><span class="is-error">! Fix quantities exceeding scrap availability</span><?php endif; ?>
    </div>

    <div class="rx-actions">
        <button wire:click="backToHeader" wire:loading.attr="disabled" class="btn btn-outline">Back to Header</button>
        <button
            wire:click="proceedToReplacementReview"
            wire:loading.attr="disabled"
            class="btn btn-primary"
            style="min-width:240px;"
            <?php if($selectedReplacementCount === 0 || !$scrapProcessed || $hasQuantityIssue): echo 'disabled'; endif; ?>>
            Review Replacement →
        </button>
    </div>
</div>
<?php else: ?>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:20px;align-items:start;">

    
    <div class="card" style="position:sticky;top:16px;max-height:calc(100vh - 32px);overflow-y:auto;<?php echo e(!is_null($editingItemIndex) ? 'border:2px solid var(--primary);' : ''); ?>">
        <div class="card-header">
            <div class="card-title">
                <?php if(!is_null($editingItemIndex)): ?>
                    Editing Item #<?php echo e($items[$editingItemIndex]['item_number'] ?? ''); ?>

                <?php else: ?>
                    Item Data
                <?php endif; ?>
            </div>
            <span class="badge badge-gray" style="font-size:10px;">Item Category ZNLO</span>
        </div>

        <?php if(!is_null($editingItemIndex)): ?>
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;background:#EFF6FF;border:1px solid #BFDBFE;border-radius:8px;padding:10px 12px;margin-bottom:16px;">
            <div style="font-size:12px;color:#1E40AF;">
                ✏️ Editing <strong><?php echo e($items[$editingItemIndex]['material_code'] ?? ''); ?></strong> from the list on the right. Adjust quantity / conditions below, then Apply.
            </div>
            <button wire:click="cancelItemEdit" type="button" style="background:none;border:none;color:#1E40AF;font-size:11px;font-weight:700;cursor:pointer;white-space:nowrap;">✕ Cancel</button>
        </div>
        <?php endif; ?>

        
        <?php if(is_null($editingItemIndex)): ?>
        <details class="inline-scrap-panel" <?php if(empty($scrapUploadSummary)): ?> open <?php endif; ?>>
            <summary>
                <span class="inline-scrap-title">📂 Upload SAP Scrap <small>Optional · MB51 export</small></span>
                <span class="inline-scrap-status" wire:loading.remove wire:target="scrapFile">
                    <?php if(!empty($scrapUploadSummary)): ?>
                        <?php echo e($scrapUploadSummary['matched'] ?? 0); ?> item(s) imported
                    <?php else: ?>
                        Open uploader
                    <?php endif; ?>
                </span>
                <span class="inline-scrap-status is-loading" wire:loading.flex wire:target="scrapFile">
                    <svg class="animate-spin" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 2a10 10 0 0 1 10 10"/></svg>
                    Uploading…
                </span>
                <svg class="inline-scrap-chevron" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </summary>

            <div class="inline-scrap-body">
            <div class="inline-scrap-upload-feedback" wire:loading.flex wire:target="scrapFile">
                <span><svg class="animate-spin" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 2a10 10 0 0 1 10 10"/></svg></span>
                <div><strong>Uploading SAP scrap file…</strong><small>Please wait while the file is attached.</small></div>
            </div>

            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <label for="inline_scrap_file" style="flex:1;min-width:180px;display:flex;align-items:center;gap:8px;padding:9px 12px;border:1.5px dashed var(--gray-300);border-radius:8px;cursor:pointer;background:#fff;font-size:12px;color:var(--gray-500);">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    <span id="inline_scrap_label">
                        <?php if($scrapFile): ?>
                            <?php echo e($scrapFile->getClientOriginalName()); ?>

                        <?php else: ?>
                            Choose CSV / XLSX file…
                        <?php endif; ?>
                    </span>
                    <input wire:model="scrapFile" type="file" id="inline_scrap_file" accept=".csv,.xlsx,.xls" style="display:none;">
                </label>

                <button
                    wire:click="processScrapFile"
                    wire:loading.attr="disabled"
                    wire:target="processScrapFile,scrapFile"
                    class="btn btn-primary"
                    style="white-space:nowrap;"
                    <?php if(!$scrapFile): ?> disabled <?php endif; ?>>
                    <span wire:loading.remove wire:target="processScrapFile">⇪ Process File</span>
                    <span wire:loading wire:target="processScrapFile">Processing…</span>
                </button>

                <a href="<?php echo e(route('bookings.upload')); ?>" target="_blank" style="font-size:11px;color:var(--primary);text-decoration:none;white-space:nowrap;">
                    Open full upload bookings →
                </a>
            </div>

            <div style="font-size:10px;color:var(--gray-400);margin-top:8px;">
                Matches each row's <strong>Material</strong> code against the product master. Quantity and Amt.in Loc.Cur. are read as absolute values. When a Product Price / Discount maintenance record exists for the current Pillar, it drives the unit price and ZDS1-3 defaults; otherwise the price is derived from the file's amount ÷ quantity. Click any row on the right afterwards to fine-tune its conditions here.
            </div>

            <?php $__errorArgs = ['scrapFile'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error" style="margin-top:8px;"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

            <?php if(!empty($scrapUploadSummary)): ?>
            <div style="margin-top:10px;padding:10px 12px;border-radius:8px;background:<?php echo e(!empty($scrapUploadSummary['unmatched']) ? '#FFFBEB' : '#ECFDF5'); ?>;font-size:11px;">
                <div style="font-weight:700;margin-bottom:4px;color:<?php echo e(!empty($scrapUploadSummary['unmatched']) ? '#92400E' : '#065F46'); ?>;">
                    Processed <?php echo e($scrapUploadSummary['total_rows']); ?> row(s) · <?php echo e($scrapUploadSummary['matched']); ?> added as line item(s)
                    <?php if(($scrapUploadSummary['skipped'] ?? 0) > 0): ?>
                        · <?php echo e($scrapUploadSummary['skipped']); ?> skipped (blank/zero qty)
                    <?php endif; ?>
                </div>
                <?php if(!empty($scrapUploadSummary['unmatched'])): ?>
                <div style="color:#92400E;">
                    ⚠ <?php echo e(count($scrapUploadSummary['unmatched'])); ?> material code(s) not found in the product master:
                    <?php echo e(implode(', ', array_slice($scrapUploadSummary['unmatched'], 0, 12))); ?><?php echo e(count($scrapUploadSummary['unmatched']) > 12 ? '…' : ''); ?>

                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            </div>
        </details>
        <?php endif; ?>

        
        <div class="form-group">
            <label class="form-label">MATERIAL <span class="required-mark">*</span></label>
            <div style="position:relative;">
                <svg style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--gray-400);pointer-events:none;" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/></svg>
                <input wire:model.debounce.300ms="item_material_search" type="text" class="form-control" placeholder="Search material code or description…" autocomplete="off" style="padding-left:32px;" disabled>
                <?php if($showMatSuggest && count($materialSuggestions) > 0): ?>
                <div style="position:absolute;top:calc(100% + 4px);left:0;right:0;background:#fff;border:1.5px solid var(--gray-200);border-radius:10px;box-shadow:0 8px 30px rgba(0,0,0,.1);z-index:200;overflow:hidden;max-height:260px;overflow-y:auto;">
                    <?php $__currentLoopData = $materialSuggestions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ms): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div wire:click="selectMaterial('<?php echo e($ms['material_code']); ?>')" style="padding:10px 14px;cursor:pointer;border-bottom:1px solid var(--gray-100);" onmouseover="this.style.background='#F8FAFC'" onmouseout="this.style.background=''">
                        <div style="font-weight:700;font-size:13px;color:var(--primary);"><?php echo e($ms['material_code']); ?></div>
                        <div style="font-size:11px;color:var(--gray-400);"><?php echo e($ms['description'] ?? ''); ?><?php if(!empty($ms['brand'])): ?> · <?php echo e($ms['brand']); ?><?php endif; ?></div>
                    </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <?php endif; ?>
            </div>
            <?php if($item_material_code): ?>
            <div style="margin-top:6px;font-size:12px;color:var(--gray-500);font-style:italic;"><?php echo e($item_description); ?></div>
            <?php endif; ?>
            <?php $__errorArgs = ['item_material_code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(90px,1fr));gap:10px;margin-bottom:14px;">
            <div>
                <label class="form-label" style="font-size:11px;">QUANTITY <span class="required-mark">*</span></label>
                <input wire:model.debounce.400ms="item_qty" type="number" step="0.001" min="0.001" class="form-control">
                <?php $__errorArgs = ['item_qty'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div>
                <label class="form-label" style="font-size:11px;">UOM</label>
                <input type="text" value="<?php echo e($item_uom); ?>" class="form-control" readonly style="background:var(--gray-50);color:var(--gray-500);cursor:not-allowed;">
            </div>
            <div>
                <label class="form-label" style="font-size:11px;">STORAGE LOC.</label>
                <input wire:model.defer="item_storage_loc" type="text" class="form-control" placeholder="<?php echo e($storage_location ?: 'Default'); ?>">
            </div>
        </div>

        
        <?php
            $qty          = (float)($item_qty ?: 0);
            $unitPrice    = (float)($item_unit_price ?: 0);
            $zds1         = (float)($item_zds1 ?: 0);
            $zds2         = (float)($item_zds2 ?: 0);
            $zds3         = (float)($item_zds3 ?: 0);
            $zlpmPerUnit  = (float)($item_zlpm ?: 0);
            $fmtPercent = fn($value) => fmod((float)$value, 1.0) == 0.0
                ? number_format((float)$value, 0)
                : rtrim(rtrim(number_format((float)$value, 2), '0'), '.');
            
            $subtotal     = $unitPrice * $qty;
            $discountAmount1 = $subtotal * ($zds1 / 100);
            $afterZds1       = $subtotal - $discountAmount1;
            $discountAmount2 = $afterZds1 * ($zds2 / 100);
            $afterZds2       = $afterZds1 - $discountAmount2;
            $discountAmount3 = $afterZds2 * ($zds3 / 100);
            $afterZds3       = $afterZds2 - $discountAmount3;
            $zlpmTotal       = $zlpmPerUnit * $qty;  // FIXED: multiplying by qty
            $finalTotal      = max(0, $afterZds3 - $zlpmTotal);
            $totalDiscountAmount = $discountAmount1 + $discountAmount2 + $discountAmount3 + $zlpmTotal;
            
            $maxDiscountPct = 0;
            $zslpValue = 0;
            $maxDiscountAmountPerUnit = 0;
            $floorPricePerUnit = 0;
            
            if($item_discount_record) {
                $maxDiscountPct = (float)$item_discount_record['max_value_pct'];
                $zslpValue = (float)$item_discount_record['zslp'];
                $maxDiscountAmountPerUnit = $zslpValue * $maxDiscountPct;
                $floorPricePerUnit = $zslpValue - $maxDiscountAmountPerUnit;
            }
            
            $totalMaxDiscountAmount = $maxDiscountAmountPerUnit * $qty;
            $totalFloorPrice = $floorPricePerUnit * $qty;
            $isBelowFloor = ($totalFloorPrice > 0 && $finalTotal < $totalFloorPrice);
            $totalPercentageDiscounts = $discountAmount1 + $discountAmount2 + $discountAmount3;
            $remainingDiscountCapacity = max(0, $totalMaxDiscountAmount - ($totalPercentageDiscounts + $zlpmTotal));
            $zlpmExcess = max(0, $zlpmTotal - ($totalMaxDiscountAmount - $totalPercentageDiscounts));
            $totalDiscPercent = $subtotal > 0 ? round((1 - $finalTotal / $subtotal) * 100, 1) : 0;
        ?>

        <div style="border:1px solid var(--gray-200);border-radius:10px;overflow:hidden;margin-bottom:14px;">
            <div wire:click="$toggle('showConditions')" style="background:var(--gray-50);padding:12px 14px;cursor:pointer;display:flex;justify-content:space-between;align-items:center;user-select:none;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <span style="font-size:12px;">📊</span>
                    <span style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--gray-500);">CONDITIONS</span>
                    <?php if($totalDiscPercent > 0): ?>
                    <span style="font-size:10px;color:#92400E;background:#FFFBEB;padding:2px 8px;border-radius:12px;">
                        <?php echo e($fmtPercent($totalDiscPercent)); ?>% off
                    </span>
                    <?php endif; ?>
                </div>
                <div style="display:flex;align-items:center;gap:12px;">
                    <div style="font-size:12px;color:var(--gray-600);">
                        Net: <strong style="color:#2563EB;">₱<?php echo e(number_format($finalTotal, 2)); ?></strong>
                    </div>
                    <span style="font-size:14px;"><?php echo e($showConditions ? '▼' : '▶'); ?></span>
                </div>
            </div>
            
            <?php if($showConditions): ?>
            <div style="padding:0 14px;">
                
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--gray-100);">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="background:#2563EB;color:#fff;font-size:9px;font-weight:700;padding:2px 6px;border-radius:4px;">ZSLP</span>
                        <span style="font-size:12px;color:var(--gray-600);">Original Price</span>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-weight:700;">₱<?php echo e(number_format($zslpValue ?: $unitPrice, 2)); ?></div>
                        <div style="font-size:10px;color:var(--gray-400);">Total: ₱<?php echo e(number_format($subtotal, 2)); ?></div>
                    </div>
                </div>

                <?php if($item_discount_record && $totalMaxDiscountAmount > 0): ?>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--gray-100);background:#FFFBEB;">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="background:#F59E0B;color:#fff;font-size:9px;font-weight:700;padding:2px 6px;border-radius:4px;">MAX</span>
                        <span style="font-size:12px;color:var(--gray-600);">Max Discount</span>
                    </div>
                    <div style="text-align:right;">
                        <div style="color:#DC2626;font-weight:700;">-₱<?php echo e(number_format($totalMaxDiscountAmount, 2)); ?></div>
                        <div style="font-size:10px;color:var(--gray-400);"><?php echo e(number_format($maxDiscountPct * 100, 0)); ?>% of ZSLP</div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if($item_discount_record && $totalFloorPrice > 0): ?>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--gray-100);background:#ECFDF5;">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="background:#10B981;color:#fff;font-size:9px;font-weight:700;padding:2px 6px;border-radius:4px;">FLOOR</span>
                        <span style="font-size:12px;color:var(--gray-600);">Minimum Price</span>
                    </div>
                    <div style="text-align:right;">
                        <div style="color:#059669;font-weight:700;">₱<?php echo e(number_format($totalFloorPrice, 2)); ?></div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if($item_material_code): ?>
                <div style="padding:8px 0;border-bottom:1px solid var(--gray-100);font-size:11px;color:<?php echo e($item_has_price_maintenance ? '#059669' : '#92400E'); ?>;">
                    <?php echo e($item_has_price_maintenance ? '✓ ZDS1-ZDS3 reflected from Product Price maintenance and can still be edited.' : '⚠ No Product Price maintenance found for this product/pillar. ZDS1-ZDS3 are manual input.'); ?>

                </div>
                <?php endif; ?>

                
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--gray-100);">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="background:#F59E0B;color:#fff;font-size:9px;font-weight:700;padding:2px 6px;border-radius:4px;">ZDS1</span>
                        <span style="font-size:12px;color:var(--gray-600);">Customer Discount</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <input wire:model.debounce.400ms="item_zds1" type="number" step="1" min="0" max="100" class="form-control" style="width:70px;font-size:12px;padding:4px 8px;">
                        <span style="font-size:12px;">%</span>
                        <span style="color:#059669;font-size:12px;min-width:80px;text-align:right;">-₱<?php echo e(number_format($discountAmount1, 2)); ?></span>
                    </div>
                </div>

                
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--gray-100);">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="background:#8B5CF6;color:#fff;font-size:9px;font-weight:700;padding:2px 6px;border-radius:4px;">ZDS2</span>
                        <span style="font-size:12px;color:var(--gray-600);">Extra Discount</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <input wire:model.debounce.400ms="item_zds2" type="number" step="1" min="0" max="100" class="form-control" style="width:70px;font-size:12px;padding:4px 8px;">
                        <span style="font-size:12px;">%</span>
                        <span style="color:#059669;font-size:12px;min-width:80px;text-align:right;">-₱<?php echo e(number_format($discountAmount2, 2)); ?></span>
                    </div>
                </div>

                
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--gray-100);">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="background:#10B981;color:#fff;font-size:9px;font-weight:700;padding:2px 6px;border-radius:4px;">ZDS3</span>
                        <span style="font-size:12px;color:var(--gray-600);">Promo Discount</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <input wire:model.debounce.400ms="item_zds3" type="number" step="1" min="0" max="100" class="form-control" style="width:70px;font-size:12px;padding:4px 8px;">
                        <span style="font-size:12px;">%</span>
                        <span style="color:#059669;font-size:12px;min-width:80px;text-align:right;">-₱<?php echo e(number_format($discountAmount3, 2)); ?></span>
                    </div>
                </div>

                
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--gray-100);<?php echo e($zlpmExcess > 0 ? 'background:#FEF2F2;' : ''); ?>">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="background:#EC4899;color:#fff;font-size:9px;font-weight:700;padding:2px 6px;border-radius:4px;">ZLPM</span>
                        <span style="font-size:12px;color:var(--gray-600);">Fixed Discount</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="font-size:12px;">₱</span>
                        <input wire:model.debounce.400ms="item_zlpm" type="number" step="0.01" min="0" class="form-control" style="width:90px;font-size:12px;padding:4px 8px;">
                        <span style="font-size:11px;color:var(--gray-400);">/ <?php echo e($item_uom ?: 'unit'); ?></span>
                        <span style="color:#059669;font-size:12px;min-width:80px;text-align:right;">-₱<?php echo e(number_format($zlpmTotal, 2)); ?></span>
                    </div>
                </div>

                
                <?php if($item_discount_record): ?>
                <div style="padding:12px 0;margin-top:8px;border-top:1px solid var(--gray-200);">
                    <div style="display:flex;justify-content:space-between;font-size:11px;margin-bottom:6px;">
                        <span>Total Discount:</span>
                        <span><strong style="color:#DC2626;">₱<?php echo e(number_format($totalDiscountAmount, 2)); ?></strong> / ₱<?php echo e(number_format($totalMaxDiscountAmount, 2)); ?></span>
                    </div>
                    <?php if($isBelowFloor): ?>
                    <div style="background:#FEE2E2;color:#B91C1C;padding:8px;border-radius:6px;font-size:11px;font-weight:600;text-align:center;">
                        ⚠️ Price below floor (₱<?php echo e(number_format($totalFloorPrice, 2)); ?>)
                    </div>
                    <?php elseif($zlpmExcess > 0): ?>
                    <div style="background:#FEE2E2;color:#B91C1C;padding:8px;border-radius:6px;font-size:11px;font-weight:600;text-align:center;">
                        ⚠️ ZLPM exceeds remaining capacity by ₱<?php echo e(number_format($zlpmExcess, 2)); ?>

                    </div>
                    <?php else: ?>
                    <div style="color:#059669;font-size:10px;text-align:right;">
                        ✓ Remaining: ₱<?php echo e(number_format($remainingDiscountCapacity, 2)); ?>

                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                
                <div style="background:<?php echo e($isBelowFloor ? '#FEF2F2' : '#EFF6FF'); ?>;margin:8px -14px -14px -14px;padding:14px;display:flex;justify-content:space-between;align-items:center;">
                    <div>
                        <div style="font-size:11px;font-weight:700;color:var(--gray-600);">Final Net Price</div>
                        <div style="font-size:10px;color:var(--gray-400);"><?php echo e(number_format($qty, 2)); ?> <?php echo e($item_uom); ?></div>
                    </div>
                    <div style="font-size:24px;font-weight:800;color:<?php echo e($isBelowFloor ? '#DC2626' : '#2563EB'); ?>;">₱<?php echo e(number_format($finalTotal, 2)); ?></div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <?php $__errorArgs = ['items'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error" style="margin-bottom:10px;"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

        <div style="display:flex;gap:10px;">
            <?php if(!is_null($editingItemIndex)): ?>
                <button wire:click="cancelItemEdit" type="button" class="btn btn-outline" style="flex:1;">Cancel</button>
                <button wire:click="saveItem" wire:loading.attr="disabled" wire:target="saveItem" class="btn btn-primary" style="flex:2;">
                    <span wire:loading.remove wire:target="saveItem">✓ Apply Changes</span>
                    <span wire:loading wire:target="saveItem">Saving...</span>
                </button>
            <?php else: ?>
                <button wire:click="saveItem" wire:loading.attr="disabled" wire:target="saveItem" class="btn btn-primary" style="width:100%;">
                    <span wire:loading.remove wire:target="saveItem">+ Add Item</span>
                    <span wire:loading wire:target="saveItem">Adding...</span>
                </button>
            <?php endif; ?>
        </div>
    </div>

    
    <div>
        
        <div class="card mb-4" style="padding:0;overflow:hidden;">
            <div style="padding:14px 16px;border-bottom:1px solid var(--gray-100);display:flex;justify-content:space-between;align-items:center;">
                <div style="font-weight:700;font-size:14px;">Sales Document Items</div>
                <div style="display:flex;align-items:center;gap:10px;">
                    <span style="font-size:11px;color:var(--gray-400);">Click a row to edit its conditions →</span>
                    <span style="background:var(--gray-100);color:var(--gray-500);padding:3px 10px;border-radius:999px;font-size:12px;font-weight:600;"><?php echo e(count($items)); ?> line(s)</span>
                </div>
            </div>
            <?php if(count($items) > 0): ?>
            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:12px;">
                    <thead>
                        <tr style="background:var(--gray-50);border-bottom:1px solid var(--gray-200);">
                            <th style="padding:8px 10px;text-align:left;">#</th>
                            <th style="padding:8px 10px;text-align:left;">Material</th>
                            <th style="padding:8px 10px;text-align:right;">Qty</th>
                            <th style="padding:8px 10px;text-align:right;">Unit Price</th>
                            <th style="padding:8px 10px;text-align:center;min-width:190px;">Conditions (ZDS1 / ZDS2 / ZDS3 / ZLPM)</th>
                            <th style="padding:8px 10px;text-align:right;">Net Price</th>
                            <th style="padding:8px 10px;text-align:right;">Total</th>
                            <th style="padding:8px 10px;width:70px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr wire:click="selectItemForEdit(<?php echo e($i); ?>)"
                        wire:loading.class="ux-action-pending"
                        wire:target="removeItem(<?php echo e($i); ?>)"
                        style="border-bottom:1px solid var(--gray-100);cursor:pointer;<?php echo e($editingItemIndex === $i ? 'background:#EFF6FF;box-shadow:inset 3px 0 0 var(--primary);' : ''); ?>"
                        onmouseover="if(<?php echo e($editingItemIndex === $i ? 'false' : 'true'); ?>) this.style.background='#F8FAFC'"
                        onmouseout="if(<?php echo e($editingItemIndex === $i ? 'false' : 'true'); ?>) this.style.background=''">
                        <td style="padding:8px 10px;color:var(--gray-300);vertical-align:top;"><?php echo e($item['item_number']); ?></td>
                        <td style="padding:8px 10px;vertical-align:top;">
                            <div style="font-weight:700;font-size:12px;color:var(--primary);"><?php echo e($item['material_code']); ?></div>
                            <div style="font-size:10px;color:var(--gray-400);"><?php echo e(Str::limit($item['material_description'], 30)); ?></div>
                            <?php if(($item['source'] ?? 'manual') === 'scrap_file'): ?>
                            <div style="font-size:9px;color:#92400E;background:#FFFBEB;display:inline-block;padding:1px 6px;border-radius:4px;margin-top:3px;">from scrap file · no maintenance</div>
                            <?php elseif(($item['source'] ?? 'manual') === 'maintenance'): ?>
                            <div style="font-size:9px;color:#059669;background:#ECFDF5;display:inline-block;padding:1px 6px;border-radius:4px;margin-top:3px;">maintenance-priced</div>
                            <?php endif; ?>
                        </td>
                        <td style="padding:8px 10px;text-align:right;font-weight:600;vertical-align:top;">
                            <?php echo e(number_format($item['quantity'], $item['quantity'] == floor($item['quantity']) ? 0 : 3)); ?> <?php echo e($item['unit_of_measure']); ?>

                        </td>
                        <td style="padding:8px 10px;text-align:right;vertical-align:top;">₱<?php echo e(number_format($item['unit_price'],2)); ?></td>
                        <td style="padding:8px 10px;vertical-align:top;">
                            <div style="display:flex;align-items:center;justify-content:center;gap:6px;flex-wrap:wrap;font-size:10px;">
                                <span style="background:#FFFBEB;color:#92400E;border-radius:4px;padding:2px 6px;font-weight:600;">D1 <?php echo e($fmtPercent($item['zds1'] ?? 0)); ?>%</span>
                                <span style="background:#F5F3FF;color:#6D28D9;border-radius:4px;padding:2px 6px;font-weight:600;">D2 <?php echo e($fmtPercent($item['zds2'] ?? 0)); ?>%</span>
                                <span style="background:#ECFDF5;color:#047857;border-radius:4px;padding:2px 6px;font-weight:600;">D3 <?php echo e($fmtPercent($item['zds3'] ?? 0)); ?>%</span>
                                <span style="background:#FDF2F8;color:#BE185D;border-radius:4px;padding:2px 6px;font-weight:600;">ZLPM ₱<?php echo e(number_format($item['zlpm'] ?? 0, 2)); ?></span>
                            </div>
                        </td>
                        <td style="padding:8px 10px;text-align:right;vertical-align:top;">₱<?php echo e(number_format($item['net_price'],2)); ?></td>
                        <td style="padding:8px 10px;text-align:right;font-weight:700;color:var(--primary);vertical-align:top;">₱<?php echo e(number_format($item['total_amount'],2)); ?></td>
                        <td style="padding:8px 10px;vertical-align:top;white-space:nowrap;">
                            <?php if(!empty($item['scrap_metadata'])): ?>
                            <button wire:click.stop="toggleScrapDetails(<?php echo e($i); ?>)" title="View uploaded SAP row" style="background:none;border:1px solid var(--gray-200);border-radius:6px;cursor:pointer;color:var(--gray-500);font-size:11px;padding:2px 6px;margin-right:4px;">
                                <?php echo e(in_array($i, $expandedScrapRows) ? '▲ SAP' : '▼ SAP'); ?>

                            </button>
                            <?php endif; ?>
                            <button wire:click.stop="removeItem(<?php echo e($i); ?>)" wire:loading.attr="disabled" wire:target="removeItem(<?php echo e($i); ?>)" aria-label="Remove item" style="background:none;border:none;cursor:pointer;color:#EF4444;font-size:16px;">✕</button>
                        </td>
                    </tr>
                    <?php if(!empty($item['scrap_metadata']) && in_array($i, $expandedScrapRows)): ?>
                    <tr style="background:#F8FAFC;">
                        <td></td>
                        <td colspan="7" style="padding:10px 14px 16px;">
                            <div style="font-size:10px;font-weight:800;color:var(--gray-500);text-transform:uppercase;letter-spacing:.6px;margin-bottom:8px;">
                                📄 SAP Scrap Details (MB51 Export — Row <?php echo e($i + 1); ?>)
                            </div>
                            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:8px 14px;background:#fff;border:1px solid var(--gray-200);border-radius:8px;padding:12px;">
                                <?php $__currentLoopData = $item['scrap_metadata']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $col => $val): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div>
                                    <div style="font-size:9px;color:var(--gray-400);text-transform:uppercase;letter-spacing:.4px;"><?php echo e($col); ?></div>
                                    <div style="font-size:12px;color:var(--gray-700);font-weight:600;word-break:break-word;"><?php echo e($val === null || $val === '' ? '—' : $val); ?></div>
                                </div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                    <tfoot>
                        <tr style="background:var(--gray-50);border-top:2px solid var(--gray-200);">
                            <td colspan="6" style="padding:10px 10px;font-weight:700;text-align:right;">Grand Total:</td>
                            <td style="padding:10px 10px;font-weight:800;color:var(--primary);font-size:16px;">₱<?php echo e(number_format($totalAmount, 2)); ?></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <?php else: ?>
            <div style="min-height:112px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:28px 36px;color:var(--gray-300);">
                <svg width="40" height="40" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display:block;flex:none;margin:0 0 10px;opacity:.4;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                <div>No items added yet. Search for a material and click <strong>Add Item</strong>, or upload a SAP Scrap file above.</div>
            </div>
            <?php endif; ?>
        </div>

        
        <div class="card mb-4">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                <div style="font-weight:700;font-size:14px;">Document Summary</div>
                <span style="background:#EFF6FF;color:#1E40AF;padding:3px 8px;border-radius:4px;font-size:11px;font-weight:700;"><?php echo e($order_type); ?></span>
            </div>
            <div style="background:#EFF6FF;border:1px solid #BFDBFE;border-radius:8px;padding:12px;margin-bottom:12px;">
                <div style="font-size:11px;font-weight:700;margin-bottom:8px;">📋 Document Numbers</div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                    <div>
                        <div style="font-size:10px;color:#6B7280;">SO #</div>
                        <div style="font-size:13px;font-weight:800;color:#1E3A8A;"><?php echo e($preview_so_number ?: 'Will be generated'); ?></div>
                    </div>
                    <div>
                        <div style="font-size:10px;color:#6B7280;">DO #</div>
                        <div style="font-size:13px;font-weight:800;color:#1E3A8A;"><?php echo e($preview_do_number ?: 'Will be generated'); ?></div>
                    </div>
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;font-size:12px;">
                <div><span style="color:var(--gray-400);">Sales Org:</span> <strong><?php echo e($sales_organization); ?></strong></div>
                <div><span style="color:var(--gray-400);">Pillar:</span> <strong><?php echo e($pillar); ?></strong></div>
                <div><span style="color:var(--gray-400);">Sold-To:</span> <strong><?php echo e(Str::limit($sold_to_name ?: $sold_to, 20)); ?></strong></div>
                <div><span style="color:var(--gray-400);">Storage:</span> <strong><?php echo e($storage_location); ?></strong></div>
            </div>
            <div style="margin-top:8px;padding:6px 10px;background:#D1FAE5;border-radius:6px;font-size:11px;font-weight:600;color:#065F46;display:flex;align-items:center;gap:6px;">
                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                Status: <strong>BOOKED</strong>
            </div>
        </div>

        
        <div style="display:flex;gap:10px;">
            <button wire:click="backToHeader" wire:loading.attr="disabled" class="btn btn-outline">← Back</button>
            <button wire:click="createSalesDocument" wire:loading.attr="disabled" class="btn btn-primary" style="flex:1;" <?php echo e(count($items) === 0 ? 'disabled' : ''); ?>>
                <?php echo e($workflowMode === 'replacement' ? 'Create Replacement' : 'Create Sales Document'); ?> →
            </button>
        </div>
    </div>
</div>
<?php endif; ?>
<?php endif; ?>


<?php if($workflowMode === 'replacement' && $step === 3): ?>
<?php
    $reviewItems = collect($items)->filter(fn ($item) => (bool) ($item['selected'] ?? false) && (float) ($item['quantity'] ?? 0) > 0);
?>
<div class="rx-review-layout">
    <div class="card rx-card">
        <div class="rx-section-head">
            <div><div class="rx-title">Replacement Details</div><div class="rx-hint">These details apply to the replacement and its generated pullout authorization.</div></div>
            <span class="rx-badge">Required</span>
        </div>

        <div class="form-group">
            <label class="form-label">Charging Department <span class="required-mark">*</span></label>
            <select wire:model.defer="replacementChargingDepartmentId" class="form-control">
                <option value="">Select the department responsible for the replacement...</option>
                <?php $__currentLoopData = $chargingDepartments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $department): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($department->id); ?>"><?php echo e($department->charging_department); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <div class="rx-field-help">This department will appear on the POA.</div>
            <?php $__errorArgs = ['replacementChargingDepartmentId'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        <div class="form-group">
            <label class="form-label">Pullout Reason <span class="required-mark">*</span></label>
            <select wire:model.defer="replacementPullOutReasonId" class="form-control">
                <option value="">Select why the original item is being pulled out...</option>
                <?php $__currentLoopData = $pullOutReasons; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reason): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($reason->id); ?>"><?php echo e($reason->pull_out_reason_code); ?> - <?php echo e($reason->description); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <?php $__errorArgs = ['replacementPullOutReasonId'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        <div class="form-group">
            <label class="form-label">Overall Remarks <span class="rx-optional">Optional</span></label>
            <textarea wire:model.defer="replacementNotes" class="form-control" rows="4" placeholder="Add instructions or context for this replacement..."></textarea>
            <?php $__errorArgs = ['replacementNotes'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
    </div>

    <div class="card rx-card">
        <div class="rx-section-head">
            <div><div class="rx-title">Review Before Creating</div><div class="rx-hint">Confirm the customer, documents, and quantities below.</div></div>
            <span class="rx-count"><?php echo e($reviewItems->count()); ?> item(s)</span>
        </div>

        <div class="rx-review-summary">
            <div><span>Original SO / DO</span><strong><?php echo e($originalBookingSummary['so_number'] ?? '—'); ?> / <?php echo e($originalBookingSummary['do_number'] ?? '—'); ?></strong></div>
            <div><span>New SO / DO</span><strong><?php echo e($preview_so_number ?: 'Will be generated'); ?> / <?php echo e($preview_do_number ?: 'Will be generated'); ?></strong></div>
            <div><span>Customer</span><strong><?php echo e($sold_to_name ?: $sold_to); ?></strong><small><?php echo e($ship_to_name ?: $sold_to_name); ?></small></div>
            <div><span>Documents created</span><strong>Replacement SO/DO + POA</strong><small>Status will be Booked</small></div>
        </div>

        <div class="rx-table-wrap">
            <table class="rx-table rx-review-table">
                <thead><tr><th>Material</th><th>Requested</th><th>SAP Scrap</th><th>Remarks</th></tr></thead>
                <tbody>
                    <?php $__currentLoopData = $reviewItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td><strong class="rx-material-code"><?php echo e($item['material_code']); ?></strong><small class="rx-material-name"><?php echo e($item['material_description']); ?></small></td>
                        <td><strong><?php echo e(number_format((float) $item['quantity'], 3)); ?> <?php echo e($item['unit_of_measure']); ?></strong></td>
                        <td><span class="rx-qty-status is-ok">✓ <?php echo e(number_format((float) ($item['scrap_available_quantity'] ?? 0), 3)); ?> <?php echo e($item['unit_of_measure']); ?></span></td>
                        <td><?php echo e($item['remarks'] ?: '—'); ?></td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        </div>
        <?php $__errorArgs = ['items'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error" style="margin-top:10px;"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        <?php $__errorArgs = ['scrapFile'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="form-error" style="margin-top:10px;"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
</div>

<div class="rx-final-actions">
    <button type="button" wire:click="backToReplacementItems" wire:loading.attr="disabled" class="btn btn-outline">← Back to Items</button>
    <div class="rx-create-note"><strong>Ready to create?</strong><span>This creates the replacement SO/DO and POA in one action.</span></div>
    <button type="button" wire:click="createSalesDocument" wire:loading.attr="disabled" wire:target="createSalesDocument" class="btn btn-primary" style="min-width:260px;">
        <span wire:loading.remove wire:target="createSalesDocument">Create Replacement and POA</span>
        <span wire:loading wire:target="createSalesDocument">Creating documents...</span>
    </button>
</div>
<?php endif; ?>

<?php endif; ?>

</div>

<style>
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
    .sales-document-button-label { display:inline-flex; align-items:center; justify-content:center; gap:6px; line-height:1; }
    .sales-document-button-label svg { display:block; flex:none; }
    .required-mark { color:#DC2626; font-weight:800; }
    .ux-keyboard-active { background:#EFF6FF !important; box-shadow:inset 3px 0 0 var(--primary); }
    .inline-scrap-panel { margin-bottom:16px; overflow:hidden; border:1px dashed var(--gray-300); border-radius:10px; background:var(--gray-50); }
    .inline-scrap-panel summary { display:grid; grid-template-columns:minmax(0,1fr) auto 16px; align-items:center; gap:10px; padding:12px 14px; cursor:pointer; list-style:none; user-select:none; }
    .inline-scrap-panel summary::-webkit-details-marker { display:none; }
    .inline-scrap-panel summary:hover { background:#F8FAFC; }
    .inline-scrap-title { color:var(--gray-600); font-size:11px; font-weight:800; letter-spacing:.45px; text-transform:uppercase; }
    .inline-scrap-title small { margin-left:5px; color:var(--gray-400); font-size:10px; font-weight:500; letter-spacing:0; }
    .inline-scrap-status { padding:4px 8px; border-radius:999px; background:#EFF6FF; color:#1D4ED8; font-size:10px; font-weight:800; white-space:nowrap; }
    .inline-scrap-status.is-loading { align-items:center; gap:5px; background:#FEF3C7; color:#92400E; }
    .inline-scrap-upload-feedback { align-items:center; justify-content:center; gap:10px; margin-bottom:12px; padding:12px; border:1px solid #BFDBFE; border-radius:8px; background:#EFF6FF; color:#1D4ED8; }
    .inline-scrap-upload-feedback>span { display:grid; width:32px; height:32px; place-items:center; border-radius:9px; background:#DBEAFE; }
    .inline-scrap-upload-feedback strong, .inline-scrap-upload-feedback small { display:block; }
    .inline-scrap-upload-feedback strong { font-size:12px; }
    .inline-scrap-upload-feedback small { margin-top:2px; color:#64748B; font-size:10px; }
    .inline-scrap-chevron { color:var(--gray-500); transition:transform .15s ease; }
    .inline-scrap-panel[open] .inline-scrap-chevron { transform:rotate(90deg); }
    .inline-scrap-panel[open] summary { border-bottom:1px solid var(--gray-200); background:#fff; }
    .inline-scrap-body { padding:12px 14px 14px; }

    .order-type-grid {
        display:grid;
        grid-template-columns:repeat(4, minmax(0, 1fr));
        gap:8px;
        margin-bottom:16px;
    }
    .order-type-card {
        display:flex;
        align-items:center;
        gap:8px;
        min-height:54px;
        padding:10px 14px;
        border:2px solid var(--gray-200);
        border-radius:8px;
        cursor:pointer;
        transition:all .15s;
    }
    .order-type-card:has(input[type="radio"]:checked),
    .order-type-card.is-selected {
        border-color:var(--primary);
        background:#EFF6FF;
    }

    .rx-progress { display:flex; align-items:center; gap:8px; }
    .rx-progress-item { display:flex; align-items:center; gap:7px; color:var(--gray-400); white-space:nowrap; }
    .rx-progress-item span { width:28px; height:28px; border-radius:50%; display:grid; place-items:center; background:var(--gray-200); color:var(--gray-500); font-size:12px; font-weight:800; }
    .rx-progress-item strong { font-size:12px; font-weight:700; }
    .rx-progress-item.is-active span { background:var(--primary); color:#fff; }
    .rx-progress-item.is-current strong { color:var(--gray-800); }
    .rx-progress-line { width:28px; height:2px; background:var(--gray-200); }
    .rx-progress-line.is-active { background:var(--primary); }
    .rx-field-help { margin-top:6px; color:var(--gray-400); font-size:11px; line-height:1.45; }
    .rx-readonly-summary { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; margin-top:14px; }
    .rx-readonly-summary div, .rx-review-summary div { border:1px solid var(--gray-200); border-radius:8px; padding:10px 12px; background:#F8FAFC; }
    .rx-readonly-summary span, .rx-order-summary span, .rx-review-summary span { display:block; color:var(--gray-400); font-size:10px; font-weight:800; text-transform:uppercase; letter-spacing:.4px; margin-bottom:4px; }
    .rx-readonly-summary strong, .rx-order-summary strong, .rx-review-summary strong { display:block; color:var(--gray-800); font-size:13px; }
    .rx-order-summary { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; }
    .rx-order-summary > div { border:1px solid var(--gray-200); border-radius:9px; padding:12px; background:#F8FAFC; min-width:0; }
    .rx-order-summary .rx-order-summary-main { grid-column:1 / -1; background:#EFF6FF; border-color:#BFDBFE; }
    .rx-order-summary small, .rx-review-summary small { display:block; margin-top:4px; color:var(--gray-500); font-size:11px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .rx-ready-note { display:flex; gap:10px; align-items:flex-start; margin-top:12px; padding:11px 12px; border-radius:9px; background:#ECFDF5; color:#065F46; border:1px solid #BBF7D0; }
    .rx-ready-note > span { display:grid; place-items:center; width:22px; height:22px; flex:none; border-radius:50%; background:#10B981; color:#fff; font-weight:900; }
    .rx-ready-note strong, .rx-ready-note small { display:block; }
    .rx-ready-note small { margin-top:2px; line-height:1.4; }
    .rx-empty-state { min-height:190px; display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center; padding:24px; border:1px dashed var(--gray-300); border-radius:10px; background:#F8FAFC; color:var(--gray-500); }
    .rx-empty-state > span { display:grid; place-items:center; width:36px; height:36px; border-radius:50%; background:#DBEAFE; color:#1D4ED8; font-weight:900; margin-bottom:10px; }
    .rx-empty-state strong { color:var(--gray-700); }
    .rx-empty-state p { max-width:360px; margin-top:5px; font-size:12px; line-height:1.5; }
    .rx-step { display:flex; flex-direction:column; gap:16px; }
    .rx-top-grid { display:grid; grid-template-columns:minmax(280px, .9fr) minmax(360px, 1.1fr); gap:16px; align-items:stretch; }
    .rx-top-grid > .rx-card { order:1; }
    .rx-top-grid > .rx-context { order:2; }
    .rx-context {
        background:#fff; border:1px solid var(--gray-200); border-radius:10px;
        padding:18px; display:grid; grid-template-columns:1fr;
        gap:14px; align-content:start;
    }
    .rx-label { font-size:10px; text-transform:uppercase; color:var(--gray-400); font-weight:800; letter-spacing:.4px; margin-bottom:4px; }
    .rx-value { font-size:14px; font-weight:800; color:var(--gray-800); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .rx-badge { justify-self:start; background:#EFF6FF; color:#1E40AF; border-radius:999px; padding:6px 10px; font-size:12px; font-weight:800; white-space:nowrap; }
    .rx-badge.rx-ok { background:#DCFCE7; color:#166534; }
    .rx-card { padding:18px; margin-bottom:0; }
    .rx-section-head { display:flex; justify-content:space-between; align-items:flex-start; gap:14px; border-bottom:1px solid var(--gray-200); padding-bottom:14px; margin-bottom:16px; }
    .rx-title { font-size:16px; font-weight:800; color:var(--gray-800); }
    .rx-hint { margin-top:4px; font-size:13px; color:var(--gray-500); }
    .rx-upload { border:1px solid var(--gray-200); border-radius:10px; background:#FBFDFF; padding:14px; }
    .rx-upload-row, .rx-add, .rx-toolbar, .rx-actions { display:flex; gap:10px; align-items:center; }
    .rx-upload-row, .rx-toolbar, .rx-actions { justify-content:space-between; }
    .rx-file { flex:1; display:flex; align-items:center; gap:8px; border:1.5px dashed var(--gray-300); border-radius:8px; padding:10px 12px; cursor:pointer; color:var(--gray-500); font-size:13px; background:#fff; }
    .rx-upload-note { margin-top:10px; padding:9px 11px; border-radius:8px; font-size:13px; font-weight:700; background:#FFFBEB; color:#92400E; border:1px solid #FDE68A; }
    .rx-upload-note.is-done { background:#ECFDF5; color:#065F46; border-color:#BBF7D0; }
    .rx-template-link { display:inline-block; margin-left:6px; color:#1D4ED8; font-weight:800; text-decoration:none; }
    .rx-template-link:hover { text-decoration:underline; }
    .rx-count { background:#DCFCE7; color:#166534; padding:6px 10px; border-radius:999px; font-size:12px; font-weight:800; white-space:nowrap; }
    .rx-add { border:1px solid var(--gray-200); border-radius:10px; background:#FBFDFF; padding:12px; margin:14px 0; }
    .rx-add .form-control { flex:1; }
    .rx-table-wrap { overflow-x:auto; margin-top:14px; }
    .rx-table { width:100%; border-collapse:collapse; font-size:13px; }
    .rx-table th { text-align:left; font-size:11px; text-transform:uppercase; color:var(--gray-500); background:var(--gray-50); border-bottom:1px solid var(--gray-200); padding:11px 10px; }
    .rx-table td { border-bottom:1px solid var(--gray-100); padding:10px; vertical-align:middle; }
    .rx-item-row.is-selected { background:#F8FBFF; box-shadow:inset 3px 0 0 #2563EB; }
    .rx-item-row input[type="checkbox"] { width:17px; height:17px; accent-color:var(--primary); cursor:pointer; }
    .rx-material-code, .rx-material-name { display:block; }
    .rx-material-code { color:var(--primary); font-size:12px; }
    .rx-material-name { color:var(--gray-500); font-size:10px; margin-top:3px; line-height:1.35; }
    .rx-qty-status { display:inline-flex; padding:4px 7px; border-radius:6px; font-size:11px; font-weight:700; white-space:nowrap; }
    .rx-qty-status.is-ok { background:#DCFCE7; color:#166534; }
    .rx-qty-status.is-error { background:#FEE2E2; color:#B91C1C; }
    .rx-qty-status.is-pending { background:#FEF3C7; color:#92400E; }
    .rx-qty-status.is-idle { background:var(--gray-100); color:var(--gray-500); }
    .rx-requirements { display:flex; gap:8px; flex-wrap:wrap; }
    .rx-requirements span { padding:7px 10px; border-radius:999px; background:var(--gray-100); color:var(--gray-500); font-size:11px; font-weight:700; }
    .rx-requirements .is-done { background:#DCFCE7; color:#166534; }
    .rx-requirements .is-error { background:#FEE2E2; color:#B91C1C; }
    .rx-review-layout { display:grid; grid-template-columns:minmax(300px,.75fr) minmax(480px,1.25fr); gap:18px; align-items:start; }
    .rx-review-summary { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; margin-bottom:14px; }
    .rx-review-table { min-width:620px; }
    .rx-optional { color:var(--gray-400); font-size:11px; font-weight:500; }
    .rx-final-actions { display:flex; align-items:center; gap:14px; margin-top:16px; padding:14px 16px; border:1px solid var(--gray-200); border-radius:10px; background:#fff; }
    .rx-create-note { flex:1; text-align:right; }
    .rx-create-note strong, .rx-create-note span { display:block; }
    .rx-create-note strong { color:var(--gray-800); font-size:13px; }
    .rx-create-note span { color:var(--gray-500); font-size:11px; margin-top:2px; }
    .rx-remove { border:1px solid #FECACA; background:#FEE2E2; color:#B91C1C; border-radius:7px; padding:8px 10px; font-weight:800; cursor:pointer; }
    .rx-empty { padding:28px; text-align:center; color:var(--gray-400); border:1px dashed var(--gray-200); border-radius:8px; }
    .rx-modal-backdrop { position:fixed; inset:0; z-index:900; background:rgba(15,23,42,.45); display:flex; align-items:center; justify-content:center; padding:20px; }
    .rx-modal { width:min(640px,100%); max-height:calc(100vh - 40px); overflow:auto; background:#fff; border-radius:10px; border:1px solid var(--gray-200); box-shadow:0 24px 70px rgba(15,23,42,.22); }
    .rx-modal-head { display:flex; justify-content:space-between; align-items:flex-start; gap:16px; padding:18px 20px; border-bottom:1px solid var(--gray-200); }
    .rx-modal-close { width:30px; height:30px; border:1px solid var(--gray-200); border-radius:8px; background:#fff; color:var(--gray-500); font-size:20px; line-height:1; cursor:pointer; }
    .rx-modal-body { padding:18px 20px 6px; }
    .rx-modal-summary { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:10px; margin:14px 0 8px; }
    .rx-modal-summary div { border:1px solid var(--gray-200); border-radius:8px; padding:10px 12px; background:#F8FAFC; }
    .rx-modal-summary span { display:block; font-size:10px; font-weight:800; color:var(--gray-400); text-transform:uppercase; letter-spacing:.4px; margin-bottom:4px; }
    .rx-modal-summary strong { display:block; font-size:13px; color:var(--gray-800); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .rx-modal-actions { display:flex; justify-content:flex-end; gap:10px; padding:16px 20px 20px; border-top:1px solid var(--gray-100); }
    .bk-pagination { padding:12px 16px; border-top:1px solid #F1F5F9; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-top:14px; }
    .bk-page-info { font-size:12px; color:#64748B; }
    .bk-page-btns { display:flex; gap:3px; flex-wrap:wrap; align-items:center; }
    .pg-btn { display:inline-flex; align-items:center; justify-content:center; min-width:30px; height:30px; padding:0 8px; border:1px solid #E2E8F0; background:#fff; border-radius:7px; font-size:12px; font-weight:800; color:#334155; cursor:pointer; font-family:inherit; text-decoration:none; }
    .pg-btn:hover:not(.pg-disabled):not(.pg-active) { background:#F8FAFC; border-color:#94A3B8; }
    .pg-active { background:#1E3A8A; color:#fff; border-color:#1E3A8A; }
    .pg-disabled { opacity:.4; cursor:not-allowed; pointer-events:none; }
    .pg-ellipsis { font-size:12px; color:#94A3B8; padding:0 3px; line-height:30px; }

    @media (max-width: 1100px) {
        .rx-top-grid, .rx-review-layout { grid-template-columns:1fr; }
        .rx-section-head, .rx-upload-row, .rx-toolbar, .rx-add, .rx-actions, .bk-pagination { flex-direction:column; align-items:stretch; }
        .rx-modal-summary { grid-template-columns:1fr; }
        .rx-modal-actions { flex-direction:column; }
        .rx-table { min-width:760px; }
        .rx-progress { width:100%; overflow-x:auto; padding-bottom:4px; }
    }

    @media (max-width: 760px) {
        .order-type-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); }
        .rx-final-actions { flex-direction:column; align-items:stretch; }
        .rx-create-note { text-align:left; }
    }

    @media (max-width: 520px) {
        .order-type-grid { grid-template-columns:1fr; }
    }

</style>

<script>
    document.addEventListener('open-print-dr', function(event) {
        window.open(event.detail.url, '_blank');
    });
</script>

<?php /**PATH C:\xampp8.2\htdocs\star_dr\CBK-STAR\resources\views/livewire/booking/create-sales-document.blade.php ENDPATH**/ ?>