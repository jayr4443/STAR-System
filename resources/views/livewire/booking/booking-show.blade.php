<div class="booking-ux">

{{-- Flash messages --}}
@if(session('success'))
<div class="alert alert-success" style="margin-bottom:16px;">
    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
    {{ session('success') }}
</div>
@endif
@if(session('error'))
<div class="alert alert-error" style="margin-bottom:16px;">{{ session('error') }}</div>
@endif
@if(session('info'))
<div class="alert alert-info" style="margin-bottom:16px;">{{ session('info') }}</div>
@endif

{{-- Page Header --}}
@php
    $uxStatus = $statusColors[$booking->status] ?? ['bg' => '#F1F5F9', 'color' => '#475569'];
@endphp

<div class="booking-hero">
    <div class="booking-hero-main">
        <a href="{{ route('bookings.index') }}" class="ux-back-link" wire:navigate>
            ← Back to Bookings
        </a>

        <div class="booking-title-row">
            <div>
                <div class="eyebrow">Booking Details</div>
                <!-- <h1>{{ $booking->so_number }}</h1> -->
            </div>

            <!-- <span class="ux-status-pill" style="background:{{ $uxStatus['bg'] }}; color:{{ $uxStatus['color'] }};">
                {{ str_replace('_', ' ', $booking->status) }}
            </span> -->
        </div>

        <!-- <div class="booking-hero-meta">
            <span>DO: <strong>{{ $booking->do_number ?? 'Pending' }}</strong></span>
            <span>Customer: <strong>{{ $booking->sold_to_name ?? $booking->sold_to ?? '—' }}</strong></span>
            <span>Pillar: <strong>{{ match($booking->pillar) { 'gentrade_20'=>'Gen. Trade (20)', 'new_market_10'=>'NM Consign (10)', 'new_market_70'=>'New Market (70)', default=>$booking->pillar } }}</strong></span>
        </div> -->
    </div>

    <div class="booking-actions">
        @if($canEdit && !$editMode)
        <button wire:click="openEdit" class="btn btn-primary ux-action-main">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            Edit Booking
        </button>
        @endif

        @if(!$editMode)
        <a href="{{ route('picklists.print.booking', $booking->id) }}" target="_blank" class="btn btn-outline">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            Print SO
        </a>
        @endif

        @if($canDeleteDO && !$editMode)
        <button wire:click="confirmDeleteDO" class="btn ux-danger-soft">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            Delete DO
        </button>
        @endif

        @if($editMode)
        <button wire:click="cancelEdit" class="btn btn-outline">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            Cancel
        </button>
        @endif
    </div>
</div>
{{-- ── AI Booking Analyser ── --}}
<div style="margin-top:20px;">
    @livewire('a-i.ai-booking-analyser', ['bookingId' => $booking->id], key('ai-analyse-'.$booking->id))
</div>

{{-- ══ TAB NAVIGATION ══ --}}
<div style="display:flex; gap:4px; margin-bottom:0; border-bottom:2px solid var(--gray-200); margin-bottom:20px;">
    <button wire:click="switchTab('details')"
        style="padding:10px 20px; font-size:13px; font-weight:{{ $activeTab==='details' ? '700' : '500' }};
               color:{{ $activeTab==='details' ? 'var(--primary)' : 'var(--gray-400)' }};
               border:none; background:none; cursor:pointer;
               border-bottom:{{ $activeTab==='details' ? '2px solid var(--primary)' : '2px solid transparent' }};
               margin-bottom:-2px; transition:all .15s;">
        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="vertical-align:middle;margin-right:5px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        Details
    </button>
    <button wire:click="switchTab('audit')"
        style="padding:10px 20px; font-size:13px; font-weight:{{ $activeTab==='audit' ? '700' : '500' }};
               color:{{ $activeTab==='audit' ? 'var(--primary)' : 'var(--gray-400)' }};
               border:none; background:none; cursor:pointer;
               border-bottom:{{ $activeTab==='audit' ? '2px solid var(--primary)' : '2px solid transparent' }};
               margin-bottom:-2px; transition:all .15s;">
        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="vertical-align:middle;margin-right:5px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
        Audit Trail
    </button>
</div>

@if($activeTab === 'audit')
{{-- ══ AUDIT TRAIL PANEL ══ --}}
<div class="card" style="padding:24px; margin-bottom:20px;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
        <div>
            <div style="font-weight:700; font-size:15px; color:var(--gray-800);">Audit Trail</div>
            <div style="font-size:12px; color:var(--gray-400); margin-top:2px;">All actions recorded for {{ $booking->so_number }}</div>
        </div>
        <button wire:click="loadAuditLogs" style="background:var(--gray-100); border:none; padding:6px 14px; border-radius:6px; font-size:12px; cursor:pointer; color:var(--gray-600);">
            ↻ Refresh
        </button>
    </div>

    @if($auditLogs->isEmpty())
    <div style="text-align:center; padding:48px 24px; color:var(--gray-300);">
        <svg width="40" height="40" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="margin:0 auto 12px; opacity:.4;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
        <div style="font-size:13px;">No audit entries yet.</div>
    </div>
    @else
    <div style="position:relative;">
        {{-- Timeline line --}}
        <div style="position:absolute; left:16px; top:0; bottom:0; width:2px; background:var(--gray-200); z-index:0;"></div>

        @foreach($auditLogs as $log)
        <div style="position:relative; display:flex; gap:16px; padding:0 0 20px 0; z-index:1;">
            {{-- Dot --}}
            <div style="flex-shrink:0; width:34px; height:34px; border-radius:50%; background:{{ $log->badge_bg }}; border:2px solid {{ $log->badge_color }}; display:flex; align-items:center; justify-content:center; z-index:1;">
                @if(str_contains($log->action, 'create'))
                    <svg width="14" height="14" fill="none" stroke="{{ $log->badge_color }}" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                @elseif(str_contains($log->action, 'edit'))
                    <svg width="14" height="14" fill="none" stroke="{{ $log->badge_color }}" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                @elseif(str_contains($log->action, 'delete') || str_contains($log->action, 'cancel'))
                    <svg width="14" height="14" fill="none" stroke="{{ $log->badge_color }}" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                @elseif(str_contains($log->action, 'view'))
                    <svg width="14" height="14" fill="none" stroke="{{ $log->badge_color }}" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                @else
                    <svg width="14" height="14" fill="none" stroke="{{ $log->badge_color }}" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                @endif
            </div>

            {{-- Content --}}
            <div style="flex:1; background:var(--gray-50); border:1px solid var(--gray-200); border-radius:8px; padding:12px 14px;">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:6px; margin-bottom:6px;">
                    <div style="display:flex; align-items:center; gap:8px;">
                        <span style="background:{{ $log->badge_bg }}; color:{{ $log->badge_color }}; font-size:10px; font-weight:700; padding:2px 8px; border-radius:20px; text-transform:uppercase; letter-spacing:.5px;">
                            {{ $log->label }}
                        </span>
                        <span style="font-size:12px; font-weight:600; color:var(--gray-700);">{{ $log->performed_by_name }}</span>
                    </div>
                    <div style="font-size:11px; color:var(--gray-400);">{{ $log->created_at }}</div>
                </div>
                @if($log->description)
                <div style="font-size:12px; color:var(--gray-600); margin-bottom:4px;">{{ $log->description }}</div>
                @endif
                @if($log->remarks)
                <div style="font-size:11px; background:#FFFBEB; border:1px solid #FDE68A; padding:6px 10px; border-radius:4px; color:#92400E; margin-top:6px;">
                    <strong>Remarks:</strong> {{ $log->remarks }}
                </div>
                @endif
                @if($log->ip_address)
                <div style="font-size:10px; color:var(--gray-300); margin-top:4px;">IP: {{ $log->ip_address }}</div>
                @endif
            </div>
        </div>
        @endforeach
    </div>
    @endif
