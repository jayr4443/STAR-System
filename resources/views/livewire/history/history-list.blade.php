<div class="history-page">

    {{-- Header --}}
    <div class="hk-header">
        <div>
            <h1 class="hk-title">History</h1>
            <p class="hk-sub">Completed transactions, deleted transactions, and audit logs</p>
        </div>
    </div>

    {{-- ── AI History Summariser ── --}}
    @livewire('a-i.ai-history-summariser', ['dateFrom' => $dateFrom, 'dateTo' => $dateTo, 'tab' => $tab])

    {{-- Filters --}}
    <div class="hk-filters">
        <div class="hk-filter-inner">

            {{-- Tabs --}}
            <div class="hk-tabs">
                <button wire:click="setTab('completed')" class="hk-tab {{ $tab === 'completed' ? 'hk-tab-active' : '' }}">
                    Completed
                </button>
                <button wire:click="setTab('deleted')" class="hk-tab {{ $tab === 'deleted' ? 'hk-tab-active' : '' }}">
                    Voided
                </button>
                <button wire:click="setTab('audit')" class="hk-tab {{ $tab === 'audit' ? 'hk-tab-active' : '' }}">
                    Audit Logs
                </button>
            </div>

            {{-- Search --}}
            <div class="hk-field hk-field--search">
                <svg class="hk-field-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z"/>
                </svg>
                <input wire:model.debounce.800ms="search" type="text" placeholder="Search SO, DO, customer, action, remarks…" class="hk-input">
            </div>

            {{-- Date range --}}
            <div class="hk-daterange">
                <input wire:model.lazy="dateFrom" type="date" max="{{ now()->toDateString() }}" class="hk-date" title="From date">
                <span class="hk-date-sep">→</span>
                <input wire:model.lazy="dateTo" type="date" max="{{ now()->toDateString() }}" class="hk-date" title="To date">
            </div>

            {{-- Rows --}}
            <select wire:model="perPage" class="hk-select hk-select--rows">
                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>

            {{-- Export --}}
            <button wire:click="exportExcel" wire:loading.attr="disabled" class="hk-export-btn" title="Export to Excel">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/>
                </svg>
                Export
            </button>
        </div>
    </div>

    {{-- Completed --}}
    @if($tab === 'completed')
        <div class="hk-table-card">
            <div class="hk-table-wrap">
                <table class="hk-table">
                    <thead>
                        <tr>
                            <th class="sortable" wire:click="sortBy('so_number')">
                                SO # @if($sortField === 'so_number')<span class="sort-arrow">{!! $sortDirection === 'asc' ? '↑' : '↓' !!}</span>@endif
                            </th>
                            <th class="sortable" wire:click="sortBy('do_number')">
                                DO # @if($sortField === 'do_number')<span class="sort-arrow">{!! $sortDirection === 'asc' ? '↑' : '↓' !!}</span>@endif
                            </th>
                            <th class="sortable" wire:click="sortBy('sold_to_name')">
                                Sold To @if($sortField === 'sold_to_name')<span class="sort-arrow">{!! $sortDirection === 'asc' ? '↑' : '↓' !!}</span>@endif
                            </th>
                            <th class="sortable" wire:click="sortBy('items_count')" style="text-align:center;">
                                Items @if($sortField === 'items_count')<span class="sort-arrow">{!! $sortDirection === 'asc' ? '↑' : '↓' !!}</span>@endif
                            </th>
                            <th class="sortable" wire:click="sortBy('transaction_date')">
                                Completed @if($sortField === 'transaction_date')<span class="sort-arrow">{!! $sortDirection === 'asc' ? '↑' : '↓' !!}</span>@endif
                            </th>
                            <th style="text-align:center; min-width:120px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($completed as $booking)
                            <tr class="hk-row" wire:key="completed-{{ $booking->id }}">
                                <td><span class="hk-mono hk-so">{{ $booking->so_number }}</span></td>
                                <td><span class="hk-mono hk-muted">{{ $booking->do_number ?? '—' }}</span></td>
                                <td>
                                    <div class="hk-sold-name" title="{{ $booking->sold_to_name ?? $booking->sold_to ?? '—' }}">
                                        {{ $booking->sold_to_name ?? $booking->sold_to ?? '—' }}
                                    </div>
                                    @if($booking->sold_to_name && $booking->sold_to)
                                        <div class="hk-sold-code">{{ $booking->sold_to }}</div>
                                    @endif
                                </td>
                                <td style="text-align:center;">
                                    <span class="hk-pill">{{ $booking->items_count }}</span>
                                </td>
                                <td class="hk-date-cell">{{ optional($booking->updated_at)->format('M d, Y h:i A') }}</td>
                                <td>
                                    <div class="hk-actions">
                                        <button type="button" wire:click="viewBooking({{ $booking->id }})" class="act-btn act-view">View</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="hk-empty">No completed transactions found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div style="padding:14px;">
                {{ $completed->links() }}
            </div>
        </div>

    {{-- Deleted --}}
    @elseif($tab === 'deleted')
        <div class="hk-table-card">
            <div class="hk-table-wrap">
                <table class="hk-table">
                    <thead>
                        <tr>
                            <th class="sortable" wire:click="sortBy('so_number')">
                                SO # @if($sortField === 'so_number')<span class="sort-arrow">{!! $sortDirection === 'asc' ? '↑' : '↓' !!}</span>@endif
                            </th>
                            <th class="sortable" wire:click="sortBy('do_number')">
                                DO # @if($sortField === 'do_number')<span class="sort-arrow">{!! $sortDirection === 'asc' ? '↑' : '↓' !!}</span>@endif
                            </th>
                            <th class="sortable" wire:click="sortBy('sold_to_name')">
                                Sold To @if($sortField === 'sold_to_name')<span class="sort-arrow">{!! $sortDirection === 'asc' ? '↑' : '↓' !!}</span>@endif
                            </th>
                            <th class="sortable" wire:click="sortBy('status')">
                                Status Before Delete @if($sortField === 'status')<span class="sort-arrow">{!! $sortDirection === 'asc' ? '↑' : '↓' !!}</span>@endif
                            </th>
                            <th class="sortable" wire:click="sortBy('transaction_date')">
                                Deleted At @if($sortField === 'transaction_date')<span class="sort-arrow">{!! $sortDirection === 'asc' ? '↑' : '↓' !!}</span>@endif
                            </th>
                            <th style="text-align:center; min-width:120px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($deleted as $booking)
                            <tr class="hk-row" wire:key="deleted-{{ $booking->id }}">
                                <td><span class="hk-mono hk-so">{{ $booking->so_number }}</span></td>
                                <td><span class="hk-mono hk-muted">{{ $booking->do_number ?? '—' }}</span></td>
                                <td>
                                    <div class="hk-sold-name" title="{{ $booking->sold_to_name ?? $booking->sold_to ?? '—' }}">
                                        {{ $booking->sold_to_name ?? $booking->sold_to ?? '—' }}
                                    </div>
                                </td>
                                <td style="text-transform:capitalize;">{{ str_replace('_', ' ', $booking->status ?? '—') }}</td>
                                <td class="hk-date-cell">{{ optional($booking->deleted_at)->format('M d, Y h:i A') }}</td>
                                <td>
                                    <div class="hk-actions">
                                        @if(!empty($booking->booking_id))
                                            <button type="button" wire:click="viewBooking({{ $booking->booking_id }})" class="act-btn act-view">View</button>
                                        @else
                                            <span class="hk-muted">—</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="hk-empty">No deleted transactions found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div style="padding:14px;">
                {{ $deleted->links() }}
            </div>
        </div>

    {{-- Audit --}}
    @else
        <div class="hk-table-card">
            <div class="hk-table-wrap">
                <table class="hk-table hk-table--audit">
                    <thead>
                        <tr>
                            <th class="sortable" wire:click="sortBy('transaction_date')">
                                Date/Time @if($sortField === 'transaction_date')<span class="sort-arrow">{!! $sortDirection === 'asc' ? '↑' : '↓' !!}</span>@endif
                            </th>
                            <th class="sortable" wire:click="sortBy('module')">
                                Module @if($sortField === 'module')<span class="sort-arrow">{!! $sortDirection === 'asc' ? '↑' : '↓' !!}</span>@endif
                            </th>
                            <th class="sortable" wire:click="sortBy('action')">
                                Action @if($sortField === 'action')<span class="sort-arrow">{!! $sortDirection === 'asc' ? '↑' : '↓' !!}</span>@endif
                            </th>
                            <th class="sortable" wire:click="sortBy('so_number')">
                                SO / DO @if($sortField === 'so_number')<span class="sort-arrow">{!! $sortDirection === 'asc' ? '↑' : '↓' !!}</span>@endif
                            </th>
                            <th class="sortable" wire:click="sortBy('user_name')">
                                User @if($sortField === 'user_name')<span class="sort-arrow">{!! $sortDirection === 'asc' ? '↑' : '↓' !!}</span>@endif
                            </th>
                            <th>Description / Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            @php $badge = \App\Services\AuditLog::badgeStyle($log->action); @endphp
                            <tr class="hk-row" wire:key="log-{{ $log->id }}">
                                <td class="hk-date-cell">{{ \Carbon\Carbon::parse($log->created_at)->format('M d, Y h:i A') }}</td>
                                <td style="text-transform:capitalize;">{{ $log->module }}</td>
                                <td>
                                    <span style="background:{{ $badge['bg'] }};color:{{ $badge['color'] }};padding:4px 9px;border-radius:5px;font-size:11px;font-weight:700;">
                                        {{ \App\Services\AuditLog::label($log->action) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="hk-mono hk-so">{{ $log->so_number ?? '—' }}</span>
                                    <br>
                                    <span class="hk-mono hk-muted">{{ $log->do_number ?? '' }}</span>
                                </td>
                                <td>{{ $log->user_name ?? 'System' }}</td>
                                <td class="hk-desc">
                                    {{ $log->description }}
                                    @if($log->remarks)
                                        <br><strong>Remarks:</strong> {{ $log->remarks }}
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="hk-empty">No audit logs found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div style="padding:14px;">
                {{ $logs->links() }}
            </div>
        </div>
    @endif


    {{-- View Booking Modal --}}
    @if($viewBooking)
    <div class="modal-backdrop" wire:click.self="closeView">
        <div class="modal-box" style="max-width:1100px;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:18px;">
                <div>
                    <div class="modal-title">Booking Details</div>
                    <div class="modal-subtitle">
                        SO {{ $viewBooking->so_number }} · DO {{ $viewBooking->do_number ?? '—' }}
                    </div>
                </div>
            </div>

            <div style="background:#EFF6FF;border:1px solid #BFDBFE;border-radius:10px;padding:12px 14px;margin-bottom:16px;font-size:12.5px;color:#1E40AF;">
                📄 Completed booking transaction
                @if($viewBooking->updated_at)
                    · Completed {{ \Carbon\Carbon::parse($viewBooking->updated_at)->format('M d, Y h:i A') }}
                @endif
            </div>

            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px 16px;font-size:13px;margin-bottom:16px;">
                <div><span style="color:var(--gray-400);">SO Number</span><br><strong>{{ $viewBooking->so_number }}</strong></div>
                <div><span style="color:var(--gray-400);">DO Number</span><br><strong>{{ $viewBooking->do_number ?? '—' }}</strong></div>
                <div><span style="color:var(--gray-400);">Status</span><br><strong style="text-transform:capitalize;">{{ str_replace('_', ' ', $viewBooking->status ?? '—') }}</strong></div>
                <div><span style="color:var(--gray-400);">Items</span><br><strong>{{ $viewBooking->item_count ?? $viewBooking->items->count() }}</strong></div>

                <div style="grid-column:span 2;"><span style="color:var(--gray-400);">Sold To</span><br><strong>{{ $viewBooking->sold_to_name ?? $viewBooking->sold_to ?? '—' }}</strong></div>
                <div><span style="color:var(--gray-400);">Sold To Code</span><br><strong>{{ $viewBooking->sold_to ?? '—' }}</strong></div>
                <div><span style="color:var(--gray-400);">Ship To</span><br><strong>{{ $viewBooking->ship_to_name ?? $viewBooking->ship_to ?? '—' }}</strong></div>

                <div style="grid-column:span 4;"><span style="color:var(--gray-400);">Notes</span><br><strong>{{ $viewBooking->notes ?? '—' }}</strong></div>
            </div>

            <div style="background:var(--gray-50);border:1px solid var(--gray-200);border-radius:8px;padding:14px;margin-bottom:16px;">
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--gray-400);margin-bottom:10px;">
                    Items
                </div>

                <div style="overflow-x:auto;">
                    <table class="modal-items-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Material Code</th>
                                <th>Description</th>
                                <th>UOM</th>
                                <th style="text-align:right;">Qty</th>
                                <th style="text-align:right;">Unit Price</th>
                                <th style="text-align:right;">Discount %</th>
                                <th style="text-align:right;">Net Price</th>
                                <th style="text-align:right;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($viewBooking->items as $item)
                                <tr>
                                    <td>{{ $item->item_number }}</td>
                                    <td class="hk-mono">{{ $item->product?->material_code ?? '—' }}</td>
                                    <td>{{ $item->product?->material_description ?? '—' }}</td>
                                    <td>{{ $item->product?->unit_of_measure ?? 'PC' }}</td>
                                    <td style="text-align:right;">{{ number_format($item->quantity, 0) }}</td>
                                    <td style="text-align:right;">₱{{ number_format($item->unit_price ?? 0, 2) }}</td>
                                    <td style="text-align:right;">{{ number_format($item->combined_disc_pct ?? 0, 2) }}%</td>
                                    <td style="text-align:right;">₱{{ number_format($item->net_price ?? $item->unit_price ?? 0, 2) }}</td>
                                    <td style="text-align:right;font-weight:700;">₱{{ number_format($item->total_amount ?? 0, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="hk-empty">No items found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div style="display:flex;gap:10px;margin-top:16px;justify-content:flex-end;">
                <button class="btn btn-outline" wire:click="closeView">Close</button>
            </div>
        </div>
    </div>
    @endif

</div>

<style>

.modal-backdrop {
    position: fixed;
    inset: 0;
    z-index: 9999;
    background: rgba(15, 23, 42, .55);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}
.modal-box {
    background: #fff;
    border-radius: 14px;
    box-shadow: 0 20px 50px rgba(15, 23, 42, .25);
    max-height: 90vh;
    overflow-y: auto;
}
.modal-box-large { width: min(1100px, 96vw); }
.modal-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    padding: 18px 20px;
    border-bottom: 1px solid #E8EDF4;
}
.modal-title { font-size: 16px; font-weight: 800; color: #0F172A; }
.modal-subtitle { font-size: 12px; color: #64748B; margin-top: 2px; }
.modal-close {
    border: none;
    background: #F1F5F9;
    color: #334155;
    border-radius: 8px;
    width: 32px;
    height: 32px;
    cursor: pointer;
    font-size: 20px;
    line-height: 1;
}
.detail-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 10px;
    padding: 16px 20px;
}
.detail-grid div {
    background: #F8FAFC;
    border: 1px solid #E8EDF4;
    border-radius: 10px;
    padding: 10px 12px;
}
.detail-grid span {
    display: block;
    font-size: 11px;
    color: #64748B;
    margin-bottom: 4px;
    text-transform: uppercase;
    letter-spacing: .3px;
}
.detail-grid strong { font-size: 13px; color: #0F172A; }
.detail-wide { grid-column: span 2; }
.modal-section-title {
    padding: 0 20px 8px;
    font-size: 13px;
    font-weight: 800;
    color: #0F172A;
}
.modal-table-wrap { padding: 0 20px 20px; overflow-x: auto; }
.modal-items-table { width: 100%; min-width: 900px; border-collapse: collapse; font-size: 12px; }
.modal-items-table th { background: #F8FAFC; color: #64748B; text-align: left; padding: 9px 10px; border: 1px solid #E8EDF4; font-size: 11px; }
.modal-items-table td { padding: 9px 10px; border: 1px solid #F1F5F9; vertical-align: top; }
.act-view { background: #EFF6FF; color: #1E40AF; border-color: #BFDBFE; }
@media (max-width: 768px) {
    .detail-grid { grid-template-columns: 1fr; }
    .detail-wide { grid-column: span 1; }
}

.history-page { padding: 4px 0; }

.hk-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 18px 22px;
    margin-bottom: 14px;
    background: #fff;
    border: 1px solid #E8EDF4;
    border-radius: 14px;
    box-shadow: 0 1px 4px rgba(15,23,42,.05);
}
.hk-title { margin: 0; font-size: 20px; font-weight: 800; color: #0F172A; }
.hk-sub { margin: 3px 0 0; font-size: 13px; color: #64748B; }

.hk-filters {
    background: #fff;
    border: 1px solid #E8EDF4;
    border-radius: 14px;
    padding: 14px 16px;
    margin-bottom: 14px;
    box-shadow: 0 1px 4px rgba(15,23,42,.04);
}
.hk-filter-inner {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.hk-tabs {
    display: flex;
    gap: 5px;
    flex-wrap: wrap;
}
.hk-tab {
    height: 36px;
    padding: 0 13px;
    border-radius: 8px;
    border: 1px solid #CBD5E1;
    background: #fff;
    color: #334155;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    font-family: inherit;
}
.hk-tab-active {
    background: #1E3A8A;
    color: #fff;
    border-color: #1E3A8A;
}
.hk-field {
    position: relative;
    display: flex;
    align-items: center;
}
.hk-field-icon {
    position: absolute;
    left: 10px;
    color: #94A3B8;
    pointer-events: none;
}
.hk-field--search { flex: 1 1 220px; min-width: 180px; }
.hk-input {
    width: 100%;
    height: 36px;
    padding: 0 10px 0 32px;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    font-size: 13px;
    color: #0F172A;
    background: #F8FAFC;
    outline: none;
    box-sizing: border-box;
}
.hk-input:focus,
.hk-select:focus,
.hk-daterange:focus-within {
    border-color: #2563EB;
    background-color: #fff;
    box-shadow: 0 0 0 3px rgba(37,99,235,.1);
}
.hk-select {
    height: 36px;
    padding: 0 28px 0 10px;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    font-size: 13px;
    color: #0F172A;
    background: #F8FAFC;
    outline: none;
    cursor: pointer;
    font-family: inherit;
}
.hk-select--rows { flex: 0 0 72px; min-width: 72px; }
.hk-daterange {
    display: flex;
    align-items: center;
    gap: 4px;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    background: #F8FAFC;
    padding: 0 8px;
    height: 36px;
}
.hk-date {
    border: none;
    background: transparent;
    font-size: 12px;
    color: #0F172A;
    outline: none;
    width: 128px;
    height: 100%;
    padding: 0;
    cursor: pointer;
}
.hk-date-sep { font-size: 11px; color: #94A3B8; }
.hk-export-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    height: 36px;
    padding: 0 14px;
    border: 1px solid #16A34A;
    background: #16A34A;
    color: #fff;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
    font-family: inherit;
}
.hk-export-btn:hover { background: #15803D; }
.hk-export-btn:disabled { opacity: .6; cursor: not-allowed; }

.hk-table-card {
    background: #fff;
    border: 1px solid #E8EDF4;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 1px 6px rgba(15,23,42,.06);
}
.hk-table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
.hk-table {
    width: 100%;
    min-width: 900px;
    border-collapse: collapse;
    font-size: 13px;
}
.hk-table--audit { min-width: 1050px; }
.hk-table thead tr {
    background: #F8FAFC;
    border-bottom: 1px solid #E8EDF4;
}
.hk-table th {
    padding: 11px 14px;
    font-size: 11px;
    font-weight: 700;
    color: #64748B;
    text-align: left;
    white-space: nowrap;
    letter-spacing: .4px;
    text-transform: uppercase;
}
.hk-table td {
    padding: 11px 14px;
    border-bottom: 1px solid #F1F5F9;
    vertical-align: middle;
}
.hk-row:last-child td { border-bottom: none; }
.hk-row:hover { background: #FAFBFD; }
.sortable { cursor: pointer; user-select: none; }
.sortable:hover { color: #1D4ED8; background: #EFF6FF; }
.sort-arrow { color: #2563EB; margin-left: 2px; }

.hk-mono { font-family: monospace; font-size: 12px; }
.hk-so { color: #F59E0B; font-weight: 700; }
.hk-muted { color: #64748B; }
.hk-pill {
    display: inline-block;
    background: #F1F5F9;
    color: #475569;
    padding: 2px 8px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
}
.hk-sold-name {
    font-weight: 600;
    font-size: 13px;
    max-width: 220px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.hk-sold-code { font-size: 11px; color: #94A3B8; margin-top: 1px; }
.hk-date-cell { font-size: 12px; color: #64748B; white-space: nowrap; }
.hk-desc { max-width: 380px; color: #334155; }
.hk-empty {
    text-align: center;
    padding: 52px 24px;
    color: #94A3B8;
}
.hk-actions {
    display: flex;
    gap: 4px;
    justify-content: center;
    flex-wrap: wrap;
    align-items: center;
}
.act-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 28px;
    padding: 4px 10px;
    border-radius: 7px;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    border: 1px solid transparent;
    text-decoration: none;
    white-space: nowrap;
    transition: .12s ease;
    font-family: inherit;
}
.act-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 10px rgba(15,23,42,.1);
}
.act-print {
    background: #FEF9C3;
    color: #854D0E;
    border-color: #FDE047;
}

.hk-pagination {
    padding: 12px 16px;
    border-top: 1px solid #F1F5F9;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}
.hk-page-info { font-size: 12px; color: #64748B; }
.hk-page-btns {
    display: flex;
    gap: 3px;
    flex-wrap: wrap;
    align-items: center;
}
.pg-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 30px;
    height: 30px;
    padding: 0 8px;
    border: 1px solid #E2E8F0;
    background: #fff;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 700;
    color: #334155;
    cursor: pointer;
    font-family: inherit;
    transition: all .1s;
}
.pg-btn:hover:not(.pg-disabled):not(.pg-active) {
    background: #F8FAFC;
    border-color: #94A3B8;
}
.pg-active {
    background: #1E3A8A;
    color: #fff;
    border-color: #1E3A8A;
}
.pg-disabled {
    opacity: .4;
    cursor: not-allowed;
    pointer-events: none;
}
.pg-ellipsis {
    font-size: 12px;
    color: #94A3B8;
    padding: 0 3px;
    line-height: 30px;
}

@media (max-width: 768px) {
    .hk-header { flex-direction: column; align-items: stretch; }
    .hk-filter-inner { flex-direction: column; align-items: stretch; }
    .hk-tabs,
    .hk-field--search,
    .hk-select,
    .hk-daterange,
    .hk-export-btn,
    .hk-select--rows {
        flex: 1 1 100%;
        width: 100%;
    }
    .hk-tab { flex: 1; }
    .hk-daterange { padding: 0 10px; }
    .hk-date { width: 100%; }
}
</style>