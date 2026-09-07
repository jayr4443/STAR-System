<div class="cm-page">
    <header class="cm-page-header">
        <div><div class="cm-eyebrow">DPC · After Sales</div><h1>Credit Memos</h1><p>Prepare customer credits only after warehouse receipt and GRS completion.</p></div>
    </header>

    @if(session()->has('success'))<div class="cm-alert success">{{ session('success') }}</div>@endif
    @if(session()->has('error'))<div class="cm-alert error">{{ session('error') }}</div>@endif

    <div class="cm-tabs" role="tablist" aria-label="Credit Memo status">
        <button type="button" wire:click="setTab('ready')" class="{{ $tab === 'ready' ? 'active' : '' }}">Ready to Process <span>{{ $counts['ready'] }}</span></button>
        <button type="button" wire:click="setTab('draft')" class="{{ $tab === 'draft' ? 'active' : '' }}">Drafts <span>{{ $counts['draft'] }}</span></button>
        <button type="button" wire:click="setTab('completed')" class="{{ $tab === 'completed' ? 'active' : '' }}">Completed <span>{{ $counts['completed'] }}</span></button>
    </div>

    <div class="card cm-filter-card">
        <div class="cm-search"><span aria-hidden="true">⌕</span><input wire:model.debounce.400ms="search" type="search" class="form-control" placeholder="Search Credit Memo, ZRET, GRS, SAP reference or customer..."></div>
        <select wire:model="perPage" class="form-control cm-per-page"><option value="10">10 rows</option><option value="25">25 rows</option><option value="50">50 rows</option></select>
        <button type="button" wire:click="clearFilters" class="btn btn-outline">Clear</button>
    </div>

    <div class="card cm-table-card">
        <div class="cm-table-scroll">
            <table class="cm-table">
                <thead><tr><th>Credit Memo / Return</th><th>Customer</th><th>GRS Receipt</th><th>Items</th><th>Receipt Result</th><th>Amount</th><th>Status</th><th class="text-center">Action</th></tr></thead>
                <tbody>
                    @forelse($records as $record)
                        <tr wire:key="cm-row-{{ $record->zret_id }}">
                            <td>
                                @if($record->credit_memo_number)<strong class="cm-number">{{ $record->credit_memo_number }}</strong>@endif
                                <a href="{{ route('zret.show', $record->zret_id) }}" class="cm-return-link">{{ $record->zret_number }}</a>
                                <div class="cm-secondary">{{ $record->reference_type }} {{ $record->reference_number }}</div>
                            </td>
                            <td><strong>{{ $record->customer_name ?: 'N/A' }}</strong>@if($record->bp_code)<div class="cm-secondary">BP {{ str_pad((string) $record->bp_code, 10, '0', STR_PAD_LEFT) }}</div>@endif<div class="cm-secondary">Owner: {{ $record->owner_name ?: 'Unassigned' }}</div></td>
                            <td><strong>{{ $record->grs_number }}</strong><div class="cm-secondary">{{ \Illuminate\Support\Carbon::parse($record->grs_completed_at)->format('M d, Y') }}</div><div class="cm-secondary">POA {{ $record->poa_number }}</div></td>
                            <td><strong>{{ $record->item_count }} item(s)</strong><div class="cm-secondary">{{ number_format((float) $record->received_quantity, 3) }} received</div></td>
                            <td><span class="cm-outcome {{ $record->receipt_outcome ?: 'complete' }}">{{ ucfirst($record->receipt_outcome ?: 'Complete') }}</span>@if($record->has_exceptions)<div class="cm-secondary exception">Review discrepancies</div>@endif</td>
                            <td>@if($record->credit_memo_id)<strong>₱{{ number_format((float) $record->credit_memo_amount, 2) }}</strong>@else<strong>To calculate</strong><div class="cm-secondary">Based on received items</div>@endif @if($record->credit_memo_status === 'completed' && $record->sap_reference_number)<div class="cm-secondary">SAP {{ $record->sap_reference_number }}</div>@endif</td>
                            <td><span class="cm-status {{ $record->credit_memo_status ?: 'ready' }}">{{ $record->credit_memo_status ? ucfirst($record->credit_memo_status) : 'Ready' }}</span></td>
                            <td class="text-center">
                                @if($record->credit_memo_status === 'completed')
                                    <a href="{{ route('credit-memos.print', $record->credit_memo_id) }}" target="_blank" rel="noopener" class="cm-action">Print</a>
                                @else
                                    <button type="button" wire:click="openMemo({{ $record->zret_id }})" class="cm-action primary">{{ $record->credit_memo_id ? 'Continue Draft' : 'Create Credit Memo' }}</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="cm-empty"><strong>No Credit Memos in this stage</strong><span>Completed GRS returns automatically enter the Ready to Process queue.</span></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($records->hasPages())<div class="cm-pagination">{{ $records->links() }}</div>@endif
    </div>

    @if($showMemoModal)
        <div class="cm-modal-backdrop" wire:click.self="closeMemo">
            <div class="cm-modal" role="dialog" aria-modal="true" aria-labelledby="cm-modal-title">
                <div class="cm-modal-header"><div><span>Credit Memo processing</span><h2 id="cm-modal-title">{{ $selectedReturn['credit_memo_number'] ?? 'Create Credit Memo' }}</h2><p>{{ $selectedReturn['zret_number'] ?? '' }} · {{ $selectedReturn['customer_name'] ?? '' }}</p></div><button type="button" wire:click="closeMemo" aria-label="Close">×</button></div>
                <div class="cm-modal-body">
                    @if(!empty($selectedReturn['has_exceptions']))<div class="cm-exception-note"><strong>Receipt exception requires review.</strong><span>{{ $selectedReturn['exception_summary'] ?? 'Check all quantities and exclude rejected items before completion.' }}</span></div>@endif
                    <div class="cm-summary-grid"><div><span>GRS</span><strong>{{ $selectedReturn['grs_number'] ?? '' }}</strong></div><div><span>Source</span><strong>{{ $selectedReturn['reference_type'] ?? '' }} {{ $selectedReturn['reference_number'] ?? '' }}</strong></div><div><span>Credit Total</span><strong>₱{{ number_format(collect($items)->sum(fn($item) => (float)$item['credit_quantity'] * (float)$item['unit_value']), 2) }}</strong></div></div>

                    <div class="cm-section-title">Creditable Items</div>
                    <div class="cm-item-scroll"><table class="cm-item-table"><thead><tr><th>Material</th><th class="num">Received</th><th>Condition</th><th>Disposition</th><th>Credit Quantity</th><th class="num">Unit Value</th><th class="num">Amount</th><th>Remarks</th></tr></thead><tbody>
                        @foreach($items as $index => $item)
                            <tr wire:key="cm-item-{{ $item['zret_return_item_id'] }}">
                                <td><strong>{{ $item['material_code'] }}</strong><span>{{ $item['material_description'] }}</span><small>{{ $item['unit_of_measure'] }}</small></td>
                                <td class="num">{{ number_format((float)$item['received_quantity'], 3) }}</td><td>{{ $item['item_condition'] }}</td><td>{{ $item['disposition'] }}</td>
                                <td><input wire:model.debounce.300ms="items.{{ $index }}.credit_quantity" type="number" min="0" max="{{ $item['received_quantity'] }}" step="0.001" class="form-control cm-qty">@error("items.$index.credit_quantity")<div class="cm-field-error">{{ $message }}</div>@enderror</td>
                                <td class="num">₱{{ number_format((float)$item['unit_value'], 2) }}</td><td class="num strong">₱{{ number_format((float)$item['credit_quantity'] * (float)$item['unit_value'], 2) }}</td>
                                <td><input wire:model.defer="items.{{ $index }}.remarks" type="text" class="form-control" placeholder="Required for credit adjustments">@error("items.$index.remarks")<div class="cm-field-error">{{ $message }}</div>@enderror</td>
                            </tr>
                        @endforeach
                    </tbody></table></div>
                    @error('items')<div class="cm-form-error">{{ $message }}</div>@enderror

                    <div class="cm-section-title">Memo Information</div>
                    <div class="cm-form-grid">
                        <div><label>Memo Date</label><input wire:model.defer="memoDate" type="date" max="{{ now()->toDateString() }}" class="form-control">@error('memoDate')<div class="cm-field-error">{{ $message }}</div>@enderror</div>
                        <div><label>SAP Credit Memo No. <span>Required to complete</span></label><input wire:model.defer="sapReferenceNumber" type="text" class="form-control" placeholder="Enter SAP document number">@error('sapReferenceNumber')<div class="cm-field-error">{{ $message }}</div>@enderror</div>
                        <div class="wide"><label>Internal Notes</label><textarea wire:model.defer="notes" rows="2" class="form-control" placeholder="Approval or processing notes..."></textarea>@error('notes')<div class="cm-field-error">{{ $message }}</div>@enderror</div>
                    </div>
                </div>
                <div class="cm-modal-footer"><div><span>{{ count($items) }} item(s)</span><strong>₱{{ number_format(collect($items)->sum(fn($item) => (float)$item['credit_quantity'] * (float)$item['unit_value']), 2) }} total credit</strong></div><div><button type="button" wire:click="closeMemo" class="btn btn-outline">Cancel</button><button type="button" wire:click="saveDraft" wire:loading.attr="disabled" wire:target="saveDraft,completeMemo" class="btn btn-outline">Save Draft</button><button type="button" wire:click="completeMemo" wire:loading.attr="disabled" wire:target="saveDraft,completeMemo" class="btn btn-primary"><span wire:loading.remove wire:target="completeMemo">Complete Credit Memo</span><span wire:loading wire:target="completeMemo">Completing...</span></button></div></div>
            </div>
        </div>
    @endif
</div>

@once
@push('styles')
    @vite('resources/css/pages/credit-memo-list.css')
@endpush
@endonce
