{{-- resources/views/livewire/picklist/picklist-list.blade.php --}}
<div class="picklist-page">

    {{-- Header --}}
    <div class="bk-header">
        <div>
            <h1 class="bk-title">Picklists</h1>
            <p class="bk-sub">All generated picklist forms</p>
        </div>
        @can('create-picklists')
        <a href="{{ route('picklists.create') }}" class="btn btn-primary bk-new-btn">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="13" height="13"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
            Create Picklist
        </a>
        @endcan
    </div>

    {{-- Filters --}}
    <div class="bk-filters">
        <div class="bk-filter-inner">
            {{-- Search --}}
            <div class="bk-field bk-field--search">
                <svg class="bk-field-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z"/></svg>
                <input wire:model.debounce.300ms="search" type="text" placeholder="Search picklist #, DO #…" class="bk-input">
            </div>

            {{-- Date range --}}
            <div class="bk-daterange">
                <input wire:model.debounce.300ms="dateFrom" type="date" max="{{ now()->toDateString() }}" class="bk-date" title="From date">
                <span class="bk-date-sep">→</span>
                <input wire:model.debounce.300ms="dateTo" type="date" max="{{ now()->toDateString() }}" class="bk-date" title="To date">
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
                        <th class="sortable" wire:click="sortBy('picklist_number')">
                            Picklist # @if($sortField==='picklist_number')<span class="sort-arrow">{!! $sortDirection==='asc'?'↑':'↓' !!}</span>@endif
                        </th>
                        <th class="sortable" wire:click="sortBy('do_number')">
                            DO # @if($sortField==='do_number')<span class="sort-arrow">{!! $sortDirection==='asc'?'↑':'↓' !!}</span>@endif
                        </th>
                        <th class="sortable" wire:click="sortBy('so_number')">
                            SO # @if($sortField==='so_number')<span class="sort-arrow">{!! $sortDirection==='asc'?'↑':'↓' !!}</span>@endif
                        </th>
                        <th>Sold To</th>
                        <th style="text-align:center;">Items</th>
                        <th class="sortable" wire:click="sortBy('created_at')">
                            Created @if($sortField==='created_at')<span class="sort-arrow">{!! $sortDirection==='asc'?'↑':'↓' !!}</span>@endif
                        </th>
                        <th style="text-align:center; min-width:200px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($picklists as $picklist)
                    <tr class="bk-row" wire:key="pl-{{ $picklist->id }}">
                        <td><span class="bk-mono bk-primary">{{ $picklist->picklist_number }}</span></td>
                        <td><span class="bk-mono bk-muted">{{ $picklist->do_number ?? '—' }}</span></td>
                        <td><span class="bk-mono" style="color:#F59E0B; font-weight:700;">{{ $picklist->so_number }}</span></td>
                        <td>
                            <div class="bk-sold-name" title="{{ $picklist->sold_to_name ?? $picklist->sold_to ?? '—' }}">
                                {{ $picklist->sold_to_name ?? $picklist->sold_to ?? '—' }}
                            </div>
                            @if($picklist->sold_to_name && $picklist->sold_to)
                                <div class="bk-sold-code">{{ $picklist->sold_to }}</div>
                            @endif
                        </td>
                        <td style="text-align:center;">
                            <span class="bk-pill">{{ $picklist->item_count ?? 0 }}</span>
                        </td>
                        <td class="bk-date-cell">{{ \Carbon\Carbon::parse($picklist->created_at)->format('M d, Y') }}</td>
                        <td>
                            <div class="bk-actions">
                                @php $hasPgi = in_array($picklist->id, $pgiPicklistIds ?? []); @endphp
                                @if($hasPgi)
                                    <button wire:click="printPicklist({{ $picklist->id }})" class="act-btn act-print">🖨 Print DR</button>
                                @else
                                    <button class="act-btn act-print act-disabled" title="Mark PGI before printing" disabled>🖨 Print DR</button>
                                @endif
                                <a href="{{ route('picklists.show', $picklist->id) }}" class="act-btn act-view">View</a>
                                @can('create-picklists')
                                    <button wire:click="confirmDeleteDO({{ $picklist->id }})" class="act-btn act-deletedo">Void DO</button>
                                @endcan
                                @php $role = auth()->user()?->role?->slug; @endphp
                                @if(in_array($role, ['admin', 'dpc'], true))
                                    <button wire:click="confirmDeleteBooking({{ $picklist->id }})" class="act-btn act-deletebooking">Void Booking</button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="bk-empty">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="32" height="32"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            No picklists found.
                            @can('create-picklists')
                            <div style="margin-top:12px;">
                                <a href="{{ route('picklists.create') }}" class="btn btn-primary btn-sm">Create Picklist</a>
                            </div>
                            @endcan
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- {-- Pagination --} -->
        @if($picklists->hasPages())
        <div style="padding:10px 16px;border-top:0.5px solid var(--gray-100);background:#fff;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <div style="font-size:11px;color:var(--gray-400);">
                Showing {{ $picklists->firstItem() }}–{{ $picklists->lastItem() }} of {{ $picklists->total() }} result{{ $picklists->total() > 1 ? 's' : '' }}
            </div>
            <div style="display:flex;align-items:center;gap:6px;">
                <button type="button" wire:click="previousPage" wire:loading.attr="disabled" @disabled($picklists->onFirstPage())
                    style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:{{ $picklists->onFirstPage() ? 'var(--gray-50)' : '#fff' }};color:{{ $picklists->onFirstPage() ? 'var(--gray-300)' : 'var(--gray-600)' }};font-size:11px;font-weight:500;cursor:{{ $picklists->onFirstPage() ? 'not-allowed' : 'pointer' }};">
                    Prev
                </button>

                @for($page = 1; $page <= $picklists->lastPage(); $page++)
                    @if($page === 1 || $page === $picklists->lastPage() || abs($page - $picklists->currentPage()) <= 1)
                        <button type="button" wire:click="gotoPage({{ $page }})" wire:loading.attr="disabled"
                            style="min-width:28px;padding:5px 8px;border:0.5px solid {{ $page === $picklists->currentPage() ? 'var(--primary)' : 'var(--gray-200)' }};border-radius:6px;background:{{ $page === $picklists->currentPage() ? 'var(--primary)' : '#fff' }};color:{{ $page === $picklists->currentPage() ? '#fff' : 'var(--gray-600)' }};font-size:11px;font-weight:500;cursor:pointer;">
                            {{ $page }}
                        </button>
                    @elseif($page === 2 || $page === $picklists->lastPage() - 1)
                        <span style="font-size:11px;color:var(--gray-300);padding:0 2px;">…</span>
                    @endif
                @endfor

                <button type="button" wire:click="nextPage" wire:loading.attr="disabled" @disabled(!$picklists->hasMorePages())
                    style="padding:5px 9px;border:0.5px solid var(--gray-200);border-radius:6px;background:{{ !$picklists->hasMorePages() ? 'var(--gray-50)' : '#fff' }};color:{{ !$picklists->hasMorePages() ? 'var(--gray-300)' : 'var(--gray-600)' }};font-size:11px;font-weight:500;cursor:{{ !$picklists->hasMorePages() ? 'not-allowed' : 'pointer' }};">
                    Next
                </button>
            </div>
        </div>
        @endif
    </div>

    {{-- ══ VOID DO MODAL ════════════════════════════════════════════════════ --}}
    @if($showDeleteDOModal)
    <x-confirm-modal
        close="closeDeleteDOModal"
        title="Void DO Only"
        subtitle="Removes this picklist/DO and resets booking to <strong>Booked</strong> so Sales Admin can edit."
        icon-bg="#FEF3C7"
        max-width="440px"
    >
        <x-slot:icon>
            <svg width="20" height="20" fill="none" stroke="#D97706" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
        </x-slot:icon>

        <div class="modal-notice">
            ℹ️ After voiding, Sales Admin can edit material, qty, and all item fields. A new DO # will be generated when re-picklisted.
        </div>
        <div class="form-group" style="margin-top:14px;">
            <label class="form-label">Remarks / Reason <span style="color:#DC2626;">*</span></label>
            <textarea wire:model.defer="deleteDORemarks" class="form-control" rows="3" placeholder="Enter reason for deleting this DO…"></textarea>
            @error('deleteDORemarks') <div class="form-error">{{ $message }}</div> @enderror
        </div>

        <x-slot:footer>
            <button wire:click="closeDeleteDOModal" class="btn btn-outline">Cancel</button>
            <button wire:click="deleteDO" wire:loading.attr="disabled" class="btn" style="flex:1;background:#F59E0B;color:#111;font-weight:700;border:none;">
                <span wire:loading.remove wire:target="deleteDO">Void DO</span>
                <span wire:loading wire:target="deleteDO">
                    <svg class="animate-spin" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 1 10 10"/></svg>
                </span>
            </button>
        </x-slot:footer>
    </x-confirm-modal>
    @endif

    {{-- ══ VOID BOOKING MODAL ═══════════════════════════════════════════════ --}}
    @if($showDeleteBookingModal)
    <x-confirm-modal
        close="closeDeleteBookingModal"
        title="Void Booking"
        title-color="#DC2626"
        subtitle="This will void the booking, booking items, and related picklist/DO."
        icon-bg="#FEE2E2"
        max-width="440px"
    >
        <x-slot:icon>
            <svg width="20" height="20" fill="none" stroke="#DC2626" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
        </x-slot:icon>
        <x-slot:info variant="red">
            ⚠️ This action is permanent. Only Admin and DPC can perform this action.
        </x-slot:info>

        <div class="form-group">
            <label class="form-label">Remarks / Reason <span style="color:#DC2626;">*</span></label>
            <textarea wire:model.defer="deleteBookingRemarks" class="form-control" rows="3" placeholder="Enter reason for deleting this booking…"></textarea>
            @error('deleteBookingRemarks') <div class="form-error">{{ $message }}</div> @enderror
        </div>

        <x-slot:footer>
            <button wire:click="closeDeleteBookingModal" class="btn btn-outline">Cancel</button>
            <button wire:click="deleteBooking" wire:loading.attr="disabled" class="btn btn-danger" style="flex:1;">
                <span wire:loading.remove wire:target="deleteBooking">Void Booking</span>
                <span wire:loading wire:target="deleteBooking">
                    <svg class="animate-spin" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 1 10 10"/></svg>
                    Voiding…
                </span>
            </button>
        </x-slot:footer>
    </x-confirm-modal>
    @endif

</div>

@once
    @push('styles')
        @vite('resources/css/pages/picklist-list.css')
    @endpush
@endonce
