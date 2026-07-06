<div>

{{-- ══ SUCCESS SCREEN ══════════════════════════════════════════════════════════ --}}
@if($created && $createdBookingId)
<div style="text-align:center;padding:48px 24px;background:#fff;border-radius:14px;border:1px solid #BBF7D0;box-shadow:0 4px 20px rgba(0,0,0,.06);">
    <div style="width:64px;height:64px;background:#DCFCE7;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
        <svg width="30" height="30" fill="none" stroke="#16A34A" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
    </div>
    <div style="font-size:22px;font-weight:800;color:#166534;margin-bottom:6px;">Sales Document Created</div>
    <p style="color:var(--gray-500);font-size:14px;margin-bottom:28px;max-width:420px;margin-left:auto;margin-right:auto;line-height:1.6;">The sales document has been successfully booked. You can print the DR or go back to all bookings.</p>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
        <a href="{{ route('picklists.print.booking', $createdBookingId) }}" target="_blank" style="background:#F59E0B;color:#111;border:none;padding:10px 20px;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:6px;">
            🖨 Print DR
        </a>
        <a href="{{ route('bookings.index') }}" class="btn btn-primary">View All Bookings</a>
        <button wire:click="createAnother" wire:loading.attr="disabled" wire:target="createAnother" class="btn btn-outline">
            <span wire:loading.remove wire:target="createAnother">Create Another</span>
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
        <h1 style="font-size:20px;font-weight:800;color:var(--gray-800);">Create Sales Document</h1>
        <p style="color:var(--gray-400);font-size:13px;margin-top:2px;">{{ $step === 1 ? 'Step 1 · Order Type & Organizational Data' : 'Step 2 · Item Data & Conditions' }}</p>
    </div>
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
</div>

