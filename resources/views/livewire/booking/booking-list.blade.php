{{-- resources/views/livewire/booking/booking-list.blade.php --}}
<div class="booking-page">

    {{-- Header --}}
    <div class="bk-header">
        <div>
            <h1 class="bk-title">All Bookings</h1>
            <p class="bk-sub">STAR DR records and sales orders</p>
        </div>
        @can('create-bookings')
        <a href="{{ route('bookings.sales-document') }}" wire:navigate class="btn btn-primary bk-new-btn">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="13" height="13"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
            New Booking
        </a>
        @endcan
    </div>

    {{-- Filters --}}
    <div class="bk-filters">
        <div class="bk-filter-inner">
            {{-- Search --}}
            <div class="bk-field bk-field--search">
                <svg class="bk-field-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z"/></svg>
                <input 500ms="search" type="text" placeholder="Search SO, DR, Sold-To…" class="bk-input">
            </div>

            {{-- Status --}}
            <select wire:model="filterStatus" class="bk-select">
                <option value="">All Statuses</option>
                <option value="booked">Booked</option>
                <option value="picklisted">Picklisted</option>
                <option value="cancelled">Cancelled</option>
            </select>

            {{-- Pillar --}}
            <select wire:model="filterPillar" class="bk-select">
                <option value="">All Pillars</option>
                @foreach($pillars as $pillar)
                    <option value="{{ $pillar->pillar_key }}">{{ $pillar->pillar_name }}</option>
                @endforeach
            </select>

            {{-- Date range --}}
            <div class="bk-daterange">
                <input
                    wire:model.debounce.300ms="dateFrom"
                    type="date"
                    max="{{ now()->toDateString() }}"
                    class="bk-date"
                    title="From date"
                >

                <span class="bk-date-sep">→</span>

                <input
                    wire:model.debounce.300ms="dateTo"
                    type="date"
                    max="{{ now()->toDateString() }}"
                    class="bk-date"
                    title="To date"
                >
            </div>

            {{-- Rows --}}
            <select wire:model="perPage" class="bk-select bk-select--rows">
                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>

            {{-- Export --}}
            <button wire:click="exportExcel" wire:loading.attr="disabled" class="bk-export-btn" title="Export to Excel">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                Export
            </button>
        </div>
    </div>

    {{-- Table --}}
    <div class="bk-table-card">
        <div class="bk-table-wrap">
            <table class="bk-table">
                <thead>
                    <tr>
                        <th class="sortable" wire:click="sortBy('so_number')">
                            SO # @if($sortField==='so_number')<span class="sort-arrow">{!! $sortDirection==='asc'?'↑':'↓' !!}</span>@endif
                        </th>
                        <th class="sortable" wire:click="sortBy('do_number')">
                            DO # @if($sortField==='do_number')<span class="sort-arrow">{!! $sortDirection==='asc'?'↑':'↓' !!}</span>@endif
                        </th>
                        <th class="sortable" wire:click="sortBy('status')">
                            Status @if($sortField==='status')<span class="sort-arrow">{!! $sortDirection==='asc'?'↑':'↓' !!}</span>@endif
                        </th>
                        <th class="sortable" wire:click="sortBy('pillar')">
                            Pillar @if($sortField==='pillar')<span class="sort-arrow">{!! $sortDirection==='asc'?'↑':'↓' !!}</span>@endif
                        </th>
                        <th class="sortable" wire:click="sortBy('sold_to')">
                            Sold To @if($sortField==='sold_to')<span class="sort-arrow">{!! $sortDirection==='asc'?'↑':'↓' !!}</span>@endif
                        </th>
                        <th style="text-align:center;">Items</th>
                        <th class="sortable" wire:click="sortBy('created_at')">
                            Date @if($sortField==='created_at')<span class="sort-arrow">{!! $sortDirection==='asc'?'↑':'↓' !!}</span>@endif
                        </th>
                        <th style="text-align:center; min-width:170px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bookings as $booking)
                    @php
                        $isPicklisted = in_array($booking->status, ['picklisted', 'in_queue', 'completed']);
                        $sc = [
                            'pending'    => ['#FFFBEB','#92400E'],
                            'booked'     => ['#EFF6FF','#1E40AF'],
                            'in_queue'   => ['#F5F3FF','#6D28D9'],
                            'picklisted' => ['#FFF7ED','#9A3412'],
                            'completed'  => ['#F0FDF4','#166534'],
                            'cancelled'  => ['#FEF2F2','#B91C1C'],
                        ][$booking->status] ?? ['#F1F5F9','#475569'];
                        $statusLabel = ['booked'=>'Booked','picklisted'=>'Picklisted','completed'=>'Completed','cancelled'=>'Cancelled','pending'=>'Pending','in_queue'=>'In Queue'][$booking->status] ?? ucfirst(str_replace('_',' ',$booking->status));
                        $pillarLabel = $pillars->firstWhere('pillar_key', $booking->pillar)?->pillar_name ?? $booking->pillar ?? '—';
                    @endphp
                    <tr class="bk-row" wire:key="brow-{{ $booking->id }}">
                        <td><span class="bk-mono bk-primary">{{ $booking->so_number }}</span></td>
                        <td><span class="bk-mono bk-muted">{{ $booking->do_number ?? '—' }}</span></td>
                        <td>
                            <span class="bk-badge" style="background:{{ $sc[0] }};color:{{ $sc[1] }};">{{ $statusLabel }}</span>
                        </td>
                        <td><span class="bk-pill">{{ $pillarLabel }}</span></td>
                        <td>
                            <div class="bk-sold-name" title="{{ $booking->sold_to_name ?? $booking->sold_to }}">{{ $booking->sold_to_name ?? $booking->sold_to }}</div>
                            @if($booking->sold_to_name)<div class="bk-sold-code">{{ $booking->sold_to }}</div>@endif
                        </td>
                        <td style="text-align:center;"><span class="bk-pill">{{ $booking->items_count ?? 0 }}</span></td>
                        <td class="bk-date-cell">{{ $booking->created_at ? date('M d, Y', strtotime($booking->created_at)) : '—' }}</td>
                        <td>
                            <div class="bk-actions">
                                <a href="{{ route('picklists.print.booking', $booking->id) }}" target="_blank" class="act-btn act-print">🖨 Print SO</a>
                                <a href="{{ route('bookings.show', $booking->id) }}" class="act-btn act-view">View</a>
                                <button wire:click="toggleScrapRow({{ $booking->id }})" class="act-btn act-view">
                                    {{ in_array($booking->id, $scrapRowsOpen) ? '▲ Scrap' : '▼ Scrap' }}
                                </button>
                                @can('create-picklists')
                                    @if($isPicklisted)
                                    <button wire:click="confirmDeleteDO({{ $booking->id }})" class="act-btn act-deletedo">Void DO</button>
                                    @endif
                                @endcan
                                @can('create-bookings')
                                    @if($booking->status === 'booked')
                                    <button wire:click="confirmCancel({{ $booking->id }})" class="act-btn act-cancel">Cancel</button>
                                    <button wire:click="confirmDeleteBooking({{ $booking->id }})" class="act-btn act-delete">Void</button>
                                    @endif
                                @endcan
                            </div>
                        </td>
                    </tr>

                    {{-- ══ SAP SCRAP DETAILS DROPDOWN ROW ═══════════════════════════════ --}}
                    @if(in_array($booking->id, $scrapRowsOpen))
                    <tr wire:key="scrap-row-{{ $booking->id }}" style="background:#F8FAFC;">
                        <td colspan="8" style="padding:12px 16px 18px;">
                            <div style="font-size:10px;font-weight:800;color:var(--gray-500);text-transform:uppercase;letter-spacing:.6px;margin-bottom:10px;">
                                📄 SAP Scrap Details — {{ $booking->so_number }}
                            </div>

                            @php $itemsWithScrap = $scrapDetailsByBooking[$booking->id] ?? []; @endphp

                            @if(empty($itemsWithScrap))
                            <div style="font-size:12px;color:var(--gray-400);font-style:italic;">
                                No SAP Scrap data was uploaded for any item on this document.
                            </div>
                            @else
                            <div style="display:flex;flex-direction:column;gap:10px;">
                                @foreach($itemsWithScrap as $bookingItemId => $itemData)
                                <div style="background:#fff;border:1px solid var(--gray-200);border-radius:8px;padding:10px 12px;">
                                    <div style="font-size:11px;font-weight:700;color:var(--primary);margin-bottom:2px;">
                                        Item {{ $itemData['item_number'] }} · {{ $itemData['material_code'] }}
                                    </div>
                                    <div style="font-size:10px;color:var(--gray-400);margin-bottom:8px;">
                                        {{ $itemData['material_description'] }}
                                    </div>
                                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:8px 14px;">
                                        @foreach($itemData['details'] as $col => $val)
                                        <div>
                                            <div style="font-size:9px;color:var(--gray-400);text-transform:uppercase;letter-spacing:.4px;">{{ $col }}</div>
                                            <div style="font-size:12px;color:var(--gray-700);font-weight:600;word-break:break-word;">{{ $val === null || $val === '' ? '—' : $val }}</div>
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                                @endforeach
                            </div>
                            @endif
                        </td>
                    </tr>
                    @endif
                    @empty
                    <tr>
                        <td colspan="8" class="bk-empty">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="32" height="32"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            No bookings found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- {-- Pagination --} -->
        @if($bookings->hasPages())
        <div style="padding:10px 16px;border-top:0.5px solid var(--gray-100);background:#fff;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <div style="font-size:11px;color:var(--gray-400);">
                Showing {{ $bookings->firstItem() }}–{{ $bookings->lastItem() }} of {{ $bookings->total() }} result{{ $bookings->total() > 1 ? 's' : '' }}
            </div>
            <div style="display:flex;align-items:center;gap:6px;">
                <button type="button" wire:click="previousPage" wire:loading.attr="disabled" @disabled($bookings->onFirstPage())
                    style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:{{ $bookings->onFirstPage() ? 'var(--gray-50)' : '#fff' }};color:{{ $bookings->onFirstPage() ? 'var(--gray-300)' : 'var(--gray-600)' }};font-size:11px;font-weight:500;cursor:{{ $bookings->onFirstPage() ? 'not-allowed' : 'pointer' }};">
                    Prev
                </button>

                @for($page = 1; $page <= $bookings->lastPage(); $page++)
                    @if($page === 1 || $page === $bookings->lastPage() || abs($page - $bookings->currentPage()) <= 1)
                        <button type="button" wire:click="gotoPage({{ $page }})" wire:loading.attr="disabled"
                            style="min-width:28px;padding:5px 8px;border:0.5px solid {{ $page === $bookings->currentPage() ? 'var(--primary)' : 'var(--gray-200)' }};border-radius:6px;background:{{ $page === $bookings->currentPage() ? 'var(--primary)' : '#fff' }};color:{{ $page === $bookings->currentPage() ? '#fff' : 'var(--gray-600)' }};font-size:11px;font-weight:500;cursor:pointer;">
                            {{ $page }}
                        </button>
                    @elseif($page === 2 || $page === $bookings->lastPage() - 1)
                        <span style="font-size:11px;color:var(--gray-300);padding:0 2px;">…</span>
                    @endif
                @endfor

                <button type="button" wire:click="nextPage" wire:loading.attr="disabled" @disabled(!$bookings->hasMorePages())
                    style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:{{ !$bookings->hasMorePages() ? 'var(--gray-50)' : '#fff' }};color:{{ !$bookings->hasMorePages() ? 'var(--gray-300)' : 'var(--gray-600)' }};font-size:11px;font-weight:500;cursor:{{ !$bookings->hasMorePages() ? 'not-allowed' : 'pointer' }};">
                    Next
                </button>
            </div>
        </div>
        @endif
    </div>

    {{-- ══ CANCEL MODAL ═══════════════════════════════════════════════════════ --}}
    @if($showCancelModal && $cancelBooking)
    <x-confirm-modal
        close="closeCancelModal"
        title="Cancel Booking"
        title-color="#DC2626"
        subtitle="This will permanently delete the booking and all associated records."
        icon-bg="#FEE2E2"
    >
        <x-slot:icon>
            <svg width="20" height="20" fill="none" stroke="#DC2626" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </x-slot:icon>
        <x-slot:info variant="red">
            <div style="font-weight:700;">{{ $cancelBooking->so_number }}</div>
            <div>{{ $cancelBooking->sold_to_name ?? $cancelBooking->sold_to }}</div>
        </x-slot:info>

        <div class="form-group">
            <label class="form-label">Reason <span style="color:#DC2626;">*</span></label>
            <textarea wire:model.defer="cancelRemarks" class="form-control" rows="3" placeholder="Enter reason for cancellation…"></textarea>
            @error('cancelRemarks') <div class="form-error">{{ $message }}</div> @enderror
        </div>

        <x-slot:footer>
            <button wire:click="closeCancelModal" class="btn btn-outline">Go Back</button>
            <button wire:click="cancelBooking" wire:loading.attr="disabled" class="btn btn-danger">
                <span wire:loading.remove wire:target="cancelBooking">Cancel Booking</span>
                <span wire:loading wire:target="cancelBooking">
                    <svg class="animate-spin" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 1 10 10"/></svg>
                </span>
            </button>
        </x-slot:footer>
    </x-confirm-modal>
    @endif

    {{-- ══ DELETE DO MODAL ════════════════════════════════════════════════════ --}}
    @if($showDeleteDOModal && $deleteDOBooking)
    <x-confirm-modal
        close="closeDeleteDOModal"
        title="Delete DO Only"
        subtitle="Booking resets to <strong>Booked</strong> so Sales Admin can edit."
        icon-bg="#FEF3C7"
    >
        <x-slot:icon>
            <svg width="20" height="20" fill="none" stroke="#D97706" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
        </x-slot:icon>
        <x-slot:info variant="yellow">
            <div style="font-weight:700;">{{ $deleteDOBooking->so_number }}</div>
            <div>DO: {{ $deleteDOBooking->do_number ?? '—' }}</div>
            <div>Sold To: {{ $deleteDOBooking->sold_to_name ?? $deleteDOBooking->sold_to }}</div>
        </x-slot:info>

        <div class="modal-notice">
            ℹ️ A new DO number will be generated when re-picklisted.
        </div>
        <div class="form-group">
            <label class="form-label">Reason <span style="color:#DC2626;">*</span></label>
            <textarea wire:model.defer="deleteDORemarks" class="form-control" rows="3" placeholder="Enter reason for deleting DO…"></textarea>
            @error('deleteDORemarks') <div class="form-error">{{ $message }}</div> @enderror
        </div>

        <x-slot:footer>
            <button wire:click="closeDeleteDOModal" class="btn btn-outline">Cancel</button>
            <button wire:click="deleteDO" wire:loading.attr="disabled" class="btn" style="background:#F59E0B;color:#111;font-weight:700;border:none;">
                <span wire:loading.remove wire:target="deleteDO">Delete DO</span>
                <span wire:loading wire:target="deleteDO">
                    <svg class="animate-spin" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 1 10 10"/></svg>
                </span>
            </button>
        </x-slot:footer>
    </x-confirm-modal>
    @endif

    {{-- ══ EDIT BOOKING MODAL ═════════════════════════════════════════════════ --}}
    @if($showEditModal && $editBookingId)
    <x-modal close="closeEditModal" max-width="700px">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
            <div>
                <div class="modal-title">Edit Booking</div>
                <div class="modal-subtitle">Modify items, quantities, and customer details. A new DO # will be generated on save.</div>
            </div>
            <button wire:click="closeEditModal" class="modal-close-btn">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="grid-2" style="gap:12px;margin-bottom:16px;">
            <div class="form-group" style="margin:0;">
                <label class="form-label">Sold To Code</label>
                <input wire:model.defer="editSoldTo" type="text" class="form-control">
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">Sold To Name</label>
                <input wire:model.defer="editSoldToName" type="text" class="form-control">
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">Ship To</label>
                <input wire:model.defer="editShipTo" type="text" class="form-control">
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">Notes</label>
                <input wire:model.defer="editNotes" type="text" class="form-control">
            </div>
        </div>
        <div style="font-weight:700;font-size:13px;margin-bottom:8px;color:var(--gray-700);">Items ({{ count($editItems) }})</div>
        <div style="overflow-x:auto;border:1px solid var(--gray-200);border-radius:8px;margin-bottom:16px;">
            <table style="width:100%;border-collapse:collapse;font-size:12px;min-width:600px;">
                <thead>
                    <tr style="background:var(--gray-50);">
                        <th style="padding:9px 10px;text-align:left;font-weight:700;color:var(--gray-500);font-size:11px;">#</th>
                        <th style="padding:9px 10px;text-align:left;font-weight:700;color:var(--gray-500);font-size:11px;">MATERIAL CODE</th>
                        <th style="padding:9px 10px;text-align:left;font-weight:700;color:var(--gray-500);font-size:11px;">DESCRIPTION</th>
                        <th style="padding:9px 10px;text-align:right;font-weight:700;color:var(--gray-500);font-size:11px;">QTY</th>
                        <th style="padding:9px 10px;text-align:left;font-weight:700;color:var(--gray-500);font-size:11px;">UOM</th>
                        <th style="padding:9px 10px;text-align:right;font-weight:700;color:var(--gray-500);font-size:11px;">UNIT PRICE</th>
                        <th style="padding:9px 10px;text-align:right;font-weight:700;color:var(--gray-500);font-size:11px;">TOTAL</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($editItems as $idx => $item)
                    <tr style="border-top:1px solid var(--gray-100);">
                        <td style="padding:8px 10px;color:var(--gray-500);">{{ $idx+1 }}</td>
                        <td style="padding:6px 8px;"><input wire:model.defer="editItems.{{ $idx }}.material_code" wire:change="updateEditItem({{ $idx }}, 'material_code', $event.target.value)" type="text" class="form-control" style="font-size:12px;padding:5px 8px;font-family:monospace;width:120px;"></td>
                        <td style="padding:6px 8px;"><input wire:model.defer="editItems.{{ $idx }}.material_description" type="text" class="form-control" style="font-size:12px;padding:5px 8px;min-width:160px;"></td>
                        <td style="padding:6px 8px;"><input wire:model.defer="editItems.{{ $idx }}.quantity" wire:change="updateEditItem({{ $idx }}, 'quantity', $event.target.value)" type="number" min="0" class="form-control" style="font-size:12px;padding:5px 8px;width:70px;text-align:right;"></td>
                        <td style="padding:6px 8px;"><input wire:model.defer="editItems.{{ $idx }}.unit_of_measure" type="text" class="form-control" style="font-size:12px;padding:5px 8px;width:60px;"></td>
                        <td style="padding:6px 8px;"><input wire:model.defer="editItems.{{ $idx }}.unit_price" wire:change="updateEditItem({{ $idx }}, 'unit_price', $event.target.value)" type="number" min="0" step="0.01" class="form-control" style="font-size:12px;padding:5px 8px;width:90px;text-align:right;"></td>
                        <td style="padding:8px 10px;text-align:right;font-weight:700;white-space:nowrap;">₱{{ number_format($item['total_amount'],2) }}</td>
                        <td style="padding:6px 8px;text-align:center;"><button wire:click="removeEditItem({{ $idx }})" style="background:#FEE2E2;border:none;color:#DC2626;border-radius:6px;padding:4px 8px;cursor:pointer;font-size:11px;font-weight:700;">✕</button></td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="background:var(--gray-50);border-top:2px solid var(--gray-200);">
                        <td colspan="6" style="padding:10px;text-align:right;font-weight:700;font-size:13px;">Grand Total:</td>
                        <td style="padding:10px;text-align:right;font-weight:800;color:var(--primary);font-size:13px;">₱{{ number_format(collect($editItems)->sum('total_amount'),2) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="modal-notice" style="margin-bottom:16px;">
            💡 A <strong>new DO number</strong> will be auto-generated when you save.
        </div>
        <div class="modal-footer">
            <button wire:click="closeEditModal" class="btn btn-outline">Cancel</button>
            <button wire:click="saveEdit" wire:loading.attr="disabled" class="btn btn-primary" style="flex:2;">
                <span wire:loading.remove wire:target="saveEdit">Save & Generate New DO</span>
                <span wire:loading wire:target="saveEdit">
                    <svg class="animate-spin" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 1 10 10"/></svg> Saving…
                </span>
            </button>
        </div>
    </x-modal>
    @endif

    {{-- ══ DELETE BOOKING MODAL ═════════════════════════════════════════════════ --}}
    @if($showDeleteBookingModal && $deleteBookingId)
    <x-confirm-modal
        close="closeDeleteBookingModal"
        title="Void Booking"
        title-color="#7F1D1D"
        subtitle="This action is dangerous and cannot be undone."
        icon-bg="#450A0A"
        max-width="430px"
    >
        <x-slot:icon>
            <svg width="22" height="22" fill="none" stroke="#fff" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7h6m2 0H7m3-3h4a1 1 0 011 1v2H9V5a1 1 0 011-1z"/>
            </svg>
        </x-slot:icon>
        <x-slot:info variant="red">
            <strong>Are you sure you want to void this booking?</strong>
        </x-slot:info>

        <div class="form-group">
            <label class="form-label">Void Reason <span style="color:#DC2626;">*</span></label>
            <textarea
                wire:model.defer="deleteBookingRemarks"
                class="form-control"
                rows="3"
                placeholder="Enter reason for voiding this booking…"></textarea>
            @error('deleteBookingRemarks')
                <div class="form-error">{{ $message }}</div>
            @enderror
        </div>

        <x-slot:footer>
            <button wire:click="closeDeleteBookingModal" class="btn btn-outline">
                Cancel
            </button>

            <button wire:click="deleteBooking" wire:loading.attr="disabled" class="btn btn-danger">
                <span wire:loading.remove wire:target="deleteBooking">Yes, Void Permanently</span>
                <span wire:loading wire:target="deleteBooking">Voiding…</span>
            </button>
        </x-slot:footer>
    </x-confirm-modal>
    @endif
</div>

@once
@push('styles')
    {{-- Page-specific CSS extracted to resources/css/pages/booking-list.css.
         Only emitted into <head> on the initial full-page load — this is a
         full-page Livewire route component, so Livewire's AJAX-only
         re-renders never touch <head>/this <style> again. --}}
    @vite('resources/css/pages/booking-list.css')
@endpush
@endonce
