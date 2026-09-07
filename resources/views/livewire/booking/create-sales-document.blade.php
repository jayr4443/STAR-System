<div>

{{-- ══ SUCCESS SCREEN ══════════════════════════════════════════════════════════ --}}
@if($created && $createdBookingId)
<div style="text-align:center;padding:48px 24px;background:#fff;border-radius:14px;border:1px solid #BBF7D0;box-shadow:0 4px 20px rgba(0,0,0,.06);">
    <div style="width:64px;height:64px;background:#DCFCE7;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
        <svg width="30" height="30" fill="none" stroke="#16A34A" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
    </div>
    <div style="font-size:22px;font-weight:800;color:#166534;margin-bottom:6px;">{{ $workflowMode === 'replacement' ? 'Replacement Created' : 'Sales Document Created' }}</div>
    <p style="color:var(--gray-500);font-size:14px;margin-bottom:28px;max-width:420px;margin-left:auto;margin-right:auto;line-height:1.6;">{{ $workflowMode === 'replacement' ? 'The ZSER replacement and its POA were created successfully.' : 'The sales document has been successfully booked. You can print the DR or go back to all bookings.' }}</p>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
        <a href="{{ route('picklists.print.booking', $createdBookingId) }}" target="_blank" style="background:#F59E0B;color:#111;border:none;padding:10px 20px;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:6px;">
            🖨 Print SO
        </a>
        @if($createdPoaId)
        <a href="{{ route('poa.print', $createdPoaId) }}" target="_blank" style="background:#1E3A8A;color:#fff;border:none;padding:10px 20px;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:6px;">
            Print POA
        </a>
        @endif
        <a href="{{ $workflowMode === 'replacement' ? route('replacements.index') : route('bookings.index') }}" class="btn btn-primary">{{ $workflowMode === 'replacement' ? 'View Replacements' : 'View All Bookings' }}</a>
        <button wire:click="createAnother" wire:loading.attr="disabled" wire:target="createAnother" class="btn btn-outline">
            <span wire:loading.remove wire:target="createAnother">{{ $workflowMode === 'replacement' ? 'Create Another Replacement' : 'Create Another' }}</span>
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
@endif

{{-- ══ MAIN FORM ══════════════════════════════════════════════════════════════ --}}
@if(!($created && $createdBookingId))

{{-- Page Header + Step Indicator --}}
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
    <div>
        <h1 style="font-size:20px;font-weight:800;color:var(--gray-800);">{{ $workflowMode === 'replacement' ? 'New Replacement' : 'Create Sales Document' }}</h1>
        <p style="color:var(--gray-400);font-size:13px;margin-top:2px;">{{ $workflowMode === 'replacement' ? match($step) { 1 => 'Step 1 · Find the original order', 2 => 'Step 2 · Select items and verify SAP scrap', default => 'Step 3 · Complete details and review' } : ($step === 1 ? 'Step 1 · Order Type & Organizational Data' : 'Step 2 · Item Data & Conditions') }}</p>
    </div>
    @if($workflowMode === 'replacement')
    <div class="rx-progress" aria-label="Replacement progress">
        @foreach(['Original Order', 'Items & Scrap', 'Review'] as $number => $label)
            @php $progressStep = $number + 1; @endphp
            <div class="rx-progress-item {{ $step >= $progressStep ? 'is-active' : '' }} {{ $step === $progressStep ? 'is-current' : '' }}">
                <span>{{ $progressStep }}</span><strong>{{ $label }}</strong>
            </div>
            @if($progressStep < 3)<i class="rx-progress-line {{ $step > $progressStep ? 'is-active' : '' }}"></i>@endif
        @endforeach
    </div>
    @else
    <div style="display:flex;align-items:center;gap:6px;">
        <div style="display:flex;align-items:center;gap:6px;">
            <div style="width:28px;height:28px;border-radius:50%;background:{{ $step >= 1 ? 'var(--primary)' : 'var(--gray-200)' }};color:#fff;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;">1</div>
            <span style="font-size:12px;font-weight:{{ $step===1 ? '700' : '500' }};color:{{ $step===1 ? 'var(--gray-800)' : 'var(--gray-400)' }};">Header</span>
        </div>
        <div style="width:28px;height:1px;background:var(--gray-200);"></div>
        <div style="display:flex;align-items:center;gap:6px;">
            <div style="width:28px;height:28px;border-radius:50%;background:{{ $step >= 2 ? 'var(--primary)' : 'var(--gray-200)' }};color:{{ $step >= 2 ? '#fff' : 'var(--gray-400)' }};display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;">2</div>
            <span style="font-size:12px;font-weight:{{ $step===2 ? '700' : '500' }};color:{{ $step===2 ? 'var(--gray-800)' : 'var(--gray-400)' }};">Item Data</span>
        </div>
    </div>
    @endif
</div>

