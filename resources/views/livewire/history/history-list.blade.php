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
                    <input wire:model.debounce.300ms="search" type="text" placeholder="Search SO, DO, customer, action, remarks…" class="hk-input">
                </div>

            {{-- Date range --}}

                <div class="hk-daterange">
                    <input wire:model.debounce.300ms="dateFrom" value="{{ $dateFrom }}" type="date" max="{{ now()->toDateString() }}" class="hk-date" title="From date">
                    <span class="hk-date-sep">→</span>
                    <input wire:model.debounce.300ms="dateTo" value="{{ $dateTo }}" type="date" max="{{ now()->toDateString() }}" class="hk-date" title="To date">
                </div>

                {{-- Rows --}}
                <select wire:model="perPage" class="hk-select hk-select--rows">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>

            {{-- Clear + Export --}}
            <!-- <div class="hk-filter-actions">
                <label class="form-label" style="font-size:11px;margin-bottom:4px;visibility:hidden;">ACTIONS</label>
                <div style="display:flex;gap:8px;">
                    <button wire:click="clearFilters" class="btn btn-outline" style="font-size:12px;padding:7px 14px;">
                        Clear
                    </button>
                    <button wire:click="exportExcel" wire:loading.attr="disabled" class="hk-export-btn" title="Export to Excel">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/>
                        </svg>
                        Export
                    </button>
                </div>
            </div> -->
            <div style="display:flex;gap:8px;">
                <button wire:click="clearFilters" class="btn btn-outline" style="font-size:12px;padding:7px 14px;">
                    Clear
                </button>
                <button wire:click="exportExcel" wire:loading.attr="disabled" wire:target="exportExcel" class="hk-export-btn" title="Export to Excel">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/>
                    </svg>
                    Export
                </button>
            </div>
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

        <!-- {-- Pagination --} -->
        @if($completed->hasPages())
        <div style="padding:10px 16px;border-top:0.5px solid var(--gray-100);background:#fff;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <div style="font-size:11px;color:var(--gray-400);">
                Showing {{ $completed->firstItem() }}–{{ $completed->lastItem() }} of {{ $completed->total() }} result{{ $completed->total() > 1 ? 's' : '' }}
            </div>
            <div style="display:flex;align-items:center;gap:6px;">
                <button type="button" wire:click="previousPage('completedPage')" wire:loading.attr="disabled" @disabled($completed->onFirstPage())
                    style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:{{ $completed->onFirstPage() ? 'var(--gray-50)' : '#fff' }};color:{{ $completed->onFirstPage() ? 'var(--gray-300)' : 'var(--gray-600)' }};font-size:11px;font-weight:500;cursor:{{ $completed->onFirstPage() ? 'not-allowed' : 'pointer' }};">
                    Prev
                </button>

                @for($page = 1; $page <= $completed->lastPage(); $page++)
                    @if($page === 1 || $page === $completed->lastPage() || abs($page - $completed->currentPage()) <= 1)
                        <button type="button" wire:click="gotoPage({{ $page }}, 'completedPage')" wire:loading.attr="disabled"
                            style="min-width:28px;padding:5px 8px;border:0.5px solid {{ $page === $completed->currentPage() ? 'var(--primary)' : 'var(--gray-200)' }};border-radius:6px;background:{{ $page === $completed->currentPage() ? 'var(--primary)' : '#fff' }};color:{{ $page === $completed->currentPage() ? '#fff' : 'var(--gray-600)' }};font-size:11px;font-weight:500;cursor:pointer;">
                            {{ $page }}
                        </button>
                    @elseif($page === 2 || $page === $completed->lastPage() - 1)
                        <span style="font-size:11px;color:var(--gray-300);padding:0 2px;">…</span>
                    @endif
                @endfor

                <button type="button" wire:click="nextPage('completedPage')" wire:loading.attr="disabled" @disabled(!$completed->hasMorePages())
                    style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:{{ !$completed->hasMorePages() ? 'var(--gray-50)' : '#fff' }};color:{{ !$completed->hasMorePages() ? 'var(--gray-300)' : 'var(--gray-600)' }};font-size:11px;font-weight:500;cursor:{{ !$completed->hasMorePages() ? 'not-allowed' : 'pointer' }};">
                    Next
                </button>
            </div>
        </div>
        @endif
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

        <!-- {-- Pagination --} -->
        @if($deleted->hasPages())
        <div style="padding:10px 16px;border-top:0.5px solid var(--gray-100);background:#fff;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <div style="font-size:11px;color:var(--gray-400);">
                Showing {{ $deleted->firstItem() }}–{{ $deleted->lastItem() }} of {{ $deleted->total() }} result{{ $deleted->total() > 1 ? 's' : '' }}
            </div>
            <div style="display:flex;align-items:center;gap:6px;">
                <button type="button" wire:click="previousPage('deletedPage')" wire:loading.attr="disabled" @disabled($deleted->onFirstPage())
                    style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:{{ $deleted->onFirstPage() ? 'var(--gray-50)' : '#fff' }};color:{{ $deleted->onFirstPage() ? 'var(--gray-300)' : 'var(--gray-600)' }};font-size:11px;font-weight:500;cursor:{{ $deleted->onFirstPage() ? 'not-allowed' : 'pointer' }};">
                    Prev
                </button>

                @for($page = 1; $page <= $deleted->lastPage(); $page++)
                    @if($page === 1 || $page === $deleted->lastPage() || abs($page - $deleted->currentPage()) <= 1)
                        <button type="button" wire:click="gotoPage({{ $page }}, 'deletedPage')" wire:loading.attr="disabled"
                            style="min-width:28px;padding:5px 8px;border:0.5px solid {{ $page === $deleted->currentPage() ? 'var(--primary)' : 'var(--gray-200)' }};border-radius:6px;background:{{ $page === $deleted->currentPage() ? 'var(--primary)' : '#fff' }};color:{{ $page === $deleted->currentPage() ? '#fff' : 'var(--gray-600)' }};font-size:11px;font-weight:500;cursor:pointer;">
                            {{ $page }}
                        </button>
                    @elseif($page === 2 || $page === $deleted->lastPage() - 1)
                        <span style="font-size:11px;color:var(--gray-300);padding:0 2px;">…</span>
                    @endif
                @endfor

                <button type="button" wire:click="nextPage('deletedPage')" wire:loading.attr="disabled" @disabled(!$deleted->hasMorePages())
                    style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:{{ !$deleted->hasMorePages() ? 'var(--gray-50)' : '#fff' }};color:{{ !$deleted->hasMorePages() ? 'var(--gray-300)' : 'var(--gray-600)' }};font-size:11px;font-weight:500;cursor:{{ !$deleted->hasMorePages() ? 'not-allowed' : 'pointer' }};">
                    Next
                </button>
            </div>
        </div>
        @endif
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

        <!-- {-- Pagination --} -->
        @if($logs->hasPages())
        <div style="padding:10px 16px;border-top:0.5px solid var(--gray-100);background:#fff;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <div style="font-size:11px;color:var(--gray-400);">
                Showing {{ $logs->firstItem() }}–{{ $logs->lastItem() }} of {{ $logs->total() }} result{{ $logs->total() > 1 ? 's' : '' }}
            </div>
            <div style="display:flex;align-items:center;gap:6px;">
                <button type="button" wire:click="previousPage('logsPage')" wire:loading.attr="disabled" @disabled($logs->onFirstPage())
                    style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:{{ $logs->onFirstPage() ? 'var(--gray-50)' : '#fff' }};color:{{ $logs->onFirstPage() ? 'var(--gray-300)' : 'var(--gray-600)' }};font-size:11px;font-weight:500;cursor:{{ $logs->onFirstPage() ? 'not-allowed' : 'pointer' }};">
                    Prev
                </button>

                @for($page = 1; $page <= $logs->lastPage(); $page++)
                    @if($page === 1 || $page === $logs->lastPage() || abs($page - $logs->currentPage()) <= 1)
                        <button type="button" wire:click="gotoPage({{ $page }}, 'logsPage')" wire:loading.attr="disabled"
                            style="min-width:28px;padding:5px 8px;border:0.5px solid {{ $page === $logs->currentPage() ? 'var(--primary)' : 'var(--gray-200)' }};border-radius:6px;background:{{ $page === $logs->currentPage() ? 'var(--primary)' : '#fff' }};color:{{ $page === $logs->currentPage() ? '#fff' : 'var(--gray-600)' }};font-size:11px;font-weight:500;cursor:pointer;">
                            {{ $page }}
                        </button>
                    @elseif($page === 2 || $page === $logs->lastPage() - 1)
                        <span style="font-size:11px;color:var(--gray-300);padding:0 2px;">…</span>
                    @endif
                @endfor

                <button type="button" wire:click="nextPage('logsPage')" wire:loading.attr="disabled" @disabled(!$logs->hasMorePages())
                    style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:{{ !$logs->hasMorePages() ? 'var(--gray-50)' : '#fff' }};color:{{ !$logs->hasMorePages() ? 'var(--gray-300)' : 'var(--gray-600)' }};font-size:11px;font-weight:500;cursor:{{ !$logs->hasMorePages() ? 'not-allowed' : 'pointer' }};">
                    Next
                </button>
            </div>
        </div>
        @endif
        </div>
    @endif


    {{-- View Booking Modal --}}
    @if($viewBooking)
    <div class="modal-backdrop" wire:click.self="closeView">
        <div class="modal-box modal-box-large">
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

@once
@push('styles')
    {{-- Page-specific CSS extracted to resources/css/pages/booking-list.css.
         Only emitted into <head> on the initial full-page load — this is a
         full-page Livewire route component, so Livewire's AJAX-only
         re-renders never touch <head>/this <style> again. --}}
    @vite('resources/css/pages/history-list.css')
@endpush
@endonce
