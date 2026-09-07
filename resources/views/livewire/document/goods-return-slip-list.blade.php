<div class="grs-page">
    <div class="grs-page-header">
        <div>
            <h1>Goods Return Slips</h1>
            <p>Receive pulled-out items, reconcile warehouse quantities, and generate the GRS.</p>
        </div>
    </div>

    @if(session()->has('success'))
        <div class="grs-alert grs-alert-success">{{ session('success') }}</div>
    @endif

    @if(session()->has('error'))
        <div class="grs-alert grs-alert-error">{{ session('error') }}</div>
    @endif

    <div class="grs-tabs" role="tablist" aria-label="Goods return slip status">
        <button type="button" wire:click="setTab('awaiting')" class="grs-tab {{ $tab === 'awaiting' ? 'active' : '' }}">
            Awaiting Receipt <span>{{ $counts['awaiting'] }}</span>
        </button>
        <button type="button" wire:click="setTab('draft')" class="grs-tab {{ $tab === 'draft' ? 'active' : '' }}">
            Drafts <span>{{ $counts['draft'] }}</span>
        </button>
        <button type="button" wire:click="setTab('completed')" class="grs-tab {{ $tab === 'completed' ? 'active' : '' }}">
            Completed <span>{{ $counts['completed'] }}</span>
        </button>
    </div>

    <div class="card grs-filter-card">
        <div class="grs-search-wrap">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input wire:model.debounce.500ms="search" type="search" class="form-control" placeholder="Search POA, GRS, SO, DO or customer...">
        </div>

        @if($tab !== 'awaiting')
            <select wire:model="warehouseFilter" class="form-control grs-warehouse-filter">
                <option value="">All warehouses</option>
                @foreach($warehouses as $warehouseOption)
                    <option value="{{ $warehouseOption }}">{{ $warehouseOption }}</option>
                @endforeach
            </select>
        @endif

        <select wire:model="perPage" class="form-control grs-row-filter">
            <option value="10">10 rows</option>
            <option value="25">25 rows</option>
            <option value="50">50 rows</option>
        </select>

        <button type="button" wire:click="clearFilters" class="btn btn-outline">Clear</button>
    </div>

    <div class="card grs-table-card">
        <div class="grs-table-scroll">
            <table class="grs-table">
                <thead>
                    <tr>
                        <th>{{ $tab === 'completed' ? 'GRS / POA Number' : 'POA Number' }}</th>
                        <th>Source SO / DO</th>
                        <th>Returned From</th>
                        <th>Pullout</th>
                        <th class="text-right">Expected</th>
                        @if($tab !== 'awaiting')
                            <th class="text-right">Received</th>
                        @endif
                        <th>Warehouse</th>
                        <th>Status</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $record)
                        <tr wire:key="grs-row-{{ $record->poa_id }}">
                            <td>
                                @if($record->grs_number)
                                    <div class="grs-number">{{ $record->grs_number }}</div>
                                @endif
                                <div class="grs-poa-number">{{ $record->poa_number }}</div>
                            </td>
                            <td>
                                <div class="grs-so-number">{{ $record->replacement_so_number ?: '—' }}</div>
                                <div class="grs-secondary">{{ $record->replacement_do_number ?: 'No DO number' }}</div>
                            </td>
                            <td>
                                <strong>{{ $record->customer_name ?: 'N/A' }}</strong>
                                @if($record->bp_code)
                                    <div class="grs-secondary">BP {{ str_pad((string) $record->bp_code, 10, '0', STR_PAD_LEFT) }}</div>
                                @endif
                            </td>
                            <td>
                                <div>{{ $record->actual_pullout_at ? \Illuminate\Support\Carbon::parse($record->actual_pullout_at)->format('M d, Y') : 'Not recorded' }}</div>
                                <div class="grs-secondary">{{ $record->scheduled_pullout_date ? 'Scheduled ' . \Illuminate\Support\Carbon::parse($record->scheduled_pullout_date)->format('M d, Y') : 'Warehouse to confirm' }}</div>
                            </td>
                            <td class="text-right grs-quantity">{{ number_format((float) ($record->expected_quantity ?? 0), 3) }}</td>
                            @if($tab !== 'awaiting')
                                <td class="text-right grs-quantity">{{ number_format((float) ($record->received_quantity ?? 0), 3) }}</td>
                            @endif
                            <td>{{ $record->warehouse ?: 'To be selected' }}</td>
                            <td>
                                @if($tab === 'completed')
                                    <span class="grs-status {{ $record->has_exceptions ? ($record->receipt_outcome ?: 'exception') : 'completed' }}"><i></i>{{ $record->has_exceptions ? ucfirst($record->receipt_outcome ?: 'Exception') : 'Completed' }}</span>
                                @elseif($tab === 'draft')
                                    <span class="grs-status draft"><i></i>Draft receipt</span>
                                @else
                                    <span class="grs-status awaiting"><i></i>Awaiting receipt</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($tab === 'completed')
                                    <a href="{{ route('grs.print', $record->grs_id) }}" target="_blank" rel="noopener" class="grs-action-btn print">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2m-10-4h12v8H6v-8z"/></svg>
                                        Print GRS
                                    </a>
                                @else
                                    <button type="button" wire:click="openReceiving({{ $record->poa_id }})" class="grs-action-btn receive">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5-3.5L12 2 4 6.5v5c0 5 3.4 8.7 8 10.5 4.6-1.8 8-5.5 8-10.5v-5z"/></svg>
                                        {{ $tab === 'draft' ? 'Continue Draft' : 'Receive Items' }}
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $tab === 'awaiting' ? 8 : 9 }}" class="grs-empty-state">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7h-9m9 0l-3-3m3 3l-3 3M4 17h9m-9 0l3-3m-3 3l3 3M5 4h6a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2z"/></svg>
                                <strong>No {{ str_replace('_', ' ', $tab) }} GRS records found.</strong>
                                <span>Try another tab or clear the current filters.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($records->hasPages())
            <div class="grs-pagination">{{ $records->links() }}</div>
        @endif
    </div>

    @if($showReceivingModal)
        <div class="grs-modal-backdrop" wire:key="grs-receiving-modal">
            <div class="grs-modal" role="dialog" aria-modal="true" aria-labelledby="grs-modal-title">
                <div class="grs-modal-header">
                    <div>
                        <h2 id="grs-modal-title">Receive Items and Create GRS</h2>
                        <p>Confirm the quantities physically received by the warehouse.</p>
                    </div>
                    <button type="button" wire:click="closeReceiving" class="grs-modal-close" aria-label="Close">&times;</button>
                </div>

                <div class="grs-modal-body">
                    <div class="grs-meta-grid">
                        <div><span>POA Number</span><strong class="grs-poa-number">{{ $selectedPoa['poa_number'] ?? '' }}</strong></div>
                        <div><span>Source SO</span><strong>{{ $selectedPoa['replacement_so_number'] ?? '—' }}</strong></div>
                        <div><span>Source DO</span><strong>{{ $selectedPoa['replacement_do_number'] ?? '—' }}</strong></div>
                        <div><span>Returned From</span><strong>{{ $selectedPoa['customer_name'] ?? 'N/A' }}</strong></div>
                    </div>

                    <div class="grs-modal-section-title">Item Reconciliation</div>
                    <div class="grs-table-scroll grs-receiving-scroll">
                        <table class="grs-table grs-receiving-table">
                            <thead>
                                <tr>
                                    <th>Material</th>
                                    <th>Description</th>
                                    <th>UoM</th>
                                    <th class="text-right">POA Qty</th>
                                    <th>Received Qty</th>
                                    <th>Condition</th>
                                    <th>Disposition</th>
                                    <th class="text-right">Variance</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($items as $index => $item)
                                    <tr wire:key="grs-item-{{ $item['poa_item_id'] }}">
                                        <td class="grs-so-number">{{ $item['material_code'] }}</td>
                                        <td class="grs-item-description">{{ $item['material_description'] }}</td>
                                        <td>{{ $item['unit_of_measure'] }}</td>
                                        <td class="text-right grs-quantity">{{ number_format((float) $item['expected_quantity'], 3) }}</td>
                                        <td>
                                            <input wire:model.debounce.400ms="items.{{ $index }}.received_quantity" type="number" min="0" max="{{ $item['expected_quantity'] }}" step="0.001" class="form-control grs-qty-input">
                                            @error("items.$index.received_quantity") <div class="grs-field-error">{{ $message }}</div> @enderror
                                        </td>
                                        <td>
                                            <select wire:model.defer="items.{{ $index }}.item_condition" class="form-control grs-item-select">
                                                @foreach($conditionOptions as $condition)
                                                    <option value="{{ $condition }}">{{ $condition }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <select wire:model.defer="items.{{ $index }}.disposition" class="form-control grs-item-select">
                                                @foreach($dispositionOptions as $disposition)
                                                    <option value="{{ $disposition }}">{{ $disposition }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="text-right grs-quantity">
                                            {{ number_format((float) $item['received_quantity'] - (float) $item['expected_quantity'], 3) }}
                                        </td>
                                    </tr>
                                    <tr class="grs-item-remarks-row">
                                        <td colspan="8">
                                            <input wire:model.defer="items.{{ $index }}.remarks" type="text" class="form-control" placeholder="Required for shortages, damage, rejection, or non-standard disposition">
                                            @error("items.$index.remarks") <div class="grs-field-error">{{ $message }}</div> @enderror
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @error('items') <div class="grs-form-error">{{ $message }}</div> @enderror

                    <div class="grs-modal-section-title">Receiving Information</div>
                    <div class="grs-form-grid">
                        <div>
                            <label>Warehouse</label>
                            <input wire:model.defer="warehouse" type="text" class="form-control" placeholder="e.g. Tambo Warehouse">
                            @error('warehouse') <div class="grs-field-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label>Received By</label>
                            <input wire:model.defer="receivedBy" type="text" class="form-control">
                            @error('receivedBy') <div class="grs-field-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label>Received Date</label>
                            <input wire:model.defer="receivedDate" type="date" max="{{ now()->toDateString() }}" class="form-control">
                            @error('receivedDate') <div class="grs-field-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label>Warehouse Reference</label>
                            <input wire:model.defer="warehouseReference" type="text" class="form-control" placeholder="Gate pass / receiving no.">
                            @error('warehouseReference') <div class="grs-field-error">{{ $message }}</div> @enderror
                        </div>
                        <div class="grs-form-wide">
                            <label>Receiving Remarks</label>
                            <textarea wire:model.defer="remarks" class="form-control" rows="2" placeholder="Overall receipt or discrepancy remarks..."></textarea>
                            @error('remarks') <div class="grs-field-error">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>

                <div class="grs-modal-footer">
                    <div class="grs-modal-summary">
                        <span>{{ count($items) }} item{{ count($items) === 1 ? '' : 's' }}</span>
                        <strong>{{ number_format(collect($items)->sum('received_quantity'), 3) }} of {{ number_format(collect($items)->sum('expected_quantity'), 3) }} received</strong>
                        @php($remainingQuantity = max(0, (float) collect($items)->sum('expected_quantity') - (float) collect($items)->sum('received_quantity')))
                        <small>{{ $remainingQuantity > 0 ? number_format($remainingQuantity, 3).' unit(s) will be recorded as a shortage.' : 'Confirming locks the receipt and makes it available for Credit Memo processing.' }}</small>
                    </div>
                    <div class="grs-modal-actions">
                        <button type="button" wire:click="closeReceiving" class="btn btn-outline">Cancel</button>
                        <button type="button" wire:click="saveDraft" wire:loading.attr="disabled" wire:target="saveDraft,completeGrs" class="btn btn-outline">
                            Save Draft
                        </button>
                        <button type="button" wire:click="completeGrs" wire:loading.attr="disabled" wire:target="saveDraft,completeGrs" class="btn btn-primary">
                            <span wire:loading.remove wire:target="completeGrs">Confirm Receipt &amp; Create GRS</span>
                            <span wire:loading wire:target="completeGrs">Creating GRS...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

@once
@push('styles')
    @vite('resources/css/pages/goods-return-slip-list.css')
@endpush
@endonce