{{-- ══ STEP 1 ═════════════════════════════════════════════════════ --}}
@if($step === 1)
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:20px;align-items:start;">

    {{-- Order Type + Org Data --}}
    <div class="card">
        <div class="card-header">
            <div class="card-title">{{ $workflowMode === 'replacement' ? 'Find Original Order' : 'Order Type' }}</div>
        </div>

        @if($order_type !== 'ZSER')
        <div style="background:#EFF6FF;border:1px solid #BFDBFE;border-radius:8px;padding:12px 14px;margin-bottom:16px;">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:#1E40AF;margin-bottom:8px;">📋 Document Numbers (Auto-Assigned)</div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div>
                    <div style="font-size:10px;color:#6B7280;margin-bottom:3px;">SALES ORDER (SO) #</div>
                    <div style="font-size:13px;font-weight:800;color:#1E3A8A;background:#fff;border:1px solid #BFDBFE;border-radius:6px;padding:6px 10px;letter-spacing:.5px;">
                        {{ $preview_so_number ?: 'Auto-generated' }}
                    </div>
                </div>
                <div>
                    <div style="font-size:10px;color:#6B7280;margin-bottom:3px;">DELIVERY ORDER (DO) #</div>
                    <div style="font-size:13px;font-weight:800;color:#1E3A8A;background:#fff;border:1px solid #BFDBFE;border-radius:6px;padding:6px 10px;letter-spacing:.5px;">
                        {{ $preview_do_number ?: 'Auto-generated' }}
                    </div>
                </div>
            </div>
            <div style="font-size:11px;color:#6B7280;margin-top:6px;">These numbers are assigned automatically when the document is created.</div>
        </div>
        @endif

        <div class="order-type-grid" x-data="{ selectedOrderType: @entangle('order_type').defer }">
            @if($workflowMode === 'replacement')
                <div class="order-type-card" style="grid-column:1 / -1;border-color:#2563EB;background:#EFF6FF;cursor:default;">
                    <div style="display:grid;width:30px;height:30px;place-items:center;border-radius:8px;background:#1E3A8A;color:#fff;font-size:11px;font-weight:800;">R</div>
                    <div>
                        <div style="font-size:13px;font-weight:800;color:#1E3A8A;">ZSER · Customer Replacement</div>
                        <div style="font-size:11px;color:var(--gray-500);">Create a replacement SO/DO and POA from the original transaction.</div>
                    </div>
                </div>
            @else
            @foreach([
                'XFRO' => 'Full Rebate Orders',
                'XFRR' => 'Full Rebate Returns',
                'XFRW' => 'Web Star Order',
                'ZCRE' => 'CBK RE Outright',
            ] as $code => $label)
                <label class="order-type-card">
                    <input x-model="selectedOrderType" type="radio" value="{{ $code }}" style="accent-color:var(--primary);" @checked($order_type === $code)>
                    <div>
                        <div style="font-size:13px;font-weight:700;color:var(--primary);">{{ $code }}</div>
                        <div style="font-size:11px;color:var(--gray-500);">{{ $label }}</div>
                    </div>
                </label>
            @endforeach
            @endif

            @if($order_type === 'ZSER')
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

                        {{-- Loading spinner while lookup is running --}}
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

                        {{-- Check icon after successful load --}}
                        @if($originalLookupLoaded)
                            <span
                                wire:loading.remove
                                wire:target="loadOriginalOrderForReplacement"
                                style="position:absolute;right:12px;top:50%;transform:translateY(-50%);display:inline-flex;color:#16A34A;"
                            >
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                            </span>
                        @endif

                        @error('originalDocumentNo')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="button" wire:click="loadOriginalOrderForReplacement" class="btn btn-primary">
                        <span wire:loading.remove wire:target="loadOriginalOrderForReplacement">
                            {{ $originalBookingSummary ? 'Reload Order' : 'Find Order' }}
                        </span>
                        <span wire:loading wire:target="loadOriginalOrderForReplacement">
                            Loading...
                        </span>
                    </button>
                </div>
                <div class="rx-field-help">Use the exact SO or DO number from the original customer transaction.</div>
            </div>
            @endif
        </div>

        @if($order_type !== 'ZSER')
            <div style="background:var(--gray-50);border:1px solid var(--gray-200);border-radius:8px;padding:14px;">
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--gray-400);margin-bottom:10px;">Organizational Data</div>
            <div class="grid-2" style="gap:10px;">
                <div>
                    <label class="form-label" style="font-size:11px;">Sales Organization <span class="required-mark">*</span></label>
                    <input wire:model.defer="sales_organization" type="text" class="form-control" placeholder="e.g. 1XXX" @disabled($this->replacementLocked)>
                    @error('sales_organization') <div class="form-error">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="form-label" style="font-size:11px;">Pillar <span class="required-mark">*</span></label>
                    <select wire:model.defer="pillar" class="form-control" @disabled($this->replacementLocked)>
                        @foreach($availablePillars as $p)
                        <option value="{{ $p['number'] }}">{{ $p['name'] }}</option>
                        @endforeach
                    </select>
                    <div style="font-size:10px;color:var(--gray-400);margin-top:3px;">Drives which Product Price / Discount maintenance record is used for pricing — including SAP Scrap uploads.</div>
                </div>
                <div>
                    <label class="form-label" style="font-size:11px;">Division</label>
                    <input wire:model.defer="division" type="text" class="form-control" placeholder="00" @disabled($this->replacementLocked)>
                </div>
                <div>
                    <label class="form-label" style="font-size:11px;">Sales Office</label>
                    <input wire:model.defer="sales_office" type="text" class="form-control" placeholder="Optional" @disabled($this->replacementLocked)>
                </div>
            </div>
        </div>
        @elseif($originalLookupLoaded)
        <div class="rx-readonly-summary">
            <div><span>Sales organization</span><strong>{{ $sales_organization }}</strong></div>
            <div><span>Pillar</span><strong>{{ $originalBookingSummary['pillar'] ?? $pillar }}</strong></div>
            <div><span>Division</span><strong>{{ $division ?: '—' }}</strong></div>
            <div><span>Storage location</span><strong>{{ $storage_location }}</strong></div>
        </div>
        @endif
    </div>

    {{-- Customer Data --}}
    <div class="card">
        <div class="card-header">
            <div class="card-title">{{ $order_type === 'ZSER' ? 'Original Order Summary' : 'Customer Data' }}</div>
            <span class="badge badge-primary">{{ $order_type === 'ZSER' ? 'Read only' : 'Sold-to / Ship-to' }}</span>
        </div>

        @if($order_type === 'ZSER')
            @if($originalLookupLoaded)
            <div class="rx-order-summary">
                <div class="rx-order-summary-main">
                    <span>Original transaction</span>
                    <strong>{{ $originalBookingSummary['so_number'] ?? '—' }} / {{ $originalBookingSummary['do_number'] ?? '—' }}</strong>
                    <small>{{ $originalBookingSummary['item_count'] ?? 0 }} original item(s)</small>
                </div>
                <div><span>Sold-to</span><strong>{{ $sold_to_name ?: '—' }}</strong><small>BP {{ $sold_to ?: '—' }}</small></div>
                <div><span>Ship-to</span><strong>{{ $ship_to_name ?: $sold_to_name ?: '—' }}</strong><small>{{ $ship_to_address ?: 'No address available' }}</small></div>
            </div>
            <div class="rx-ready-note"><span>✓</span><div><strong>Original order loaded</strong><small>Customer and organizational data will be copied automatically. Next, select only the items that need replacement.</small></div></div>
            @else
            <div class="rx-empty-state">
                <span>1</span>
                <strong>Start with the original SO or DO</strong>
                <p>Enter its document number in the lookup panel. Customer, organization, and available items will be loaded automatically.</p>
            </div>
            @endif

            <button wire:click="proceedToItems" wire:loading.attr="disabled" wire:target="proceedToItems" class="btn btn-primary" style="width:100%;margin-top:16px;" @disabled(!$originalLookupLoaded)>
                <span wire:loading.remove wire:target="proceedToItems">Continue to Item Selection →</span>
                <span wire:loading wire:target="proceedToItems">Loading items...</span>
            </button>
        @else
        <div class="form-group">
            <label class="form-label">Sold-To Party <span class="required-mark">*</span></label>
            <div style="position:relative;" x-data="{ active: -1 }"
                @keydown.arrow-down.prevent="const options = Array.from($refs.options?.querySelectorAll('[role=option]') || []); if (options.length) { active = (active + 1) % options.length; options[active].scrollIntoView({ block: 'nearest' }); }"
                @keydown.arrow-up.prevent="const options = Array.from($refs.options?.querySelectorAll('[role=option]') || []); if (options.length) { active = active <= 0 ? options.length - 1 : active - 1; options[active].scrollIntoView({ block: 'nearest' }); }"
                @keydown.enter.prevent="if (active >= 0) $refs.options?.querySelectorAll('[role=option]')[active]?.click()"
                @keydown.escape="active = -1; $wire.set('showCustSuggest', false)">
                <svg style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--gray-400);pointer-events:none;" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/></svg>
                <input wire:model.debounce.300ms="sold_to_search" @input="active = -1" type="text" class="form-control" placeholder="Search Sold-To name or BP code…" autocomplete="off" role="combobox" aria-autocomplete="list" aria-controls="sold-to-options" :aria-activedescendant="active >= 0 ? 'sold-to-option-' + active : null" style="padding-left:32px;" @disabled($this->replacementLocked)>

                @if($showCustSuggest && count($customerSuggestions) > 0)
                <div x-ref="options" id="sold-to-options" role="listbox" style="position:absolute;top:calc(100% + 4px);left:0;right:0;background:#fff;border:1.5px solid var(--gray-200);border-radius:10px;box-shadow:0 8px 30px rgba(0,0,0,.1);z-index:200;overflow:hidden;max-height:260px;overflow-y:auto;">
                    @foreach($customerSuggestions as $cs)
                    <div id="sold-to-option-{{ $loop->index }}" role="option" :aria-selected="active === {{ $loop->index }}" :class="{ 'ux-keyboard-active': active === {{ $loop->index }} }" @mouseenter="active = {{ $loop->index }}" wire:click="selectCustomer({{ $cs['id'] }})" style="padding:10px 14px;cursor:pointer;border-bottom:1px solid var(--gray-100);">
                        <div style="font-weight:700;font-size:13px;color:var(--primary);">{{ $cs['name'] }}</div>
                        <div style="font-size:11px;color:var(--gray-400);">BP: {{ $cs['bp_code'] }} · {{ $cs['city'] }} · Pillar {{ $cs['pillar'] }}</div>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>

            @if($sold_to_name && !$this->replacementLocked)
            <div style="margin-top:8px;padding:10px 12px;background:#EFF6FF;border:1px solid #BFDBFE;border-radius:8px;">
                <div style="font-weight:700;font-size:13px;color:var(--gray-800);">{{ $sold_to_region }}</div>
                <div style="font-size:11px;color:var(--gray-500);">BP Code: {{ $sold_to }}</div>
            </div>
            @endif
            @error('sold_to') <div class="form-error">{{ $message }}</div> @enderror
        </div>

        <div class="form-group">
            <label class="form-label" style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                <span>Ship-To Party</span>
                @if($shipToRelation)
                    <span style="font-size:10px;font-weight:700;padding:3px 8px;border-radius:999px;background:{{ $shipToRelation === 'linked' ? '#DCFCE7' : ($shipToRelation === 'same' ? '#DBEAFE' : '#FEF3C7') }};color:{{ $shipToRelation === 'linked' ? '#166534' : ($shipToRelation === 'same' ? '#1E40AF' : '#92400E') }};">
                        {{ $shipToRelation === 'linked' ? 'Linked Ship-To' : ($shipToRelation === 'same' ? 'Same as Sold-To' : 'Manual Ship-To') }}
                    </span>
                @endif
            </label>

            <div style="position:relative;" x-data="{ active: -1 }"
                @keydown.arrow-down.prevent="const options = Array.from($refs.options?.querySelectorAll('[role=option]') || []); if (options.length) { active = (active + 1) % options.length; options[active].scrollIntoView({ block: 'nearest' }); }"
                @keydown.arrow-up.prevent="const options = Array.from($refs.options?.querySelectorAll('[role=option]') || []); if (options.length) { active = active <= 0 ? options.length - 1 : active - 1; options[active].scrollIntoView({ block: 'nearest' }); }"
                @keydown.enter.prevent="if (active >= 0) $refs.options?.querySelectorAll('[role=option]')[active]?.click()"
                @keydown.escape="active = -1; $wire.set('showShipToSuggest', false)">
                <svg style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--gray-400);pointer-events:none;" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/></svg>
                <input wire:model.debounce.300ms="ship_to_search"
                    @input="active = -1"
                    type="text"
                    class="form-control"
                    placeholder="Auto-filled from Sold-To, or search another Ship-To…"
                    autocomplete="off"
                    role="combobox"
                    aria-autocomplete="list"
                    aria-controls="ship-to-options"
                    :aria-activedescendant="active >= 0 ? 'ship-to-option-' + active : null"
                    style="padding-left:32px;"
                    @disabled($this->replacementLocked)>

                @if($showShipToSuggest && count($shipToSuggestions) > 0)
                <div x-ref="options" id="ship-to-options" role="listbox" class="ux-suggest-menu">
                    @foreach($shipToSuggestions as $ship)
                    <div id="ship-to-option-{{ $loop->index }}" role="option" :aria-selected="active === {{ $loop->index }}" :class="{ 'ux-keyboard-active': active === {{ $loop->index }} }" @mouseenter="active = {{ $loop->index }}" wire:click="selectShipTo({{ $ship['id'] }})" class="ux-suggest-item">
                        <div class="ux-suggest-title">{{ $ship['name'] }}</div>
                        <div class="ux-suggest-meta">BP: {{ $ship['bp_code'] }} • {{ $ship['address'] ?? 'No address' }}</div>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>

            @if($ship_to_name && !$this->replacementLocked)
            <div style="margin-top:8px;padding:10px 12px;background:#F8FAFC;border:1px solid var(--gray-200);border-radius:8px;">
                <div style="font-weight:700;font-size:13px;color:var(--gray-800);">{{ $ship_to_region }}</div>
                <div style="font-size:11px;color:var(--gray-500);">BP Code: {{ $ship_to }}</div>
            </div>
            @endif
        </div>

        @if(($sold_to_name || $ship_to_name) && !$this->replacementLocked)
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin:12px 0 16px;">
            <div style="background:#F8FAFC;border:1px solid var(--gray-200);border-radius:10px;padding:12px;">
                <div style="font-size:10px;font-weight:800;color:var(--gray-500);text-transform:uppercase;letter-spacing:.6px;margin-bottom:6px;">Sold-To Address</div>
                <div style="color:var(--gray-700);line-height:1.5;font-size:12px;min-height:36px;">{{ $sold_to_address ?: 'No address available.' }}</div>
            </div>
            <div style="background:#F8FAFC;border:1px solid var(--gray-200);border-radius:10px;padding:12px;">
                <div style="font-size:10px;font-weight:800;color:var(--gray-500);text-transform:uppercase;letter-spacing:.6px;margin-bottom:6px;">Ship-To Address</div>
                <div style="color:var(--gray-700);line-height:1.5;font-size:12px;min-height:36px;">{{ $ship_to_address ?: 'No address available.' }}</div>
            </div>
        </div>
        @endif

        <div class="grid-2" style="gap:10px;">
            <div class="form-group" style="margin:0;">
                <label class="form-label">Customer Reference</label>
                <input wire:model.defer="customer_reference" type="text" class="form-control" placeholder="PO number" @disabled($this->replacementLocked)>
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">Reference Date</label>
                <input wire:model.defer="customer_reference_date" type="date" class="form-control" @disabled($this->replacementLocked)>
            </div>
        </div>

        <div class="form-group" style="margin-top:10px;">
            <label class="form-label">Storage Location <span class="required-mark">*</span></label>
            <input wire:model.defer="storage_location" type="text" class="form-control" placeholder="e.g. 1001" @disabled($this->replacementLocked)>
            @error('storage_location') <div class="form-error">{{ $message }}</div> @enderror
        </div>

        <div class="form-group" style="margin-bottom:6px;">
            <label class="form-label">Notes</label>
            <textarea wire:model.defer="notes" class="form-control" rows="2" placeholder="Special instructions…" style="resize:vertical;" @disabled($this->replacementLocked)></textarea>
        </div>

        <button
            wire:click="proceedToItems"
            wire:loading.attr="disabled"
            wire:target="proceedToItems"
            class="btn btn-primary"
            style="width:100%;margin-top:4px;{{ $order_type === 'ZSER' && !$originalLookupLoaded ? 'opacity:.55;cursor:not-allowed;' : '' }}"
            @disabled($order_type === 'ZSER' && !$originalLookupLoaded)
        >
            <span wire:loading.remove wire:target="proceedToItems" class="sales-document-button-label">
                {{ $order_type === 'ZSER' ? 'Continue to Replacement Items' : 'Continue to Item Data' }}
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
        @endif
    </div>