</div>
@endif

@if($activeTab === 'details')
{{-- Booking Info Card --}}
<div class="card" style="padding:24px; margin-bottom:20px;">
    <div class="booking-summary-grid">
        <div class="ux-summary-card">
            <div class="ux-summary-label">Sales Order</div>
            <div class="ux-summary-value mono">{{ $booking->so_number }}</div>
            <div class="ux-summary-help">Created {{ $booking->created_at ? $booking->created_at->format('M d, Y h:i A') : '—' }}</div>
        </div>

        <div class="ux-summary-card">
            <div class="ux-summary-label">Delivery Order</div>
            <div class="ux-summary-value mono">{{ $booking->do_number ?? '—' }}</div>
            <div class="ux-summary-help">
                @if(!$booking->do_number && $booking->status === 'booked')
                    Pending picklist
                @else
                    Current DO reference
                @endif
            </div>
        </div>

        <div class="ux-summary-card">
            <div class="ux-summary-label">Status</div>
            @php $sc = $statusColors[$booking->status] ?? ['bg' => '#F1F5F9', 'color' => '#475569']; @endphp
            <div>
                <span class="ux-status-pill" style="background:{{ $sc['bg'] }}; color:{{ $sc['color'] }};">
                    {{ str_replace('_', ' ', $booking->status) }}
                </span>
            </div>
            <div class="ux-summary-help">Booking workflow state</div>
        </div>

        <div class="ux-summary-card customer-card">
            <div class="ux-summary-label">Customer</div>

            <div class="customer-grid">
                {{-- Sold To --}}
                <div class="customer-block">
                    <div class="customer-title">Sold To</div>
                    <div class="customer-name">
                        {{ $booking->sold_to_name ?? $booking->customer?->name ?? '—' }}
                    </div>
                    <div class="customer-meta">
                        <strong>BP:</strong> {{ $booking->sold_to ?? $booking->customer?->bp_code ?? '—' }}
                    </div>
                    <div class="customer-region">
                        📍 {{ $viewSoldToRegion ?: 'No region available.' }}
                    </div>
                    <div class="customer-address">
                        {{ $viewSoldToAddress ?: 'No address available.' }}
                    </div>
                </div>

                {{-- Ship To --}}
                <div class="customer-block">
                    <div class="customer-title">
                        Ship To
                        @if(($booking->ship_to ?? '') && ($booking->sold_to ?? '') && (string)$booking->ship_to === (string)$booking->sold_to)
                            <span class="ux-mini-badge">Same as Sold-To</span>
                        @else
                            <span class="ux-mini-badge">Linked Sold-To</span>
                        @endif
                    </div>
                    <div class="customer-name">
                        {{ $booking->ship_to_name ?? $booking->sold_to_name ?? $booking->customer?->name ?? '—' }}
                    </div>
                    <div class="customer-meta">
                        <strong>BP:</strong> {{ $booking->ship_to ?? $booking->sold_to ?? $booking->customer?->bp_code ?? '—' }}
                    </div>

                    <div class="customer-region">
                        📍 {{ $viewShipToRegion ?: 'No region available.' }}
                    </div>
                    <div class="customer-address">
                        {{ $viewShipToAddress ?: $viewSoldToAddress ?: 'No address available.' }}
                    </div>
                </div>
            </div>
        </div>

        <div class="ux-summary-card">
            <div class="ux-summary-label">Pillar</div>
            <div class="ux-summary-value">{{ match($booking->pillar) { 'gentrade_20'=>'Gen. Trade (20)', 'new_market_10'=>'NM Consign (10)', 'new_market_70'=>'New Market (70)', default=>$booking->pillar } }}</div>
            <div class="ux-summary-help">Pricing and discount group</div>
        </div>

        <div class="ux-summary-card">
            <div class="ux-summary-label">Storage Location</div>
            <div class="ux-summary-value">{{ $booking->storage_location ?? '—' }}</div>
            <div class="ux-summary-help">Created by {{ $booking->creator?->name ?? '—' }}</div>
        </div>

        @if($booking->customer_reference || $booking->notes)
        <div class="ux-summary-card notes-card">
            <div class="ux-summary-label">Reference / Notes</div>
            <div class="ux-summary-value">{{ $booking->customer_reference ?? '—' }}</div>
            <div class="ux-summary-help">{{ $booking->notes ?? 'No notes added.' }}</div>
        </div>
        @endif
    </div>

