<div class="replacement-page">
    <div class="replacement-header">
        <div>
            <div class="replacement-eyebrow">After Sales · ZSER</div>
            <h1>Replacements</h1>
            <p>View replacement transactions from the original DR/SI through POA and warehouse receipt.</p>
        </div>
        <a wire:navigate href="{{ route('replacements.create') }}" class="btn btn-primary replacement-new">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            New Replacement
        </a>
    </div>

    @if(session()->has('success'))<div class="replacement-alert success">{{ session('success') }}</div>@endif
    @if(session()->has('error'))<div class="replacement-alert error">{{ session('error') }}</div>@endif

    <div class="replacement-workflow">
        <div class="active"><span>1</span><strong>Create Replacement</strong><small>ZSER + scrap upload</small></div><i></i>
        <div><span>2</span><strong>Print POA</strong><small>Customer pullout</small></div><i></i>
        <div><span>3</span><strong>Receive GRS</strong><small>Warehouse receipt</small></div>
    </div>

    <div class="replacement-tabs">
        <button type="button" wire:click="setTab('awaiting')" class="{{ $tab === 'awaiting' ? 'active' : '' }}">For Pullout / GRS <span>{{ $counts['awaiting'] }}</span></button>
        <button type="button" wire:click="setTab('receiving')" class="{{ $tab === 'receiving' ? 'active' : '' }}">GRS Drafts <span>{{ $counts['receiving'] }}</span></button>
        <button type="button" wire:click="setTab('completed')" class="{{ $tab === 'completed' ? 'active' : '' }}">Completed <span>{{ $counts['completed'] }}</span></button>
    </div>

    <div class="card replacement-filters">
        <div class="replacement-search"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg><input wire:model.debounce.400ms="search" type="search" class="form-control" placeholder="Search replacement, original DR/SI, customer, POA or GRS..."></div>
        <select wire:model="perPage" class="form-control"><option value="10">10 rows</option><option value="25">25 rows</option><option value="50">50 rows</option></select>
        <button type="button" wire:click="clearFilters" class="btn btn-outline">Clear</button>
    </div>

    <div class="card replacement-table-card">
        <div class="replacement-table-scroll">
            <table class="replacement-table">
                <thead><tr><th>Replacement</th><th>Original Document</th><th>Customer</th><th>Items</th><th>Reason / Charging</th><th>POA / GRS</th><th>Status</th><th class="text-center">Action</th></tr></thead>
                <tbody>
                    @forelse($records as $record)
                        <tr wire:key="replacement-{{ $record->id }}">
                            <td><strong class="replacement-number">{{ $record->replacement_number }}</strong><div class="replacement-secondary">SO {{ $record->so_number ?: '—' }}</div><div class="replacement-secondary">DO {{ $record->do_number ?: '—' }}</div></td>
                            <td><strong>SO {{ $record->original_so_number ?: '—' }}</strong><div class="replacement-secondary">DO {{ $record->original_do_number ?: '—' }}</div></td>
                            <td><strong>{{ $record->customer_name ?: 'N/A' }}</strong>@if($record->bp_code)<div class="replacement-secondary">BP {{ str_pad((string)$record->bp_code, 10, '0', STR_PAD_LEFT) }}</div>@endif</td>
                            <td><strong>{{ number_format((float)$record->replacement_quantity, 3) }} unit(s)</strong><div class="replacement-secondary">{{ $record->item_count }} material(s)</div></td>
                            <td><strong>{{ $record->pull_out_reason_code ?: '—' }}</strong><div class="replacement-secondary">{{ $record->reason_description ?: 'No description' }}</div><div class="replacement-secondary">Charge: {{ $record->charging_department ?: '—' }}</div></td>
                            <td>@if($record->poa_id)<a href="{{ route('poa.print', $record->poa_id) }}" target="_blank" rel="noopener" class="replacement-link">{{ $record->poa_number }}</a>@else<span class="replacement-muted">No POA</span>@endif<div class="replacement-secondary">GRS {{ $record->grs_number ?: 'pending' }}</div></td>
                            <td><span class="replacement-status {{ $record->grs_status ?: 'awaiting' }}">{{ $record->grs_status === 'completed' ? 'Completed' : ($record->grs_status === 'draft' ? 'GRS Draft' : 'Awaiting GRS') }}</span></td>
                            <td class="text-center"><div class="replacement-actions">@if($record->replacement_booking_id)<a href="{{ route('picklists.print.booking', $record->replacement_booking_id) }}" target="_blank" rel="noopener">Print SO</a>@endif @if($record->poa_id)<a href="{{ route('poa.print', $record->poa_id) }}" target="_blank" rel="noopener">Print POA</a>@endif @if($record->grs_status === 'completed')<a href="{{ route('grs.print', $record->grs_id) }}" target="_blank" rel="noopener">Print GRS</a>@endif</div></td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="replacement-empty"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M7 7h10M7 7l3-3M7 7l3 3m7 10H7m10 0l-3-3m3 3l-3 3"/></svg><strong>No replacements in this stage</strong><span>Create a replacement from an original DR or SI.</span></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($records->hasPages())<div class="replacement-pagination">{{ $records->links() }}</div>@endif
    </div>
</div>

@once
@push('styles')
    @vite('resources/css/pages/replacement-list.css')
@endpush
@endonce