</div>
@endif

{{-- ══ STEP 2 ═══════════════════════════════════════════════════ --}}
@if($step === 2)
@if($order_type === 'ZSER')
@php
    $replacementPagination = $this->replacementPagination;
    $replacementPagedItems = $this->replacementPagedItems;
    $scrapProcessed = !empty($scrapUploadSummary);
    $selectedReplacementItems = collect($items)->filter(fn ($item) => (bool) ($item['selected'] ?? false) && (float) ($item['quantity'] ?? 0) > 0);
    $selectedReplacementCount = $selectedReplacementItems->count();
    $hasQuantityIssue = $selectedReplacementItems->contains(fn ($item) => (float) ($item['quantity'] ?? 0) > (float) ($item['scrap_available_quantity'] ?? 0));
@endphp

<div class="rx-step">
    <div class="rx-top-grid">
    <div class="rx-context">
        <span class="rx-badge">ZSER Service Customer Order</span>
        <div>
            <div class="rx-label">New Replacement Document</div>
            <div class="rx-value">{{ $preview_so_number ?: 'Will be generated' }} / {{ $preview_do_number ?: 'Will be generated' }}</div>
        </div>
        <div>
            <div class="rx-label">Original Reference</div>
            <div class="rx-value">{{ $originalBookingSummary['so_number'] ?? '-' }} / {{ $originalBookingSummary['do_number'] ?? '-' }}</div>
        </div>
        <div>
            <div class="rx-label">Customer</div>
            <div class="rx-value">{{ $sold_to_name ?: $sold_to }}</div>
        </div>
    </div>

    <div class="card rx-card">
        <div class="rx-section-head">
            <div>
                <div class="rx-title">SAP Scrap Upload</div>
                <div class="rx-hint">Upload the MB51 scrap export to verify how many units are available for replacement.</div>
            </div>
            <span class="rx-badge {{ $scrapProcessed ? 'rx-ok' : '' }}">{{ $scrapProcessed ? 'Processed' : 'Required' }}</span>
        </div>

        <div class="rx-upload">
            <div class="rx-upload-row">
                <label for="replacement_scrap_file" class="rx-file">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    <span>
                        @if($scrapFile)
                            {{ $scrapFile->getClientOriginalName() }}
                        @else
                            Choose CSV / XLSX file...
                        @endif
                    </span>
                    <input wire:model="scrapFile" type="file" id="replacement_scrap_file" accept=".csv,.xlsx,.xls" style="display:none;">
                </label>

                <button
                    wire:click="processScrapFile"
                    wire:loading.attr="disabled"
                    wire:target="processScrapFile,scrapFile"
                    class="btn btn-primary"
                    style="white-space:nowrap;"
                    @disabled(!$scrapFile)>
                    <span wire:loading.remove wire:target="processScrapFile">{{ $scrapProcessed ? 'Process Again' : 'Process File' }}</span>
                    <span wire:loading wire:target="processScrapFile">Processing...</span>
                </button>
            </div>

            <div class="rx-upload-note {{ $scrapProcessed ? 'is-done' : '' }}">
                @if($scrapProcessed)
                    Processed {{ $scrapUploadSummary['total_rows'] ?? 0 }} row(s). {{ $scrapUploadSummary['matched'] ?? 0 }} matched the original SO/DO item list.
                    @if(!empty($scrapUploadSummary['unmatched']))
                        <div style="margin-top:4px;"><strong>Not on the original order:</strong> {{ implode(', ', array_slice($scrapUploadSummary['unmatched'], 0, 10)) }}{{ count($scrapUploadSummary['unmatched']) > 10 ? '...' : '' }}. These rows were not added.</div>
                    @endif
                @else
                    Required columns: Material and Quantity. CSV, XLS, and XLSX files up to 10 MB are accepted.
                    <a class="rx-template-link" href="{{ asset('templates/replacement-scrap-template.csv') }}" download>Download sample CSV</a>
                @endif
            </div>

            @error('scrapFile') <div class="form-error" style="margin-top:8px;">{{ $message }}</div> @enderror
        </div>
    </div>

    </div>

    <div class="card rx-card">
        <div class="rx-toolbar">
            <div>
                <div class="rx-title">Replacement Items</div>
                <div class="rx-hint">Select only the original-order items that the customer needs replaced.</div>
            </div>
            <span class="rx-count">{{ $selectedReplacementCount }} of {{ count($items) }} selected</span>
        </div>

        @if(count($items) > 0)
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
                    @foreach($replacementPagedItems as $i => $item)
                    @php
                        $isSelected = (bool) ($item['selected'] ?? false);
                        $requestedQty = (float) ($item['quantity'] ?? 0);
                        $scrapQty = (float) ($item['scrap_available_quantity'] ?? 0);
                        $quantityStatus = !$scrapProcessed ? 'pending' : ($requestedQty > $scrapQty ? 'error' : ($isSelected ? 'ok' : 'idle'));
                    @endphp
                    <tr class="rx-item-row {{ $isSelected ? 'is-selected' : '' }}">
                        <td><input type="checkbox" wire:click="toggleReplacementItem({{ $i }})" @checked($isSelected) aria-label="Select {{ $item['material_code'] }}"></td>
                        <td>{{ $item['item_number'] }}</td>
                        <td>
                            <strong class="rx-material-code">{{ $item['material_code'] }}</strong>
                            <small class="rx-material-name">{{ $item['material_description'] }}</small>
                        </td>
                        <td>{{ number_format((float) ($item['original_quantity'] ?? 0), 3) }} {{ $item['unit_of_measure'] }}</td>
                        <td><span class="rx-qty-status is-{{ $quantityStatus }}">{{ $scrapProcessed ? number_format($scrapQty, 3).' '.$item['unit_of_measure'] : 'Upload required' }}</span></td>
                        <td>
                            <input
                                wire:model.live.debounce.300ms="items.{{ $i }}.quantity"
                                type="number"
                                min="0"
                                max="{{ $scrapProcessed ? min((float) ($item['original_quantity'] ?? 0), $scrapQty) : (float) ($item['original_quantity'] ?? 0) }}"
                                step="0.001"
                                class="form-control"
                                style="text-align:right;"
                                @disabled(!$isSelected)>
                        </td>
                        <td>
                            <input
                                wire:model.defer="items.{{ $i }}.remarks"
                                type="text"
                                class="form-control"
                                placeholder="Reason or item note"
                                @disabled(!$isSelected)>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($replacementPagination['total'] > $replacementPagination['per_page'])
        <div class="bk-pagination">
            <span class="bk-page-info">{{ $replacementPagination['first_item'] }}-{{ $replacementPagination['last_item'] }} of {{ $replacementPagination['total'] }}</span>
            <div class="bk-page-btns">
                @if($replacementPagination['current'] <= 1)
                    <span class="pg-btn pg-disabled">‹</span>
                @else
                    <button type="button" wire:click="previousReplacementItemsPage" class="pg-btn">‹</button>
                @endif

                @if($replacementPagination['start'] > 1)
                    <button type="button" wire:click="gotoReplacementItemsPage(1)" class="pg-btn">1</button>
                    @if($replacementPagination['start'] > 2)<span class="pg-ellipsis">...</span>@endif
                @endif

                @for($p = $replacementPagination['start']; $p <= $replacementPagination['end']; $p++)
                    @if($p === $replacementPagination['current'])
                        <span class="pg-btn pg-active">{{ $p }}</span>
                    @else
                        <button type="button" wire:click="gotoReplacementItemsPage({{ $p }})" class="pg-btn">{{ $p }}</button>
                    @endif
                @endfor

                @if($replacementPagination['end'] < $replacementPagination['last'])
                    @if($replacementPagination['end'] < $replacementPagination['last'] - 1)<span class="pg-ellipsis">...</span>@endif
                    <button type="button" wire:click="gotoReplacementItemsPage({{ $replacementPagination['last'] }})" class="pg-btn">{{ $replacementPagination['last'] }}</button>
                @endif

                @if($replacementPagination['current'] >= $replacementPagination['last'])
                    <span class="pg-btn pg-disabled">›</span>
                @else
                    <button type="button" wire:click="nextReplacementItemsPage" class="pg-btn">›</button>
                @endif
            </div>
        </div>
        @endif
        @else
            <div class="rx-empty">The original order has no items available for replacement.</div>
        @endif

        @error('items') <div class="form-error" style="margin-top:10px;">{{ $message }}</div> @enderror
    </div>

    <div class="rx-requirements">
        <span class="{{ $originalLookupLoaded ? 'is-done' : '' }}">{{ $originalLookupLoaded ? '✓' : '○' }} Original order loaded</span>
        <span class="{{ $selectedReplacementCount > 0 ? 'is-done' : '' }}">{{ $selectedReplacementCount > 0 ? '✓' : '○' }} Replacement items selected</span>
        <span class="{{ $scrapProcessed ? 'is-done' : '' }}">{{ $scrapProcessed ? '✓' : '○' }} SAP scrap verified</span>
        @if($hasQuantityIssue)<span class="is-error">! Fix quantities exceeding scrap availability</span>@endif
    </div>

    <div class="rx-actions">
        <button wire:click="backToHeader" wire:loading.attr="disabled" class="btn btn-outline">Back to Header</button>
        <button
            wire:click="proceedToReplacementReview"
            wire:loading.attr="disabled"
            class="btn btn-primary"
            style="min-width:240px;"
            @disabled($selectedReplacementCount === 0 || !$scrapProcessed || $hasQuantityIssue)>
            Review Replacement →
        </button>
    </div>