{{-- ══ VIEW MODE ══ --}}
    @if(!$editMode)
    <div style="font-weight:700; margin-bottom:12px;">Items ({{ $booking->items->count() }})</div>
    <div style="overflow-x:auto; border:1px solid var(--gray-100); border-radius:8px;">
        <table style="width:100%; border-collapse:collapse; font-size:12px; min-width:800px;">
            <thead>
                <tr style="background:var(--gray-50); border-bottom:1px solid var(--gray-200);">
                    <th style="padding:10px; text-align:left;">#</th>
                    <th style="padding:10px; text-align:left;">Material Code</th>
                    <th style="padding:10px; text-align:left;">Description</th>
                    <th style="padding:10px; text-align:right;">Qty</th>
                    <th style="padding:10px; text-align:left;">UoM</th>
                    <th style="padding:10px; text-align:right;">Unit Price</th>
                    <th style="padding:10px; text-align:right;">ZDS1</th>
                    <th style="padding:10px; text-align:right;">ZDS2</th>
                    <th style="padding:10px; text-align:right;">ZDS3</th>
                    <th style="padding:10px; text-align:right;">ZLPM</th>
                    <th style="padding:10px; text-align:right;">Net Price</th>
                    <th style="padding:10px; text-align:right;">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($booking->items as $item)
                <tr style="border-bottom:1px solid var(--gray-100);" wire:key="item-{{ $item->id }}">
                    <td style="padding:10px; color:var(--gray-400);">{{ $item->item_number ?? $loop->iteration }}</td>
                    <td style="padding:10px; font-family:monospace; font-size:11px;">{{ $item->material_code }}</td>
                    <td style="padding:10px; font-size:11px;">{{ $item->material_description ?? '—' }}</td>
                    <td style="padding:10px; text-align:right;">{{ $this->formatQty($item->quantity) }}</td>
                    <td style="padding:10px;">{{ $item->unit_of_measure ?? 'PC' }}</td>
                    <td style="padding:10px; text-align:right;">₱{{ number_format($item->unit_price ?? 0, 2) }}</td>
                    <td style="padding:10px; text-align:right; color:{{ ($item->discount_zds1??0)>0 ? '#DC2626' : 'var(--gray-300)' }};">
                        {{ ($item->discount_zds1??0) > 0 ? $this->formatPercent($item->discount_zds1).'%' : '—' }}
                    </td>
                    <td style="padding:10px; text-align:right; color:{{ ($item->discount_zds2??0)>0 ? '#DC2626' : 'var(--gray-300)' }};">
                        {{ ($item->discount_zds2??0) > 0 ? $this->formatPercent($item->discount_zds2).'%' : '—' }}
                    </td>
                    <td style="padding:10px; text-align:right; color:{{ ($item->discount_zds3??0)>0 ? '#DC2626' : 'var(--gray-300)' }};">
                        {{ ($item->discount_zds3??0) > 0 ? $this->formatPercent($item->discount_zds3).'%' : '—' }}
                    </td>
                    <td style="padding:10px; text-align:right; color:{{ ($item->discount_zlpm??0)>0 ? '#7C3AED' : 'var(--gray-300)' }};">
                        {{ ($item->discount_zlpm??0) > 0 ? '₱'.number_format($item->discount_zlpm,2) : '—' }}
                    </td>
                    <td style="padding:10px; text-align:right;">₱{{ number_format($item->net_price ?? 0, 2) }}</td>
                    <td style="padding:10px; text-align:right; font-weight:700;">₱{{ number_format($item->total_amount ?? 0, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:var(--gray-50); border-top:2px solid var(--gray-200);">
                    <td colspan="11" style="padding:12px; text-align:right; font-weight:700;">Grand Total:</td>
                    <td style="padding:12px; text-align:right; font-weight:800; color:var(--primary);">₱{{ number_format($booking->items->sum('total_amount'), 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
    @endif

    {{-- ══ EDIT MODE ══ --}}
    @if($editMode)
    <div style="background:#EFF6FF; border:1px solid #BFDBFE; border-radius:8px; padding:12px 16px; margin-bottom:20px; font-size:13px; color:#1E40AF; display:flex; align-items:center; gap:8px;">
        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>

        @if($booking->do_number)
            <span>
                <strong>Edit Mode</strong> — DO still exists. You can only update booking details. Items cannot be edited and DO will not be regenerated.
            </span>
        @else
            <span>
                <strong>Edit Mode</strong> — DO was deleted. You can edit items, and a new DO will be generated when saving changes.
            </span>
        @endif
    </div>

    {{-- Header editable fields --}}
    <div class="ux-edit-panel">
        <div class="ux-section-heading">
            <div>
                <div class="ux-section-kicker">Step 1</div>
                <div class="ux-section-title">Customer & Booking Details</div>
            </div>
            <div class="ux-section-note">Search customer, confirm pillar, ship-to, and notes.</div>
        </div>

        <div class="ux-edit-grid">
            <div class="form-group ux-customer-lookup">
                <label class="form-label">Sold To Customer</label>

                <div class="ux-input-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="15" height="15"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/></svg>
                    <input wire:model.debounce.300ms="editSoldToSearch"
                        type="text"
                        class="form-control"
                        placeholder="Search customer name or BP code..."
                        autocomplete="off">
                </div>

                @if($editShowCustSuggest && count($editCustomerSuggestions) > 0)
                <div class="ux-suggest-menu">
                    @foreach($editCustomerSuggestions as $cs)
                    <div wire:click="selectEditCustomer({{ $cs['id'] }})" class="ux-suggest-item">
                        <div class="ux-suggest-title">{{ $cs['name'] }}</div>
                        <div class="ux-suggest-meta">
                            <span>{{ $cs['bp_code'] }}</span>
                            <span>{{ $cs['city'] ?? '—' }}</span>
                            <span>Pillar {{ $cs['pillar'] }}</span>
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif

                <div class="ux-field-help">Selecting a customer can update Sold To, Ship To, and Pillar automatically.</div>
            </div>

            <div class="form-group">
                <label class="form-label">Pillar</label>
                <select wire:model.defer="editPillar" class="form-control">
                    <option value="">Select pillar</option>
                    @foreach($availablePillars as $p)
                        <option value="{{ $p['key'] }}">
                            {{ $p['name'] }} ({{ $p['number'] }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group ux-shipto-lookup">
                <label class="form-label">Ship To Customer</label>
                <div class="ux-input-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="15" height="15"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/></svg>
                    <input wire:model.debounce.300ms="editShipToSearch"
                        type="text"
                        class="form-control"
                        placeholder="Search linked Ship-To name or BP code..."
                        autocomplete="off">
                </div>

                @if($editShowShipToSuggest && count($editShipToSuggestions) > 0)
                <div class="ux-suggest-menu">
                    @foreach($editShipToSuggestions as $ship)
                    <div wire:click="selectEditShipTo({{ $ship['id'] }})" class="ux-suggest-item">
                        <div class="ux-suggest-title">{{ $ship['name'] }}</div>
                        <div class="ux-suggest-meta">
                            <span>{{ $ship['bp_code'] }}</span>
                            <span>{{ $ship['address'] ?? '—' }}</span>
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif

                <div class="ux-field-help">
                    @if($editShipToRelation === 'same')
                        Same as Sold-To.
                    @elseif($editShipToRelation === 'linked')
                        Linked Ship-To from Sold-To BP mapping.
                    @elseif($editShipToRelation === 'different')
                        Manually selected Ship-To.
                    @else
                        Select a Sold-To to auto-fill Ship-To.
                    @endif
                </div>
            </div>

            <div class="form-group ux-notes-field">
                <label class="form-label">Notes</label>
                <input wire:model.defer="editNotes" type="text" class="form-control" placeholder="Add booking notes or remarks...">
            </div>

            <div class="ux-address-panel">
                <div class="ux-address-box">
                    <div class="ux-address-label">Sold-To Address</div>
                    <div class="ux-address-name">{{ $editSoldToName ?: '—' }}</div>
                    <div class="ux-address-meta">BP: {{ $editSoldTo ?: '—' }}</div>
                    <div class="ux-address-region">
                        <!-- 📍 {{ $editSoldToRegion ?: 'No region available.' }} -->
                    </div>
                    <div class="ux-address-text">{{ $editSoldToAddress ?: 'No address available.' }}</div>
                </div>
                <div class="ux-address-box">
                    <div class="ux-address-label">Ship-To Address</div>
                    <div class="ux-address-name">{{ $editShipToName ?: '—' }}</div>
                    <div class="ux-address-meta">BP: {{ $editShipTo ?: '—' }}</div>
                    <div class="ux-address-region">
                        <!-- 📍 {{ $editShipToRegion ?: 'No region available.' }} -->
                    </div>
                    <div class="ux-address-text">{{ $editShipToAddress ?: 'No address available.' }}</div>
                </div>
            </div>
        </div>
    </div>

@if($booking->do_number)

    <div style="background:#FFF7ED; border:1px solid #FDBA74; border-radius:8px; padding:14px 16px; margin-bottom:20px; font-size:13px; color:#9A3412;">
        🔒 Items are locked because the DO still exists. Delete the DO first if you need to edit or add items.
    </div>

    @else

    {{-- Existing items table --}}
    <div style="font-weight:700; font-size:13px; margin-bottom:8px; color:var(--gray-700);">
        Items ({{ count($editItems) }})
        <span style="font-size:11px; color:var(--gray-400); font-weight:400; margin-left:8px;">— change any field and the net price updates instantly</span>
    </div>
    @error('editItems') <div class="form-error" style="margin-bottom:10px;">{{ $message }}</div> @enderror

    <div style="overflow-x:auto; border:1px solid var(--gray-200); border-radius:8px; margin-bottom:20px;">
        <table style="width:100%; border-collapse:collapse; font-size:12px; min-width:1100px;">
            <thead>
                <tr style="background:var(--gray-50); border-bottom:1px solid var(--gray-200);">
                    <th style="padding:9px 10px; text-align:left; font-size:10px; color:var(--gray-500); font-weight:700; text-transform:uppercase; letter-spacing:.4px;">#</th>
                    <th style="padding:9px 10px; text-align:left; font-size:10px; color:var(--gray-500); font-weight:700; text-transform:uppercase; letter-spacing:.4px;">MATERIAL</th>
                    <th style="padding:9px 10px; text-align:left; font-size:10px; color:var(--gray-500); font-weight:700; text-transform:uppercase; letter-spacing:.4px;">DESCRIPTION</th>
                    <th style="padding:9px 10px; text-align:right; font-size:10px; color:var(--gray-500); font-weight:700; text-transform:uppercase; letter-spacing:.4px;">QTY</th>
                    <th style="padding:9px 10px; text-align:left; font-size:10px; color:var(--gray-500); font-weight:700; text-transform:uppercase; letter-spacing:.4px;">UOM</th>
                    <th style="padding:9px 10px; text-align:right; font-size:10px; color:var(--gray-500); font-weight:700; text-transform:uppercase; letter-spacing:.4px;">UNIT PRICE</th>
                    <th style="padding:9px 10px; text-align:right; font-size:10px; color:#DC2626; font-weight:700; text-transform:uppercase; letter-spacing:.4px;">ZDS1%</th>
                    <th style="padding:9px 10px; text-align:right; font-size:10px; color:#DC2626; font-weight:700; text-transform:uppercase; letter-spacing:.4px;">ZDS2%</th>
                    <th style="padding:9px 10px; text-align:right; font-size:10px; color:#DC2626; font-weight:700; text-transform:uppercase; letter-spacing:.4px;">ZDS3%</th>
                    <th style="padding:9px 10px; text-align:right; font-size:10px; color:#7C3AED; font-weight:700; text-transform:uppercase; letter-spacing:.4px;">ZLPM ₱</th>
                    <th style="padding:9px 10px; text-align:right; font-size:10px; color:var(--gray-500); font-weight:700; text-transform:uppercase; letter-spacing:.4px;">NET PRICE</th>
                    <th style="padding:9px 10px; text-align:right; font-size:10px; color:var(--gray-500); font-weight:700; text-transform:uppercase; letter-spacing:.4px;">TOTAL</th>
                    <th style="padding:9px 10px; width:40px;"></th>
                </tr>
            </thead>
            <tbody>
                @foreach($editItems as $idx => $row)
                @php
                    $rowQty   = (float)($row['quantity'] ?? 0);
                    $rowPrice = (float)($row['unit_price'] ?? 0);
                    $rowSub   = $rowQty * $rowPrice;
                    $rowZds1  = (float)($row['discount_zds1'] ?? 0);
                    $rowZds2  = (float)($row['discount_zds2'] ?? 0);
                    $rowZds3  = (float)($row['discount_zds3'] ?? 0);
                    $rowZlpm  = (float)($row['discount_zlpm'] ?? 0);
                    $rowTotalDisc = $rowZds1 + $rowZds2 + $rowZds3;
                    $rowMaxDisc  = (float)($row['max_discount_pct'] ?? 0);
                    $overMaxDisc = $rowMaxDisc > 0 && $rowTotalDisc > $rowMaxDisc;
                @endphp
                <tr style="border-top:1px solid var(--gray-100); {{ $overMaxDisc ? 'background:#FFF1F2;' : '' }}" wire:key="edit-item-{{ $idx }}">
                    <td style="padding:8px 10px; color:var(--gray-400); font-size:11px;">{{ $idx + 1 }}</td>

                    {{-- Material Code with inline suggestion --}}
                    <td style="padding:6px 8px; position:relative;">
                        <input wire:model.defer="editItems.{{ $idx }}.material_code"
                            wire:change="updateEditItem({{ $idx }}, 'material_code', $event.target.value)"
                            wire:keyup="searchRowMaterial({{ $idx }}, $event.target.value)"
                            type="text"
                            class="form-control"
                            style="font-size:11px; padding:5px 7px; width:115px; font-family:monospace;"
                            placeholder="Code">
                        @if(!empty($showRowSuggestions[$idx]) && !empty($rowSuggestions[$idx]))
                        <div style="position:absolute; top:100%; left:0; z-index:300; background:#fff; border:1px solid var(--gray-200); border-radius:6px; box-shadow:0 4px 12px rgba(0,0,0,.12); max-height:200px; overflow-y:auto; min-width:260px;">
                            @foreach($rowSuggestions[$idx] as $rs)
                            <div wire:click="selectRowMaterial({{ $idx }}, '{{ $rs['material_code'] }}')"
                                 style="padding:8px 12px; cursor:pointer; border-bottom:1px solid var(--gray-50);"
                                 onmouseover="this.style.background='#F8FAFC'" onmouseout="this.style.background=''">
                                <div style="font-weight:700; font-size:12px; font-family:monospace; color:var(--primary);">{{ $rs['material_code'] }}</div>
                                <div style="font-size:10px; color:var(--gray-500);">{{ $rs['material_description'] }} · {{ $rs['unit_of_measure'] }}</div>
                            </div>
                            @endforeach
                        </div>
                        @endif
                    </td>

                    <td style="padding:6px 8px;">
                        <input wire:model.defer="editItems.{{ $idx }}.material_description"
                            type="text"
                            class="form-control"
                            style="font-size:11px; padding:5px 7px; min-width:150px;"
                            placeholder="Description">
                    </td>

                    {{-- QTY — debounce so recalc fires automatically on change --}}
                    <td style="padding:6px 8px;">
                        <input wire:model.defer="editItems.{{ $idx }}.quantity"
                            wire:change="updateEditItem({{ $idx }}, 'quantity', $event.target.value)"
                            type="number" min="0.001" step="any"
                            class="form-control"
                            style="font-size:11px; padding:5px 7px; width:72px; text-align:right;">
                    </td>

                    <td style="padding:6px 8px;">
                        <input wire:model.defer="editItems.{{ $idx }}.unit_of_measure"
                            type="text"
                            class="form-control"
                            style="font-size:11px; padding:5px 7px; width:50px;">
                    </td>

                    {{-- Unit Price --}}
                    <td style="padding:6px 8px;">
                        <input wire:model.defer="editItems.{{ $idx }}.unit_price"
                            wire:change="updateEditItem({{ $idx }}, 'unit_price', $event.target.value)"
                            type="number" min="0" step="0.01"
                            class="form-control"
                            style="font-size:11px; padding:5px 7px; width:95px; text-align:right;">
                    </td>

                    {{-- ZDS1 --}}
                    <td style="padding:6px 8px;">
                        <input wire:change="updateEditItem({{ $idx }}, 'discount_zds1', $event.target.value)"
                               value="{{ $this->formatPercent($row['discount_zds1'] ?? 0) }}" type="number" min="0" max="100" step="1"
                               class="form-control" style="font-size:11px; padding:5px 7px; width:62px; text-align:right; color:#DC2626;">
                    </td>
                    {{-- ZDS2 --}}
                    <td style="padding:6px 8px;">
                        <input wire:change="updateEditItem({{ $idx }}, 'discount_zds2', $event.target.value)"
                               value="{{ $this->formatPercent($row['discount_zds2'] ?? 0) }}" type="number" min="0" max="100" step="1"
                               class="form-control" style="font-size:11px; padding:5px 7px; width:62px; text-align:right; color:#DC2626;">
                    </td>
                    {{-- ZDS3 --}}
                    <td style="padding:6px 8px;">
                        <input wire:change="updateEditItem({{ $idx }}, 'discount_zds3', $event.target.value)"
                               value="{{ $this->formatPercent($row['discount_zds3'] ?? 0) }}" type="number" min="0" max="100" step="1"
                               class="form-control" style="font-size:11px; padding:5px 7px; width:62px; text-align:right; color:#DC2626;">
                    </td>
                    {{-- ZLPM per unit --}}
                    <td style="padding:6px 8px;">
                        <input wire:change="updateEditItem({{ $idx }}, 'discount_zlpm', $event.target.value)"
                               value="{{ $row['discount_zlpm'] }}" type="number" min="0" step="0.01"
                               class="form-control" style="font-size:11px; padding:5px 7px; width:78px; text-align:right; color:#7C3AED;">
                    </td>

                    {{-- Computed net & total (read-only, reactive) --}}
                    <td style="padding:8px 10px; text-align:right; font-family:monospace; font-size:12px; white-space:nowrap; color:#2563EB;">
                        ₱{{ number_format($row['net_price'], 2) }}
                    </td>
                    <td style="padding:8px 10px; text-align:right; font-weight:700; font-size:12px; white-space:nowrap;">
                        ₱{{ number_format($row['total_amount'], 2) }}
                        @if($overMaxDisc)
                        <div style="font-size:9px; color:#DC2626; font-weight:700;">⚠ >{{ $rowMaxDisc }}% max</div>
                        @endif
                    </td>

                    <td style="padding:6px 8px; text-align:center;">
                        <button wire:click="removeEditItem({{ $idx }})"
                                style="background:#FEE2E2; border:none; color:#DC2626; border-radius:5px; padding:4px 8px; cursor:pointer; font-size:11px; font-weight:700; line-height:1;">✕</button>
                    </td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:var(--gray-50); border-top:2px solid var(--gray-200);">
                    <td colspan="11" style="padding:10px 10px; text-align:right; font-weight:700; font-size:13px;">Grand Total:</td>
                    <td style="padding:10px; text-align:right; font-weight:800; color:var(--primary); font-size:13px; white-space:nowrap;">
                        ₱{{ number_format(collect($editItems)->sum('total_amount'), 2) }}
                    </td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    {{-- ══ ADD NEW ITEM PANEL (identical UX to CreateSalesDocument) ══ --}}
    <div class="card ux-add-item-card">
        <div class="ux-section-heading" style="margin-bottom:16px;">
            <div>
                <div class="ux-section-kicker">Step 2</div>
                <div class="ux-section-title">Add New Item</div>
            </div>
        </div>
        <div style="font-weight:700; font-size:14px; margin-bottom:16px; color:var(--gray-800); display:flex; align-items:center; gap:8px;">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Add New Item
        </div>

        {{-- Row 1: material search + qty --}}
        <div style="display:grid; grid-template-columns:1fr 160px; gap:14px; margin-bottom:14px;">
            <div class="form-group" style="position:relative; margin:0;">
                <label class="form-label" style="font-size:11px;">MATERIAL *</label>
                <div style="position:relative;">
                    <svg style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--gray-400);pointer-events:none;" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/></svg>
                    <input wire:model.debounce.300ms="edit_material_search"
                           type="text" class="form-control"
                           placeholder="Search material code or description..."
                           autocomplete="off" style="padding-left:32px; font-size:13px;">
                </div>
                @if($edit_show_mat_suggest && count($edit_mat_suggestions) > 0)
                <div style="position:absolute;top:100%;left:0;right:0;background:#fff;border:1px solid var(--gray-200);border-radius:8px;box-shadow:0 4px 16px rgba(0,0,0,.12);z-index:200;max-height:260px;overflow-y:auto;margin-top:2px;">
                    @foreach($edit_mat_suggestions as $ms)
                    <div wire:click="selectEditMaterial('{{ $ms['material_code'] }}')"
                         style="padding:10px 14px; cursor:pointer; border-bottom:1px solid var(--gray-100);"
                         onmouseover="this.style.background='#F8FAFC'" onmouseout="this.style.background=''">
                        <div style="font-weight:700; font-size:12px; color:var(--primary); font-family:monospace;">{{ $ms['material_code'] }}</div>
                        <div style="font-size:11px; color:var(--gray-500);">{{ $ms['description'] }} · {{ $ms['uom'] }}</div>
                    </div>
                    @endforeach
                </div>
                @endif
                @error('edit_material_code') <div class="form-error" style="font-size:11px;">{{ $message }}</div> @enderror
            </div>

            <div class="form-group" style="margin:0;">
                <label class="form-label" style="font-size:11px;">QUANTITY *</label>
                <input wire:model.debounce.400ms="edit_qty" type="number" min="0.001" step="any"
                       class="form-control" style="font-size:13px;">
                @error('edit_qty') <div class="form-error" style="font-size:11px;">{{ $message }}</div> @enderror
            </div>
        </div>

        {{-- Row 2: UOM + unit price --}}
        <div style="display:grid; grid-template-columns:100px 1fr; gap:14px; margin-bottom:14px;">
            <div class="form-group" style="margin:0;">
                <label class="form-label" style="font-size:11px;">UOM</label>
                <input wire:model.defer="edit_uom" type="text" class="form-control" readonly style="font-size:13px;background:var(--gray-50); color:var(--gray-500);">
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label" style="font-size:11px;">UNIT PRICE *</label>
                <input wire:model.debounce.400ms="edit_unit_price" type="number" min="0" step="0.01"
                       class="form-control" style="font-size:13px;">
                @if($edit_cbk_price > 0)
                <div style="font-size:10px; color:var(--gray-400); margin-top:4px;">CBK List Price: ₱{{ number_format($edit_cbk_price, 2) }}</div>
                @endif
                @error('edit_unit_price') <div class="form-error" style="font-size:11px;">{{ $message }}</div> @enderror
            </div>
        </div>

        {{-- Discount info banner --}}
        @if($edit_discount_record)
        <div style="background:#FFFBEB; border:1px solid #FDE68A; border-radius:6px; padding:9px 12px; margin-bottom:14px; font-size:12px; display:flex; gap:16px; flex-wrap:wrap; align-items:center;">
            <span>📊 <strong>Discount:</strong></span>
            <span>Max <strong>{{ $this->formatMaxPercent($edit_discount_record['max_value_pct'] ?? 0) }}%</strong></span>
            <span>ZSLP <strong>₱{{ number_format($edit_discount_record['zslp'], 2) }}</strong></span>
            @if($edit_discount_record['brand'] ?? null)
            <span>Brand: <strong>{{ $edit_discount_record['brand'] }}</strong></span>
            @endif
        </div>
        @endif

        {{-- CONDITIONS PANEL (collapsible, identical to CreateSalesDocument) --}}
        @php
            $addQty       = max(0, (float)($edit_qty ?: 0));
            $addPrice     = (float)($edit_unit_price ?: 0);
            $addZds1      = (float)($edit_zds1 ?: 0);
            $addZds2      = (float)($edit_zds2 ?: 0);
            $addZds3      = (float)($edit_zds3 ?: 0);
            $addZlpm      = (float)($edit_zlpm ?: 0);
            $addSub       = $addPrice * $addQty;
            $addAfterZ1   = $addSub * (1 - $addZds1/100);
            $addAfterZ2   = $addAfterZ1 * (1 - $addZds2/100);
            $addAfterZ3   = $addAfterZ2 * (1 - $addZds3/100);
            $addZlpmTot   = $addZlpm * $addQty;
            $addFinal     = max(0, $addAfterZ3 - $addZlpmTot);
            $addDiscAmt1  = $addSub - $addAfterZ1;
            $addDiscAmt2  = $addAfterZ1 - $addAfterZ2;
            $addDiscAmt3  = $addAfterZ2 - $addAfterZ3;
            $addTotalDiscPct = $addSub > 0 ? round((1 - $addFinal / $addSub) * 100, 1) : 0;

            $addMaxPct = 0; $addZslpVal = 0;
            if($edit_discount_record) {
                $addMaxPct  = (float)($edit_discount_record['max_value_pct'] ?? 0);
                $addZslpVal = (float)($edit_discount_record['zslp'] ?? 0);
            }
            // max_value_pct is normalized by the component to decimal form: 0.20 = 20%.
            $addMaxDiscAmt  = $addZslpVal * $addMaxPct * $addQty;
            $addFloorTotal  = ($addZslpVal > 0 && $addMaxPct > 0) ? ($addZslpVal - $addZslpVal * $addMaxPct) * $addQty : 0;
            $addBelowFloor  = $addFloorTotal > 0 && $addFinal < $addFloorTotal;
            $addZlpmExcess  = max(0, $addZlpmTot - max(0, $addMaxDiscAmt - $addDiscAmt1 - $addDiscAmt2 - $addDiscAmt3));
        @endphp

        <div style="border:1px solid var(--gray-200); border-radius:10px; overflow:hidden; margin-bottom:14px;">
            <div wire:click="$toggle('edit_show_conditions')"
                 style="background:var(--gray-50); padding:11px 14px; cursor:pointer; display:flex; justify-content:space-between; align-items:center; user-select:none;">
                <div style="display:flex; align-items:center; gap:10px;">
                    <span style="font-size:12px;">📊</span>
                    <span style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.6px; color:var(--gray-500);">CONDITIONS (ZDS1 / ZDS2 / ZDS3 / ZLPM)</span>
                    @if($addTotalDiscPct > 0)
                    <span style="font-size:10px; color:#92400E; background:#FFFBEB; padding:2px 8px; border-radius:12px;">{{ $this->formatPercent($addTotalDiscPct) }}% off</span>
                    @endif
                </div>
                <div style="display:flex; align-items:center; gap:12px;">
                    <div style="font-size:12px; color:var(--gray-600);">
                        Net: <strong style="color:#2563EB;">₱{{ number_format($addFinal, 2) }}</strong>
                    </div>
                    <span style="font-size:13px;">{{ $edit_show_conditions ? '▼' : '▶' }}</span>
                </div>
            </div>

            @if($edit_show_conditions)
            <div style="padding:0 14px;">
                {{-- ZSLP row --}}
                <div style="display:flex; justify-content:space-between; align-items:center; padding:10px 0; border-bottom:1px solid var(--gray-100);">
                    <div style="display:flex; align-items:center; gap:8px;">
                        <span style="background:#2563EB; color:#fff; font-size:9px; font-weight:700; padding:2px 6px; border-radius:4px;">ZSLP</span>
                        <span style="font-size:12px; color:var(--gray-600);">Original Price</span>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-weight:700;">₱{{ number_format($addZslpVal ?: $addPrice, 2) }}</div>
                        <div style="font-size:10px; color:var(--gray-400);">Subtotal: ₱{{ number_format($addSub, 2) }}</div>
                    </div>
                </div>

                {{-- ZDS1 --}}
                <div style="display:flex; justify-content:space-between; align-items:center; padding:10px 0; border-bottom:1px solid var(--gray-100);">
                    <div style="display:flex; align-items:center; gap:8px;">
                        <span style="background:#F59E0B; color:#fff; font-size:9px; font-weight:700; padding:2px 6px; border-radius:4px;">ZDS1</span>
                        <span style="font-size:12px; color:var(--gray-600);">Customer Discount</span>
                    </div>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <input wire:model.debounce.400ms="edit_zds1" type="number" step="1" min="0" max="100"
                               class="form-control" style="width:70px; font-size:12px; padding:4px 8px;">
                        <span style="font-size:12px;">%</span>
                        <span style="color:#059669; font-size:12px; min-width:80px; text-align:right;">-₱{{ number_format($addDiscAmt1, 2) }}</span>
                    </div>
                </div>

                {{-- ZDS2 --}}
                <div style="display:flex; justify-content:space-between; align-items:center; padding:10px 0; border-bottom:1px solid var(--gray-100);">
                    <div style="display:flex; align-items:center; gap:8px;">
                        <span style="background:#8B5CF6; color:#fff; font-size:9px; font-weight:700; padding:2px 6px; border-radius:4px;">ZDS2</span>
                        <span style="font-size:12px; color:var(--gray-600);">Extra Discount</span>
                    </div>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <input wire:model.debounce.400ms="edit_zds2" type="number" step="1" min="0" max="100"
                               class="form-control" style="width:70px; font-size:12px; padding:4px 8px;">
                        <span style="font-size:12px;">%</span>
                        <span style="color:#059669; font-size:12px; min-width:80px; text-align:right;">-₱{{ number_format($addDiscAmt2, 2) }}</span>
                    </div>
                </div>

                {{-- ZDS3 --}}
                <div style="display:flex; justify-content:space-between; align-items:center; padding:10px 0; border-bottom:1px solid var(--gray-100);">
                    <div style="display:flex; align-items:center; gap:8px;">
                        <span style="background:#10B981; color:#fff; font-size:9px; font-weight:700; padding:2px 6px; border-radius:4px;">ZDS3</span>
                        <span style="font-size:12px; color:var(--gray-600);">Promo Discount</span>
                    </div>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <input wire:model.debounce.400ms="edit_zds3" type="number" step="1" min="0" max="100"
                               class="form-control" style="width:70px; font-size:12px; padding:4px 8px;">
                        <span style="font-size:12px;">%</span>
                        <span style="color:#059669; font-size:12px; min-width:80px; text-align:right;">-₱{{ number_format($addDiscAmt3, 2) }}</span>
                    </div>
                </div>

                {{-- ZLPM --}}
                <div style="display:flex; justify-content:space-between; align-items:center; padding:10px 0; border-bottom:1px solid var(--gray-100); {{ $addZlpmExcess > 0 ? 'background:#FEF2F2;' : '' }}">
                    <div style="display:flex; align-items:center; gap:8px;">
                        <span style="background:#EC4899; color:#fff; font-size:9px; font-weight:700; padding:2px 6px; border-radius:4px;">ZLPM</span>
                        <span style="font-size:12px; color:var(--gray-600);">Fixed Discount (₱/unit)</span>
                    </div>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <span style="font-size:12px;">₱</span>
                        <input wire:model.debounce.400ms="edit_zlpm" type="number" step="0.01" min="0"
                               class="form-control" style="width:90px; font-size:12px; padding:4px 8px;">
                        <span style="font-size:11px; color:var(--gray-400);">/ {{ $edit_uom ?: 'unit' }}</span>
                        @if($addZlpmExcess > 0)
                        <span style="color:#DC2626; font-size:11px; font-weight:600;">⚠ Exceeds max</span>
                        @else
                        <span style="color:#059669; font-size:12px; min-width:80px; text-align:right;">-₱{{ number_format($addZlpmTot, 2) }}</span>
                        @endif
                    </div>
                </div>

                {{-- Final net price --}}
                <div style="background:{{ $addBelowFloor ? '#FEF2F2' : '#EFF6FF' }}; margin:0 -14px; padding:14px; display:flex; justify-content:space-between; align-items:center;">
                    <div>
                        <div style="font-size:11px; font-weight:700; color:var(--gray-600);">Final Net Price</div>
                        <div style="font-size:10px; color:var(--gray-400);">{{ $this->formatQty($addQty) }} {{ $edit_uom }}</div>
                        @if($addBelowFloor)
                        <div style="font-size:11px; color:#DC2626; font-weight:600; margin-top:4px;">⚠ Below floor ₱{{ number_format($addFloorTotal, 2) }}</div>
                        @endif
                    </div>
                    <div style="font-size:26px; font-weight:800; color:{{ $addBelowFloor ? '#DC2626' : '#2563EB' }};">
                        ₱{{ number_format($addFinal, 2) }}
                    </div>
                </div>
            </div>
            @endif
        </div>

        @error('edit_material_code') <div class="form-error" style="margin-bottom:10px;">{{ $message }}</div> @enderror

        <button wire:click="addEditItem" wire:loading.attr="disabled" wire:target="addEditItem"
                class="btn btn-primary" style="width:100%; padding:12px; font-size:14px; justify-content:center;">
            <span wire:loading.remove wire:target="addEditItem">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16" style="margin-right:6px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                + Add Item to List
            </span>
            <span wire:loading wire:target="addEditItem">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="animation:spin 1s linear infinite;margin-right:6px;"><circle cx="12" cy="12" r="10" stroke-opacity=".25"/><path d="M12 2a10 10 0 0 1 10 10"/></svg>
                Adding...
            </span>
        </button>
    </div>
    @endif

    {{-- Save / Cancel --}}
    <div class="ux-save-bar">
        <div>
            <div class="ux-save-label">Ready to save?</div>
            <div class="ux-save-help">
                @if($booking->do_number)
                    Only booking details will be updated. Items remain locked.
                @else
                    Items and booking details will be updated.
                @endif
            </div>
        </div>

        <div class="ux-save-total">
            @if(!$booking->do_number)
                <span>Total</span>
                <strong>₱{{ number_format(collect($editItems)->sum('total_amount'), 2) }}</strong>
            @endif
        </div>

        <div class="ux-save-actions">
            <button wire:click="cancelEdit" class="btn btn-outline">
                Cancel
            </button>
            <button wire:click="saveEdit" wire:loading.attr="disabled" wire:target="saveEdit"
                    class="btn btn-primary">
                <span wire:loading.remove wire:target="saveEdit">
                    Save Changes
                </span>
                <span wire:loading wire:target="saveEdit">
                    Saving...
                </span>
            </button>
        </div>
    </div>
    @endif
</div>
@endif {{-- end $activeTab === 'details' --}}

{{-- ══ DELETE DO MODAL ══ --}}
@if($showDeleteDOModal)
<div style="position:fixed;inset:0;z-index:500;display:flex;align-items:center;justify-content:center;padding:20px;">
    <div style="position:absolute;inset:0;background:rgba(0,0,0,.5);" wire:click="closeDeleteDOModal"></div>
    <div style="position:relative;background:#fff;border-radius:12px;width:100%;max-width:440px;box-shadow:0 20px 60px rgba(0,0,0,.2);padding:24px;">
        <div style="display:flex; align-items:center; gap:12px; margin-bottom:16px;">
            <div style="width:44px; height:44px; background:#FFF3CD; border-radius:50%; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                <svg width="22" height="22" fill="none" stroke="#F59E0B" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </div>
            <div>
                <div style="font-size:16px; font-weight:800; color:var(--gray-800);">Delete DO Only</div>
                <div style="font-size:12px; color:var(--gray-500); margin-top:2px;">Removes DO &amp; picklist. Booking resets to <strong>Booked</strong> so Sales Admin can edit items.</div>
            </div>
        </div>
        <div style="background:#FFFBEB; border:1px solid #FDE68A; border-radius:8px; padding:12px; margin-bottom:16px; font-size:13px;">
            <div style="font-weight:700;">{{ $booking->so_number }}</div>
            <div style="color:var(--gray-600); margin-top:2px;">DO: {{ $booking->do_number ?? '—' }}</div>
            <div style="color:var(--gray-500); font-size:12px;">Sold To: {{ $booking->sold_to_name ?? $booking->sold_to }}</div>
        </div>
        <div style="background:#EFF6FF; border:1px solid #BFDBFE; border-radius:8px; padding:10px 12px; margin-bottom:16px; font-size:12px; color:#1E40AF;">
            ℹ️ A new DO will be auto-assigned when a new picklist is created after editing.
        </div>
        <div class="form-group">
            <label class="form-label">Remarks / Reason <span style="color:#DC2626;">*</span></label>
            <textarea wire:model.defer="deleteDORemarks" class="form-control" rows="3" placeholder="Enter reason for deleting DO..."></textarea>
            @error('deleteDORemarks') <div class="form-error">{{ $message }}</div> @enderror
        </div>
        <div style="display:flex; gap:10px; margin-top:4px;">
            <button wire:click="closeDeleteDOModal" class="btn btn-outline" style="flex:1;">Cancel</button>
            <button wire:click="deleteDO" wire:loading.attr="disabled" wire:target="deleteDO"
                    class="btn" style="flex:1; background:#F59E0B; color:#111; font-weight:700; border:none; justify-content:center;">
                <span wire:loading.remove wire:target="deleteDO">Delete DO</span>
                <span wire:loading wire:target="deleteDO">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="animation:spin 1s linear infinite;"><circle cx="12" cy="12" r="10" stroke-opacity=".25"/><path d="M12 2a10 10 0 0 1 10 10"/></svg>
                </span>
            </button>
        </div>
    </div>
</div>
@endif

</div>

<style>
@keyframes spin { to { transform: rotate(360deg); } }
input[type="number"] { -moz-appearance: textfield; }
input[type="number"]::-webkit-inner-spin-button,
input[type="number"]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }

.booking-ux {
    --ux-card-border: #E5E7EB;
    --ux-soft: #F8FAFC;
    --ux-ink: #111827;
    --ux-muted: #64748B;
    --ux-shadow: 0 14px 40px rgba(15,23,42,.08);
}

.booking-hero {
    display:flex;
    justify-content:space-between;
    gap:18px;
    padding:22px;
    margin-bottom:20px;
    border:1px solid var(--ux-card-border);
    border-radius:18px;
    background:linear-gradient(135deg, #FFFFFF 0%, #F8FAFC 100%);
    box-shadow:var(--ux-shadow);
}

.booking-hero-main { min-width:0; flex:1; }
.ux-back-link {
    display:inline-flex;
    margin-bottom:10px;
    color:var(--gray-500);
    font-size:12px;
    font-weight:700;
    text-decoration:none;
}
.booking-title-row {
    display:flex;
    align-items:center;
    gap:12px;
    flex-wrap:wrap;
}
.eyebrow {
    color:var(--gray-400);
    font-size:11px;
    text-transform:uppercase;
    letter-spacing:.08em;
    font-weight:800;
}
.booking-title-row h1 {
    margin:2px 0 0;
    font-size:24px;
    font-weight:900;
    color:var(--ux-ink);
    font-family:monospace;
}
.booking-hero-meta {
    display:flex;
    gap:10px;
    flex-wrap:wrap;
    margin-top:12px;
    color:var(--ux-muted);
    font-size:12px;
}
.booking-hero-meta span {
    background:#fff;
    border:1px solid var(--ux-card-border);
    border-radius:999px;
    padding:6px 10px;
}
.booking-actions {
    display:flex;
    align-items:flex-start;
    justify-content:flex-end;
    gap:8px;
    flex-wrap:wrap;
}
.ux-danger-soft {
    background:#FFF7ED;
    color:#9A3412;
    border:1px solid #FDBA74;
}
.ux-action-main { box-shadow:0 10px 24px rgba(37,99,235,.18); }

.ux-status-pill {
    display:inline-flex;
    align-items:center;
    width:max-content;
    border-radius:999px;
    padding:5px 11px;
    font-size:11px;
    font-weight:800;
    text-transform:capitalize;
}

.booking-summary-grid {
    display:grid;
    grid-template-columns:repeat(3, minmax(0, 1fr));
    gap:14px;
    margin-bottom:24px;
}
.ux-summary-card {
    border:1px solid var(--ux-card-border);
    border-radius:16px;
    padding:16px;
    background:#fff;
    box-shadow:0 8px 24px rgba(15,23,42,.04);
    min-height:92px;
}
.customer-card { grid-column:span 2; }
.notes-card { grid-column:span 3; }
.ux-summary-label {
    font-size:10px;
    text-transform:uppercase;
    letter-spacing:.08em;
    color:var(--gray-400);
    font-weight:900;
    margin-bottom:8px;
}
.ux-summary-value {
    font-size:14px;
    color:var(--ux-ink);
    font-weight:800;
    line-height:1.35;
}
.ux-summary-value.mono { font-family:monospace; }
.ux-summary-help {
    margin-top:6px;
    color:var(--ux-muted);
    font-size:11px;
    line-height:1.4;
}

.ux-edit-panel {
    background:#fff;
    border:1px solid var(--ux-card-border);
    border-radius:16px;
    padding:18px;
    margin-bottom:18px;
    box-shadow:0 8px 24px rgba(15,23,42,.04);
}
.ux-section-heading {
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:12px;
}
.ux-section-kicker {
    font-size:10px;
    color:var(--primary);
    text-transform:uppercase;
    letter-spacing:.08em;
    font-weight:900;
}
.ux-section-title {
    font-size:15px;
    font-weight:900;
    color:var(--ux-ink);
}
.ux-section-note {
    color:var(--ux-muted);
    font-size:12px;
    text-align:right;
}
.ux-edit-grid {
    display:grid;
    grid-template-columns:repeat(2, minmax(0,1fr));
    gap:14px;
    margin-top:16px;
}
.ux-customer-lookup,
.ux-notes-field {
    grid-column:span 2;
    position:relative;
}
.ux-input-icon {
    position:relative;
}
.ux-input-icon svg {
    position:absolute;
    left:12px;
    top:50%;
    transform:translateY(-50%);
    color:var(--gray-400);
    pointer-events:none;
}
.ux-input-icon .form-control {
    padding-left:36px;
}
.ux-field-help {
    margin-top:5px;
    color:var(--ux-muted);
    font-size:11px;
}
.ux-suggest-menu {
    position:absolute;
    top:100%;
    left:0;
    right:0;
    margin-top:6px;
    background:#fff;
    border:1px solid var(--ux-card-border);
    border-radius:14px;
    box-shadow:0 18px 48px rgba(15,23,42,.18);
    z-index:500;
    max-height:280px;
    overflow-y:auto;
    padding:6px;
}
.ux-suggest-item {
    padding:11px 12px;
    border-radius:10px;
    cursor:pointer;
    transition:background .15s ease, transform .15s ease;
}
.ux-suggest-item:hover {
    background:#EFF6FF;
    transform:translateX(2px);
}
.ux-suggest-title {
    font-weight:900;
    color:var(--ux-ink);
    font-size:13px;
}
.ux-suggest-meta {
    display:flex;
    gap:8px;
    flex-wrap:wrap;
    margin-top:4px;
    color:var(--ux-muted);
    font-size:11px;
}

.booking-ux table thead th {
    position:sticky;
    top:0;
    z-index:5;
}
.booking-ux table tbody tr:hover {
    background:#F8FAFC;
}
.ux-add-item-card {
    background:#fff;
    border:1px solid var(--ux-card-border);
    border-radius:16px;
    padding:18px;
    margin-bottom:20px;
    box-shadow:0 8px 24px rgba(15,23,42,.04);
}

.ux-save-bar {
    position:sticky;
    bottom:16px;
    z-index:80;
    display:grid;
    grid-template-columns:1fr auto auto;
    align-items:center;
    gap:16px;
    background:rgba(255,255,255,.96);
    backdrop-filter:blur(10px);
    border:1px solid var(--ux-card-border);
    border-radius:18px;
    box-shadow:0 18px 50px rgba(15,23,42,.18);
    padding:14px 16px;
    margin-top:18px;
}
.ux-save-label {
    font-weight:900;
    color:var(--ux-ink);
    font-size:13px;
}
.ux-save-help {
    color:var(--ux-muted);
    font-size:11px;
    margin-top:2px;
}
.ux-save-total {
    display:flex;
    flex-direction:column;
    align-items:flex-end;
    min-width:130px;
}
.ux-save-total span {
    color:var(--ux-muted);
    font-size:10px;
    font-weight:800;
    text-transform:uppercase;
}
.ux-save-total strong {
    color:var(--primary);
    font-size:18px;
    font-weight:900;
}
.ux-save-actions {
    display:flex;
    gap:8px;
}

@media (max-width: 900px) {
    .booking-hero { flex-direction:column; }
    .booking-actions { justify-content:flex-start; }
    .booking-summary-grid { grid-template-columns:1fr; }
    .customer-card, .notes-card { grid-column:span 1; }
    .ux-edit-grid { grid-template-columns:1fr; }
    .ux-address-panel { grid-template-columns:1fr; grid-column:span 1; }
    .ux-customer-lookup, .ux-notes-field { grid-column:span 1; }
    .ux-section-heading { flex-direction:column; }
    .ux-section-note { text-align:left; }
    .ux-save-bar {
        grid-template-columns:1fr;
        align-items:stretch;
    }
    .ux-save-total { align-items:flex-start; }
    .ux-save-actions { display:grid; grid-template-columns:1fr 1fr; }
}

.ux-shipto-lookup { position:relative; }
.ux-address-panel {
    grid-column:span 2;
    display:grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap:14px;
}
.ux-address-box {
    border:1px solid var(--gray-200);
    background:linear-gradient(180deg, #fff, #F8FAFC);
    border-radius:14px;
    padding:14px;
}
.ux-address-label,
.ux-address-meta {
    font-size:11px;
    color:var(--ux-muted);
    text-transform:uppercase;
    letter-spacing:.04em;
    font-weight:800;
}
.ux-address-name {
    margin-top:6px;
    font-size:13px;
    font-weight:900;
    color:var(--ux-ink);
}
.ux-address-meta {
    margin-top:2px;
    text-transform:none;
    letter-spacing:0;
    font-weight:700;
}
.ux-address-text,
.customer-address {
    margin-top:8px;
    color:#475569;
    font-size:12px;
    line-height:1.55;
    word-break:break-word;
}

.customer-grid{
    display:flex;
    gap:32px;
    margin-top:12px;
}

.customer-block{
    flex:1;
    min-width:0;
}

.customer-title{
    font-size:12px;
    font-weight:700;
    color:#64748B;
    margin-bottom:6px;
    text-transform:uppercase;
    letter-spacing:.05em;
}

.customer-name{
    font-size:15px;
    font-weight:800;
    color:#0F172A;
    line-height:1.4;
}

.customer-meta{
    margin-top:4px;
    font-size:13px;
    color:#64748B;
    line-height:1.5;
    word-break:break-word;
}

@media (max-width:768px){
    .customer-grid{
        flex-direction:column;
        gap:18px;
    }
}

</style>


<style>
    .ux-mini-badge {
        display:inline-flex;
        align-items:center;
        margin-left:6px;
        padding:2px 7px;
        border-radius:999px;
        background:#EFF6FF;
        color:#1E40AF;
        font-size:10px;
        font-weight:700;
        text-transform:none;
        letter-spacing:0;
        vertical-align:middle;
    }
    .customer-region,
    .ux-address-region {
        margin-top: 4px;
        font-size: 12px;
        color: #64748B;
        font-weight: 500;
    }

    .customer-address,
    .ux-address-text {
        margin-top: 6px;
        font-size: 12px;
        color: #334155;
        line-height: 1.5;
    }
</style>