{{-- ══ STEP 1 ═════════════════════════════════════════════════════ --}}
@if($step === 1)
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:20px;align-items:start;">

    {{-- Order Type + Org Data --}}
    <div class="card">
        <div class="card-header">
            <div class="card-title">Order Type</div>
        </div>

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

        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;">
            @foreach(['XFRO' => 'Full Rebate Orders*', 'XFRR' => 'Full Rebate Returns', 'XFRW' => 'Web Star Order'] as $code => $label)
            <label style="display:flex;align-items:center;gap:8px;padding:10px 14px;border:2px solid {{ $order_type === $code ? 'var(--primary)' : 'var(--gray-200)' }};border-radius:8px;cursor:pointer;background:{{ $order_type === $code ? '#EFF6FF' : '#fff' }};transition:all .15s;">
                <input wire:model="order_type" type="radio" value="{{ $code }}" style="accent-color:var(--primary);">
                <div>
                    <div style="font-size:13px;font-weight:700;color:var(--primary);">{{ $code }}</div>
                    <div style="font-size:11px;color:var(--gray-500);">{{ $label }}</div>
                </div>
            </label>
            @endforeach
        </div>

        <div style="background:var(--gray-50);border:1px solid var(--gray-200);border-radius:8px;padding:14px;">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--gray-400);margin-bottom:10px;">Organizational Data</div>
            <div class="grid-2" style="gap:10px;">
                <div>
                    <label class="form-label" style="font-size:11px;">Sales Organization *</label>
                    <input wire:model.defer="sales_organization" type="text" class="form-control" placeholder="e.g. 1XXX">
                    @error('sales_organization') <div class="form-error">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="form-label" style="font-size:11px;">Pillar *</label>
                    <select wire:model.defer="pillar" class="form-control">
                        @foreach($availablePillars as $p)
                        <option value="{{ $p['number'] }}">{{ $p['name'] }}</option>
                        @endforeach
                    </select>
                    <div style="font-size:10px;color:var(--gray-400);margin-top:3px;">Drives which Product Price / Discount maintenance record is used for pricing — including SAP Scrap uploads.</div>
                </div>
                <div>
                    <label class="form-label" style="font-size:11px;">Division</label>
                    <input wire:model.defer="division" type="text" class="form-control" placeholder="00">
                </div>
                <div>
                    <label class="form-label" style="font-size:11px;">Sales Office</label>
                    <input wire:model.defer="sales_office" type="text" class="form-control" placeholder="Optional">
                </div>
            </div>
        </div>
    </div>

    {{-- Customer Data --}}
    <div class="card">
        <div class="card-header">
            <div class="card-title">Customer Data</div>
            <span class="badge badge-primary">Sold-to / Ship-to</span>
        </div>

        <div class="form-group">
            <label class="form-label">Sold-To Party *</label>
            <div style="position:relative;">
                <svg style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--gray-400);pointer-events:none;" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/></svg>
                <input wire:model.debounce.300ms="sold_to_search" type="text" class="form-control" placeholder="Search Sold-To name or BP code…" autocomplete="off" style="padding-left:32px;">

                @if($showCustSuggest && count($customerSuggestions) > 0)
                <div style="position:absolute;top:calc(100% + 4px);left:0;right:0;background:#fff;border:1.5px solid var(--gray-200);border-radius:10px;box-shadow:0 8px 30px rgba(0,0,0,.1);z-index:200;overflow:hidden;max-height:260px;overflow-y:auto;">
                    @foreach($customerSuggestions as $cs)
                    <div wire:click="selectCustomer({{ $cs['id'] }})" style="padding:10px 14px;cursor:pointer;border-bottom:1px solid var(--gray-100);" onmouseover="this.style.background='#F8FAFC'" onmouseout="this.style.background=''">
                        <div style="font-weight:700;font-size:13px;color:var(--primary);">{{ $cs['name'] }}</div>
                        <div style="font-size:11px;color:var(--gray-400);">BP: {{ $cs['bp_code'] }} · {{ $cs['city'] }} · Pillar {{ $cs['pillar'] }}</div>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>

            @if($sold_to_name)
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

            <div style="position:relative;">
                <svg style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--gray-400);pointer-events:none;" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/></svg>
                <input wire:model.debounce.300ms="ship_to_search"
                    type="text"
                    class="form-control"
                    placeholder="Auto-filled from Sold-To, or search another Ship-To…"
                    autocomplete="off"
                    style="padding-left:32px;">

                @if($showShipToSuggest && count($shipToSuggestions) > 0)
                <div class="ux-suggest-menu">
                    @foreach($shipToSuggestions as $ship)
                    <div wire:click="selectShipTo({{ $ship['id'] }})" class="ux-suggest-item">
                        <div class="ux-suggest-title">{{ $ship['name'] }}</div>
                        <div class="ux-suggest-meta">BP: {{ $ship['bp_code'] }} • {{ $ship['address'] ?? 'No address' }}</div>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>

            @if($ship_to_name)
            <div style="margin-top:8px;padding:10px 12px;background:#F8FAFC;border:1px solid var(--gray-200);border-radius:8px;">
                <div style="font-weight:700;font-size:13px;color:var(--gray-800);">{{ $ship_to_region }}</div>
                <div style="font-size:11px;color:var(--gray-500);">BP Code: {{ $ship_to }}</div>
            </div>
            @endif
        </div>

        @if($sold_to_name || $ship_to_name)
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
                <input wire:model.defer="customer_reference" type="text" class="form-control" placeholder="PO number">
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">Reference Date</label>
                <input wire:model.defer="customer_reference_date" type="date" class="form-control">
            </div>
        </div>

        <div class="form-group" style="margin-top:10px;">
            <label class="form-label">Storage Location *</label>
            <input wire:model.defer="storage_location" type="text" class="form-control" placeholder="e.g. 1001">
            @error('storage_location') <div class="form-error">{{ $message }}</div> @enderror
        </div>

        <div class="form-group">
            <label class="form-label">Notes</label>
            <textarea wire:model.defer="notes" class="form-control" rows="2" placeholder="Special instructions…" style="resize:vertical;"></textarea>
        </div>

        <button wire:click="proceedToItems" wire:loading.attr="disabled" wire:target="proceedToItems" class="btn btn-primary" style="width:100%;margin-top:12px;">
            <span wire:loading.remove wire:target="proceedToItems">
                Continue to Item Data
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
    </div>
</div>
@endif

{{-- ══ STEP 2 ═══════════════════════════════════════════════════ --}}
@if($step === 2)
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
        <div style="border:1px dashed var(--gray-300);border-radius:10px;padding:14px;background:var(--gray-50);margin-bottom:16px;">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--gray-500);margin-bottom:10px;">
                📂 Upload SAP Scrap <span style="font-weight:400;color:var(--gray-400);">(optional · MB51 export)</span>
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
        @endif

        {{-- Material Search --}}
        <div class="form-group">
            <label class="form-label">MATERIAL *</label>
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
                <label class="form-label" style="font-size:11px;">QUANTITY *</label>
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
                            <th style="padding:8px 10px;width:50px;"></th>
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
                        <td style="padding:8px 10px;vertical-align:top;">
                            <button wire:click.stop="removeItem({{ $i }})" style="background:none;border:none;cursor:pointer;color:#EF4444;font-size:16px;">✕</button>
                        </td>
                    </tr>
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
            <div style="text-align:center;padding:36px;color:var(--gray-300);">
                <svg width="40" height="40" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="margin:0 auto 10px;opacity:.4;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                No items added yet. Search for a material and click <strong>Add Item</strong>, or upload a SAP Scrap file above.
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
                Create Sales Document →
            </button>
        </div>
    </div>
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
</style>

<script>
    document.addEventListener('open-print-dr', function(event) {
        window.open(event.detail.url, '_blank');
    });
</script>