</div>
@else
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:20px;align-items:start;">

    {{-- LEFT: Add / Edit Item Form (sticky so it stays in view while scrolling a long items list) --}}
    <div class="card" style="position:sticky;top:16px;max-height:calc(100vh - 32px);overflow-y:auto;{{ !is_null($editingItemIndex) ? 'border:2px solid var(--primary);' : '' }}">
        <div class="card-header">
            <div class="card-title">
                @if(!is_null($editingItemIndex))
                    Editing Item #{{ $items[$editingItemIndex]['item_number'] ?? '' }}
                @else
                    Item Data
                @endif
            </div>
            <span class="badge badge-gray" style="font-size:10px;">Item Category ZNLO</span>
        </div>

        @if(!is_null($editingItemIndex))
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;background:#EFF6FF;border:1px solid #BFDBFE;border-radius:8px;padding:10px 12px;margin-bottom:16px;">
            <div style="font-size:12px;color:#1E40AF;">
                ✏️ Editing <strong>{{ $items[$editingItemIndex]['material_code'] ?? '' }}</strong> from the list on the right. Adjust quantity / conditions below, then Apply.
            </div>
            <button wire:click="cancelItemEdit" type="button" style="background:none;border:none;color:#1E40AF;font-size:11px;font-weight:700;cursor:pointer;white-space:nowrap;">✕ Cancel</button>
        </div>
        @endif

        {{-- Upload SAP Scrap (only shown while adding a new item, not while editing a row) --}}
        @if(is_null($editingItemIndex))
        <details class="inline-scrap-panel" @if(empty($scrapUploadSummary)) open @endif>
            <summary>
                <span class="inline-scrap-title">📂 Upload SAP Scrap <small>Optional · MB51 export</small></span>
                <span class="inline-scrap-status" wire:loading.remove wire:target="scrapFile">
                    @if(!empty($scrapUploadSummary))
                        {{ $scrapUploadSummary['matched'] ?? 0 }} item(s) imported
                    @else
                        Open uploader
                    @endif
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
                        @if($scrapFile)
                            {{ $scrapFile->getClientOriginalName() }}
                        @else
                            Choose CSV / XLSX file…
                        @endif
                    </span>
                    <input wire:model="scrapFile" type="file" id="inline_scrap_file" accept=".csv,.xlsx,.xls" style="display:none;">
                </label>

                <button
                    wire:click="processScrapFile"
                    wire:loading.attr="disabled"
                    wire:target="processScrapFile,scrapFile"
                    class="btn btn-primary"
                    style="white-space:nowrap;"
                    @if(!$scrapFile) disabled @endif>
                    <span wire:loading.remove wire:target="processScrapFile">⇪ Process File</span>
                    <span wire:loading wire:target="processScrapFile">Processing…</span>
                </button>

                <a href="{{ route('bookings.upload') }}" target="_blank" style="font-size:11px;color:var(--primary);text-decoration:none;white-space:nowrap;">
                    Open full upload bookings →
                </a>
            </div>

            <div style="font-size:10px;color:var(--gray-400);margin-top:8px;">
                Matches each row's <strong>Material</strong> code against the product master. Quantity and Amt.in Loc.Cur. are read as absolute values. When a Product Price / Discount maintenance record exists for the current Pillar, it drives the unit price and ZDS1-3 defaults; otherwise the price is derived from the file's amount ÷ quantity. Click any row on the right afterwards to fine-tune its conditions here.
            </div>

            @error('scrapFile') <div class="form-error" style="margin-top:8px;">{{ $message }}</div> @enderror

            @if(!empty($scrapUploadSummary))
            <div style="margin-top:10px;padding:10px 12px;border-radius:8px;background:{{ !empty($scrapUploadSummary['unmatched']) ? '#FFFBEB' : '#ECFDF5' }};font-size:11px;">
                <div style="font-weight:700;margin-bottom:4px;color:{{ !empty($scrapUploadSummary['unmatched']) ? '#92400E' : '#065F46' }};">
                    Processed {{ $scrapUploadSummary['total_rows'] }} row(s) · {{ $scrapUploadSummary['matched'] }} added as line item(s)
                    @if(($scrapUploadSummary['skipped'] ?? 0) > 0)
                        · {{ $scrapUploadSummary['skipped'] }} skipped (blank/zero qty)
                    @endif
                </div>
                @if(!empty($scrapUploadSummary['unmatched']))
                <div style="color:#92400E;">
                    ⚠ {{ count($scrapUploadSummary['unmatched']) }} material code(s) not found in the product master:
                    {{ implode(', ', array_slice($scrapUploadSummary['unmatched'], 0, 12)) }}{{ count($scrapUploadSummary['unmatched']) > 12 ? '…' : '' }}
                </div>
                @endif
            </div>
            @endif
            </div>
        </details>
        @endif

        {{-- Material Search --}}
        <div class="form-group">
            <label class="form-label">MATERIAL <span class="required-mark">*</span></label>
            <div style="position:relative;">
                <svg style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--gray-400);pointer-events:none;" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/></svg>
                <input wire:model.debounce.300ms="item_material_search" type="text" class="form-control" placeholder="Search material code or description…" autocomplete="off" style="padding-left:32px;" disabled>
                @if($showMatSuggest && count($materialSuggestions) > 0)
                <div style="position:absolute;top:calc(100% + 4px);left:0;right:0;background:#fff;border:1.5px solid var(--gray-200);border-radius:10px;box-shadow:0 8px 30px rgba(0,0,0,.1);z-index:200;overflow:hidden;max-height:260px;overflow-y:auto;">
                    @foreach($materialSuggestions as $ms)
                    <div wire:click="selectMaterial('{{ $ms['material_code'] }}')" style="padding:10px 14px;cursor:pointer;border-bottom:1px solid var(--gray-100);" onmouseover="this.style.background='#F8FAFC'" onmouseout="this.style.background=''">
                        <div style="font-weight:700;font-size:13px;color:var(--primary);">{{ $ms['material_code'] }}</div>
                        <div style="font-size:11px;color:var(--gray-400);">{{ $ms['description'] ?? '' }}@if(!empty($ms['brand'])) · {{ $ms['brand'] }}@endif</div>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
            @if($item_material_code)
            <div style="margin-top:6px;font-size:12px;color:var(--gray-500);font-style:italic;">{{ $item_description }}</div>
            @endif
            @error('item_material_code') <div class="form-error">{{ $message }}</div> @enderror
        </div>

        {{-- Qty / UOM / Storage --}}
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(90px,1fr));gap:10px;margin-bottom:14px;">
            <div>
                <label class="form-label" style="font-size:11px;">QUANTITY <span class="required-mark">*</span></label>
                <input wire:model.debounce.400ms="item_qty" type="number" step="0.001" min="0.001" class="form-control">
                @error('item_qty') <div class="form-error">{{ $message }}</div> @enderror
            </div>
            <div>
                <label class="form-label" style="font-size:11px;">UOM</label>
                <input type="text" value="{{ $item_uom }}" class="form-control" readonly style="background:var(--gray-50);color:var(--gray-500);cursor:not-allowed;">
            </div>
            <div>
                <label class="form-label" style="font-size:11px;">STORAGE LOC.</label>
                <input wire:model.defer="item_storage_loc" type="text" class="form-control" placeholder="{{ $storage_location ?: 'Default' }}">
            </div>
        </div>

        {{-- CONDITIONS PANEL (FIXED) --}}
        @php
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
        @endphp

        <div style="border:1px solid var(--gray-200);border-radius:10px;overflow:hidden;margin-bottom:14px;">
            <div wire:click="$toggle('showConditions')" style="background:var(--gray-50);padding:12px 14px;cursor:pointer;display:flex;justify-content:space-between;align-items:center;user-select:none;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <span style="font-size:12px;">📊</span>
                    <span style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--gray-500);">CONDITIONS</span>
                    @if($totalDiscPercent > 0)
                    <span style="font-size:10px;color:#92400E;background:#FFFBEB;padding:2px 8px;border-radius:12px;">
                        {{ $fmtPercent($totalDiscPercent) }}% off
                    </span>
                    @endif
                </div>
                <div style="display:flex;align-items:center;gap:12px;">
                    <div style="font-size:12px;color:var(--gray-600);">
                        Net: <strong style="color:#2563EB;">₱{{ number_format($finalTotal, 2) }}</strong>
                    </div>
                    <span style="font-size:14px;">{{ $showConditions ? '▼' : '▶' }}</span>
                </div>
            </div>
            
            @if($showConditions)
            <div style="padding:0 14px;">
                {{-- ZSLP --}}
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--gray-100);">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="background:#2563EB;color:#fff;font-size:9px;font-weight:700;padding:2px 6px;border-radius:4px;">ZSLP</span>
                        <span style="font-size:12px;color:var(--gray-600);">Original Price</span>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-weight:700;">₱{{ number_format($zslpValue ?: $unitPrice, 2) }}</div>
                        <div style="font-size:10px;color:var(--gray-400);">Total: ₱{{ number_format($subtotal, 2) }}</div>
                    </div>
                </div>

                @if($item_discount_record && $totalMaxDiscountAmount > 0)
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--gray-100);background:#FFFBEB;">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="background:#F59E0B;color:#fff;font-size:9px;font-weight:700;padding:2px 6px;border-radius:4px;">MAX</span>
                        <span style="font-size:12px;color:var(--gray-600);">Max Discount</span>
                    </div>
                    <div style="text-align:right;">
                        <div style="color:#DC2626;font-weight:700;">-₱{{ number_format($totalMaxDiscountAmount, 2) }}</div>
                        <div style="font-size:10px;color:var(--gray-400);">{{ number_format($maxDiscountPct * 100, 0) }}% of ZSLP</div>
                    </div>
                </div>
                @endif

                @if($item_discount_record && $totalFloorPrice > 0)
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--gray-100);background:#ECFDF5;">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="background:#10B981;color:#fff;font-size:9px;font-weight:700;padding:2px 6px;border-radius:4px;">FLOOR</span>
                        <span style="font-size:12px;color:var(--gray-600);">Minimum Price</span>
                    </div>
                    <div style="text-align:right;">
                        <div style="color:#059669;font-weight:700;">₱{{ number_format($totalFloorPrice, 2) }}</div>
                    </div>
                </div>
                @endif

                @if($item_material_code)
                <div style="padding:8px 0;border-bottom:1px solid var(--gray-100);font-size:11px;color:{{ $item_has_price_maintenance ? '#059669' : '#92400E' }};">
                    {{ $item_has_price_maintenance ? '✓ ZDS1-ZDS3 reflected from Product Price maintenance and can still be edited.' : '⚠ No Product Price maintenance found for this product/pillar. ZDS1-ZDS3 are manual input.' }}
                </div>
                @endif

                {{-- ZDS1 --}}
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--gray-100);">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="background:#F59E0B;color:#fff;font-size:9px;font-weight:700;padding:2px 6px;border-radius:4px;">ZDS1</span>
                        <span style="font-size:12px;color:var(--gray-600);">Customer Discount</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <input wire:model.debounce.400ms="item_zds1" type="number" step="1" min="0" max="100" class="form-control" style="width:70px;font-size:12px;padding:4px 8px;">
                        <span style="font-size:12px;">%</span>
                        <span style="color:#059669;font-size:12px;min-width:80px;text-align:right;">-₱{{ number_format($discountAmount1, 2) }}</span>
                    </div>
                </div>

                {{-- ZDS2 --}}
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--gray-100);">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="background:#8B5CF6;color:#fff;font-size:9px;font-weight:700;padding:2px 6px;border-radius:4px;">ZDS2</span>
                        <span style="font-size:12px;color:var(--gray-600);">Extra Discount</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <input wire:model.debounce.400ms="item_zds2" type="number" step="1" min="0" max="100" class="form-control" style="width:70px;font-size:12px;padding:4px 8px;">
                        <span style="font-size:12px;">%</span>
                        <span style="color:#059669;font-size:12px;min-width:80px;text-align:right;">-₱{{ number_format($discountAmount2, 2) }}</span>
                    </div>
                </div>

                {{-- ZDS3 --}}
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--gray-100);">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="background:#10B981;color:#fff;font-size:9px;font-weight:700;padding:2px 6px;border-radius:4px;">ZDS3</span>
                        <span style="font-size:12px;color:var(--gray-600);">Promo Discount</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <input wire:model.debounce.400ms="item_zds3" type="number" step="1" min="0" max="100" class="form-control" style="width:70px;font-size:12px;padding:4px 8px;">
                        <span style="font-size:12px;">%</span>
                        <span style="color:#059669;font-size:12px;min-width:80px;text-align:right;">-₱{{ number_format($discountAmount3, 2) }}</span>
                    </div>
                </div>

                {{-- ZLPM --}}
                <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--gray-100);{{ $zlpmExcess > 0 ? 'background:#FEF2F2;' : '' }}">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="background:#EC4899;color:#fff;font-size:9px;font-weight:700;padding:2px 6px;border-radius:4px;">ZLPM</span>
                        <span style="font-size:12px;color:var(--gray-600);">Fixed Discount</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="font-size:12px;">₱</span>
                        <input wire:model.debounce.400ms="item_zlpm" type="number" step="0.01" min="0" class="form-control" style="width:90px;font-size:12px;padding:4px 8px;">
                        <span style="font-size:11px;color:var(--gray-400);">/ {{ $item_uom ?: 'unit' }}</span>
                        <span style="color:#059669;font-size:12px;min-width:80px;text-align:right;">-₱{{ number_format($zlpmTotal, 2) }}</span>
                    </div>
                </div>

                {{-- Summary & Warnings --}}
                @if($item_discount_record)
                <div style="padding:12px 0;margin-top:8px;border-top:1px solid var(--gray-200);">
                    <div style="display:flex;justify-content:space-between;font-size:11px;margin-bottom:6px;">
                        <span>Total Discount:</span>
                        <span><strong style="color:#DC2626;">₱{{ number_format($totalDiscountAmount, 2) }}</strong> / ₱{{ number_format($totalMaxDiscountAmount, 2) }}</span>
                    </div>
                    @if($isBelowFloor)
                    <div style="background:#FEE2E2;color:#B91C1C;padding:8px;border-radius:6px;font-size:11px;font-weight:600;text-align:center;">
                        ⚠️ Price below floor (₱{{ number_format($totalFloorPrice, 2) }})
                    </div>
                    @elseif($zlpmExcess > 0)
                    <div style="background:#FEE2E2;color:#B91C1C;padding:8px;border-radius:6px;font-size:11px;font-weight:600;text-align:center;">
                        ⚠️ ZLPM exceeds remaining capacity by ₱{{ number_format($zlpmExcess, 2) }}
                    </div>
                    @else
                    <div style="color:#059669;font-size:10px;text-align:right;">
                        ✓ Remaining: ₱{{ number_format($remainingDiscountCapacity, 2) }}
                    </div>
                    @endif
                </div>
                @endif

                {{-- Final Net Price --}}
                <div style="background:{{ $isBelowFloor ? '#FEF2F2' : '#EFF6FF' }};margin:8px -14px -14px -14px;padding:14px;display:flex;justify-content:space-between;align-items:center;">
                    <div>
                        <div style="font-size:11px;font-weight:700;color:var(--gray-600);">Final Net Price</div>
                        <div style="font-size:10px;color:var(--gray-400);">{{ number_format($qty, 2) }} {{ $item_uom }}</div>
                    </div>
                    <div style="font-size:24px;font-weight:800;color:{{ $isBelowFloor ? '#DC2626' : '#2563EB' }};">₱{{ number_format($finalTotal, 2) }}</div>
                </div>
            </div>
            @endif
        </div>

        @error('items') <div class="form-error" style="margin-bottom:10px;">{{ $message }}</div> @enderror

        <div style="display:flex;gap:10px;">
            @if(!is_null($editingItemIndex))
                <button wire:click="cancelItemEdit" type="button" class="btn btn-outline" style="flex:1;">Cancel</button>
                <button wire:click="saveItem" wire:loading.attr="disabled" wire:target="saveItem" class="btn btn-primary" style="flex:2;">
                    <span wire:loading.remove wire:target="saveItem">✓ Apply Changes</span>
                    <span wire:loading wire:target="saveItem">Saving...</span>
                </button>
            @else
                <button wire:click="saveItem" wire:loading.attr="disabled" wire:target="saveItem" class="btn btn-primary" style="width:100%;">
                    <span wire:loading.remove wire:target="saveItem">+ Add Item</span>
                    <span wire:loading wire:target="saveItem">Adding...</span>
                </button>
            @endif
        </div>
    </div>

    {{-- RIGHT: Items List + Summary --}}
    <div>
        {{-- Items Table --}}
        <div class="card mb-4" style="padding:0;overflow:hidden;">
            <div style="padding:14px 16px;border-bottom:1px solid var(--gray-100);display:flex;justify-content:space-between;align-items:center;">
                <div style="font-weight:700;font-size:14px;">Sales Document Items</div>
                <div style="display:flex;align-items:center;gap:10px;">
                    <span style="font-size:11px;color:var(--gray-400);">Click a row to edit its conditions →</span>
                    <span style="background:var(--gray-100);color:var(--gray-500);padding:3px 10px;border-radius:999px;font-size:12px;font-weight:600;">{{ count($items) }} line(s)</span>
                </div>
            </div>
            @if(count($items) > 0)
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
                    @foreach($items as $i => $item)
                    <tr wire:click="selectItemForEdit({{ $i }})"
                        style="border-bottom:1px solid var(--gray-100);cursor:pointer;{{ $editingItemIndex === $i ? 'background:#EFF6FF;box-shadow:inset 3px 0 0 var(--primary);' : '' }}"
                        onmouseover="if({{ $editingItemIndex === $i ? 'false' : 'true' }}) this.style.background='#F8FAFC'"
                        onmouseout="if({{ $editingItemIndex === $i ? 'false' : 'true' }}) this.style.background=''">
                        <td style="padding:8px 10px;color:var(--gray-300);vertical-align:top;">{{ $item['item_number'] }}</td>
                        <td style="padding:8px 10px;vertical-align:top;">
                            <div style="font-weight:700;font-size:12px;color:var(--primary);">{{ $item['material_code'] }}</div>
                            <div style="font-size:10px;color:var(--gray-400);">{{ Str::limit($item['material_description'], 30) }}</div>
                            @if(($item['source'] ?? 'manual') === 'scrap_file')
                            <div style="font-size:9px;color:#92400E;background:#FFFBEB;display:inline-block;padding:1px 6px;border-radius:4px;margin-top:3px;">from scrap file · no maintenance</div>
                            @elseif(($item['source'] ?? 'manual') === 'maintenance')
                            <div style="font-size:9px;color:#059669;background:#ECFDF5;display:inline-block;padding:1px 6px;border-radius:4px;margin-top:3px;">maintenance-priced</div>
                            @endif
                        </td>
                        <td style="padding:8px 10px;text-align:right;font-weight:600;vertical-align:top;">
                            {{ number_format($item['quantity'], $item['quantity'] == floor($item['quantity']) ? 0 : 3) }} {{ $item['unit_of_measure'] }}
                        </td>
                        <td style="padding:8px 10px;text-align:right;vertical-align:top;">₱{{ number_format($item['unit_price'],2) }}</td>
                        <td style="padding:8px 10px;vertical-align:top;">
                            <div style="display:flex;align-items:center;justify-content:center;gap:6px;flex-wrap:wrap;font-size:10px;">
                                <span style="background:#FFFBEB;color:#92400E;border-radius:4px;padding:2px 6px;font-weight:600;">D1 {{ $fmtPercent($item['zds1'] ?? 0) }}%</span>
                                <span style="background:#F5F3FF;color:#6D28D9;border-radius:4px;padding:2px 6px;font-weight:600;">D2 {{ $fmtPercent($item['zds2'] ?? 0) }}%</span>
                                <span style="background:#ECFDF5;color:#047857;border-radius:4px;padding:2px 6px;font-weight:600;">D3 {{ $fmtPercent($item['zds3'] ?? 0) }}%</span>
                                <span style="background:#FDF2F8;color:#BE185D;border-radius:4px;padding:2px 6px;font-weight:600;">ZLPM ₱{{ number_format($item['zlpm'] ?? 0, 2) }}</span>
                            </div>
                        </td>
                        <td style="padding:8px 10px;text-align:right;vertical-align:top;">₱{{ number_format($item['net_price'],2) }}</td>
                        <td style="padding:8px 10px;text-align:right;font-weight:700;color:var(--primary);vertical-align:top;">₱{{ number_format($item['total_amount'],2) }}</td>
                        <td style="padding:8px 10px;vertical-align:top;white-space:nowrap;">
                            @if(!empty($item['scrap_metadata']))
                            <button wire:click.stop="toggleScrapDetails({{ $i }})" title="View uploaded SAP row" style="background:none;border:1px solid var(--gray-200);border-radius:6px;cursor:pointer;color:var(--gray-500);font-size:11px;padding:2px 6px;margin-right:4px;">
                                {{ in_array($i, $expandedScrapRows) ? '▲ SAP' : '▼ SAP' }}
                            </button>
                            @endif
                            <button wire:click.stop="removeItem({{ $i }})" style="background:none;border:none;cursor:pointer;color:#EF4444;font-size:16px;">✕</button>
                        </td>
                    </tr>
                    @if(!empty($item['scrap_metadata']) && in_array($i, $expandedScrapRows))
                    <tr style="background:#F8FAFC;">
                        <td></td>
                        <td colspan="7" style="padding:10px 14px 16px;">
                            <div style="font-size:10px;font-weight:800;color:var(--gray-500);text-transform:uppercase;letter-spacing:.6px;margin-bottom:8px;">
                                📄 SAP Scrap Details (MB51 Export — Row {{ $i + 1 }})
                            </div>
                            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:8px 14px;background:#fff;border:1px solid var(--gray-200);border-radius:8px;padding:12px;">
                                @foreach($item['scrap_metadata'] as $col => $val)
                                <div>
                                    <div style="font-size:9px;color:var(--gray-400);text-transform:uppercase;letter-spacing:.4px;">{{ $col }}</div>
                                    <div style="font-size:12px;color:var(--gray-700);font-weight:600;word-break:break-word;">{{ $val === null || $val === '' ? '—' : $val }}</div>
                                </div>
                                @endforeach
                            </div>
                        </td>
                    </tr>
                    @endif
                    @endforeach
                    </tbody>
                    <tfoot>
                        <tr style="background:var(--gray-50);border-top:2px solid var(--gray-200);">
                            <td colspan="6" style="padding:10px 10px;font-weight:700;text-align:right;">Grand Total:</td>
                            <td style="padding:10px 10px;font-weight:800;color:var(--primary);font-size:16px;">₱{{ number_format($totalAmount, 2) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @else
            <div style="min-height:112px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:28px 36px;color:var(--gray-300);">
                <svg width="40" height="40" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display:block;flex:none;margin:0 0 10px;opacity:.4;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                <div>No items added yet. Search for a material and click <strong>Add Item</strong>, or upload a SAP Scrap file above.</div>
            </div>
            @endif
        </div>

        {{-- Document Summary --}}
        <div class="card mb-4">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                <div style="font-weight:700;font-size:14px;">Document Summary</div>
                <span style="background:#EFF6FF;color:#1E40AF;padding:3px 8px;border-radius:4px;font-size:11px;font-weight:700;">{{ $order_type }}</span>
            </div>
            <div style="background:#EFF6FF;border:1px solid #BFDBFE;border-radius:8px;padding:12px;margin-bottom:12px;">
                <div style="font-size:11px;font-weight:700;margin-bottom:8px;">📋 Document Numbers</div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                    <div>
                        <div style="font-size:10px;color:#6B7280;">SO #</div>
                        <div style="font-size:13px;font-weight:800;color:#1E3A8A;">{{ $preview_so_number ?: 'Will be generated' }}</div>
                    </div>
                    <div>
                        <div style="font-size:10px;color:#6B7280;">DO #</div>
                        <div style="font-size:13px;font-weight:800;color:#1E3A8A;">{{ $preview_do_number ?: 'Will be generated' }}</div>
                    </div>
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;font-size:12px;">
                <div><span style="color:var(--gray-400);">Sales Org:</span> <strong>{{ $sales_organization }}</strong></div>
                <div><span style="color:var(--gray-400);">Pillar:</span> <strong>{{ $pillar }}</strong></div>
                <div><span style="color:var(--gray-400);">Sold-To:</span> <strong>{{ Str::limit($sold_to_name ?: $sold_to, 20) }}</strong></div>
                <div><span style="color:var(--gray-400);">Storage:</span> <strong>{{ $storage_location }}</strong></div>
            </div>
            <div style="margin-top:8px;padding:6px 10px;background:#D1FAE5;border-radius:6px;font-size:11px;font-weight:600;color:#065F46;display:flex;align-items:center;gap:6px;">
                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                Status: <strong>BOOKED</strong>
            </div>
        </div>

        {{-- Actions --}}
        <div style="display:flex;gap:10px;">
            <button wire:click="backToHeader" wire:loading.attr="disabled" class="btn btn-outline">← Back</button>
            <button wire:click="createSalesDocument" wire:loading.attr="disabled" class="btn btn-primary" style="flex:1;" {{ count($items) === 0 ? 'disabled' : '' }}>
                {{ $workflowMode === 'replacement' ? 'Create Replacement' : 'Create Sales Document' }} →
            </button>
        </div>
    </div>
</div>
@endif
@endif

{{-- ══ REPLACEMENT STEP 3: DETAILS & REVIEW ═════════════════════ --}}
@if($workflowMode === 'replacement' && $step === 3)
@php
    $reviewItems = collect($items)->filter(fn ($item) => (bool) ($item['selected'] ?? false) && (float) ($item['quantity'] ?? 0) > 0);
@endphp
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
                @foreach($chargingDepartments as $department)
                    <option value="{{ $department->id }}">{{ $department->charging_department }}</option>
                @endforeach
            </select>
            <div class="rx-field-help">This department will appear on the POA.</div>
            @error('replacementChargingDepartmentId') <div class="form-error">{{ $message }}</div> @enderror
        </div>

        <div class="form-group">
            <label class="form-label">Pullout Reason <span class="required-mark">*</span></label>
            <select wire:model.defer="replacementPullOutReasonId" class="form-control">
                <option value="">Select why the original item is being pulled out...</option>
                @foreach($pullOutReasons as $reason)
                    <option value="{{ $reason->id }}">{{ $reason->pull_out_reason_code }} - {{ $reason->description }}</option>
                @endforeach
            </select>
            @error('replacementPullOutReasonId') <div class="form-error">{{ $message }}</div> @enderror
        </div>

        <div class="form-group">
            <label class="form-label">Overall Remarks <span class="rx-optional">Optional</span></label>
            <textarea wire:model.defer="replacementNotes" class="form-control" rows="4" placeholder="Add instructions or context for this replacement..."></textarea>
            @error('replacementNotes') <div class="form-error">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="card rx-card">
        <div class="rx-section-head">
            <div><div class="rx-title">Review Before Creating</div><div class="rx-hint">Confirm the customer, documents, and quantities below.</div></div>
            <span class="rx-count">{{ $reviewItems->count() }} item(s)</span>
        </div>

        <div class="rx-review-summary">
            <div><span>Original SO / DO</span><strong>{{ $originalBookingSummary['so_number'] ?? '—' }} / {{ $originalBookingSummary['do_number'] ?? '—' }}</strong></div>
            <div><span>New SO / DO</span><strong>{{ $preview_so_number ?: 'Will be generated' }} / {{ $preview_do_number ?: 'Will be generated' }}</strong></div>
            <div><span>Customer</span><strong>{{ $sold_to_name ?: $sold_to }}</strong><small>{{ $ship_to_name ?: $sold_to_name }}</small></div>
            <div><span>Documents created</span><strong>Replacement SO/DO + POA</strong><small>Status will be Booked</small></div>
        </div>

        <div class="rx-table-wrap">
            <table class="rx-table rx-review-table">
                <thead><tr><th>Material</th><th>Requested</th><th>SAP Scrap</th><th>Remarks</th></tr></thead>
                <tbody>
                    @foreach($reviewItems as $item)
                    <tr>
                        <td><strong class="rx-material-code">{{ $item['material_code'] }}</strong><small class="rx-material-name">{{ $item['material_description'] }}</small></td>
                        <td><strong>{{ number_format((float) $item['quantity'], 3) }} {{ $item['unit_of_measure'] }}</strong></td>
                        <td><span class="rx-qty-status is-ok">✓ {{ number_format((float) ($item['scrap_available_quantity'] ?? 0), 3) }} {{ $item['unit_of_measure'] }}</span></td>
                        <td>{{ $item['remarks'] ?: '—' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @error('items') <div class="form-error" style="margin-top:10px;">{{ $message }}</div> @enderror
        @error('scrapFile') <div class="form-error" style="margin-top:10px;">{{ $message }}</div> @enderror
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
@endif

@endif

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

