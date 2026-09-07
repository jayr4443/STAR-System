<div class="zret-page">
    <div class="zret-page-header">
        <div>
            <div class="zret-eyebrow">DPC · ZRET</div>
            <h1>Customer Returns</h1>
            <p>View and manage returns from the original DR or SI through POA, warehouse receipt, and credit memo.</p>
        </div>
        <button type="button" wire:click="openReturnModal" class="btn btn-primary zret-new-button">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            New Return
        </button>
    </div>

    @if(session()->has('success'))
        <div class="zret-alert success">{{ session('success') }}</div>
    @endif
    @if(session()->has('error'))
        <div class="zret-alert error">{{ session('error') }}</div>
    @endif

    @php
        $workflowStage = match ($tab) {
            'poa_created' => 3,
            'received' => 4,
            default => 1,
        };
        $workflowSteps = [
            1 => ['Return Filed', 'DR or SI return recorded'],
            2 => ['POA Created', 'Customer pullout authorized'],
            3 => ['Warehouse Receipt / GRS', 'Items pulled out and received'],
            4 => ['Credit Memo', 'Ready for DPC processing'],
        ];
    @endphp
    <div class="zret-workflow" aria-label="Customer return workflow">
        <div class="zret-workflow-header">
            <div><span>Return workflow</span><strong>From filing to customer credit</strong></div>
            <small>Current stage: <b>{{ $workflowSteps[$workflowStage][0] }}</b></small>
        </div>
        <div class="zret-workflow-grid">
            @foreach($workflowSteps as $number => [$label, $description])
                @php
                    $stepState = $number < $workflowStage ? 'completed' : ($number === $workflowStage ? 'current' : 'upcoming');
                @endphp
                <div class="zret-workflow-step {{ $stepState }}" @if($stepState === 'current') aria-current="step" @endif>
                    <span class="zret-workflow-marker" aria-hidden="true">{{ $stepState === 'completed' ? '✓' : $number }}</span>
                    <div class="zret-workflow-copy">
                        <small>Step {{ $number }}</small>
                        <strong>{{ $label }}</strong>
                        <p>{{ $description }}</p>
                    </div>
                    <em>{{ $stepState === 'completed' ? 'Complete' : ($stepState === 'current' ? 'Current' : 'Upcoming') }}</em>
                </div>
            @endforeach
        </div>
    </div>

    <div class="zret-tabs" role="tablist" aria-label="Customer return status">
        <button type="button" wire:click="setTab('filed')" class="zret-tab {{ $tab === 'filed' ? 'active' : '' }}">Return Filed <span>{{ $counts['filed'] }}</span></button>
        <button type="button" wire:click="setTab('poa_created')" class="zret-tab {{ $tab === 'poa_created' ? 'active' : '' }}">Awaiting Pullout <span>{{ $counts['poa_created'] }}</span></button>
        <button type="button" wire:click="setTab('received')" class="zret-tab {{ $tab === 'received' ? 'active' : '' }}">Ready for Credit Memo <span>{{ $counts['received'] }}</span></button>
    </div>

    <div class="card zret-filter-card">
        <div class="zret-search">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input wire:model.debounce.400ms="search" type="search" class="form-control" placeholder="Search ZRET, DR, SI, customer, POA or GRS...">
        </div>
        <select wire:model="perPage" class="form-control zret-per-page">
            <option value="10">10 rows</option>
            <option value="25">25 rows</option>
            <option value="50">50 rows</option>
        </select>
        <button type="button" wire:click="clearFilters" class="btn btn-outline">Clear</button>
    </div>

    <div class="card zret-table-card">
        <div class="zret-table-scroll">
            <table class="zret-table">
                <thead>
                    <tr>
                        <th>Return No.</th>
                        <th>Customer</th>
                        <th>Reference SI/DR</th>
                        <th>Items</th>
                        <th>Filed Date</th>
                        <th>Current Status</th>
                        <th>Owner</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $record)
                        @php($lifecycle = \App\Services\ZretReturnLifecycle::resolve($record))
                        <tr wire:key="zret-{{ $record->id }}">
                            <td>
                                <a href="{{ route('zret.show', $record->id) }}" class="zret-number">{{ $record->zret_number }}</a>
                                <div class="zret-secondary">{{ $record->pull_out_reason_code ?: 'No reason code' }}</div>
                            </td>
                            <td>
                                <strong>{{ $record->customer_name ?: 'N/A' }}</strong>
                                @if($record->bp_code)<div class="zret-secondary">BP {{ str_pad((string) $record->bp_code, 10, '0', STR_PAD_LEFT) }}</div>@endif
                            </td>
                            <td>
                                <strong>{{ $record->reference_type }} {{ $record->reference_number }}</strong>
                                <div class="zret-secondary">SO {{ $record->so_number ?: '—' }}</div>
                                @if($record->do_number)<div class="zret-secondary">DO {{ $record->do_number }}</div>@endif
                            </td>
                            <td>
                                <strong>{{ $record->item_count }} item(s)</strong>
                                <div class="zret-secondary">{{ number_format((float) $record->return_quantity, 3) }} unit(s)</div>
                                <div class="zret-secondary">₱{{ number_format((float) $record->return_value, 2) }}</div>
                            </td>
                            <td>
                                <strong>{{ \Illuminate\Support\Carbon::parse($record->return_date)->format('M d, Y') }}</strong>
                                @if($record->filed_at)<div class="zret-secondary">{{ \Illuminate\Support\Carbon::parse($record->filed_at)->format('h:i A') }}</div>@endif
                            </td>
                            <td>
                                <span class="zret-status {{ str_replace('_', '-', $lifecycle['key']) }}">
                                    {{ $lifecycle['label'] }}
                                </span>
                                @if($record->poa_number)
                                    <div class="zret-status-doc"><a href="{{ route('poa.print', $record->poa_id) }}" target="_blank" rel="noopener">POA {{ $record->poa_number }}</a></div>
                                @endif
                                @if($record->grs_number)
                                    <div class="zret-secondary">GRS {{ $record->grs_number }}</div>
                                @endif
                            </td>
                            <td>
                                <strong class="zret-filed-by">{{ $record->assigned_to_name ?: 'Unassigned' }}</strong>
                                <div class="zret-secondary">Filed by {{ $record->filed_by_name ?: 'Unknown' }}</div>
                            </td>
                            <td class="text-center">
                                <div class="zret-row-actions">
                                    @if($record->status === \App\Models\ZretReturn::STATUS_FILED)
                                        <button type="button" wire:click="openPoaModal({{ $record->id }})" class="zret-action primary">Create POA</button>
                                    @elseif($record->status === \App\Models\ZretReturn::STATUS_POA_CREATED)
                                        @if(empty($record->actual_pullout_at))
                                            <a href="{{ route('zret.show', $record->id) }}" class="zret-action primary">Confirm Pullout</a>
                                        @else
                                            @can('manage-grs')
                                                <a href="{{ route('grs.index', ['tab' => $record->grs_id ? 'draft' : 'awaiting', 'search' => $record->poa_number]) }}" class="zret-action primary">{{ $record->grs_id ? 'Continue GRS' : 'Receive Items' }}</a>
                                            @else
                                                <a href="{{ route('poa.print', $record->poa_id) }}" target="_blank" rel="noopener" class="zret-action primary">Print POA</a>
                                            @endcan
                                        @endif
                                    @elseif($record->status === \App\Models\ZretReturn::STATUS_RECEIVED)
                                        @if($record->credit_memo_status === 'completed')
                                            <a href="{{ route('credit-memos.print', $record->credit_memo_id) }}" target="_blank" rel="noopener" class="zret-action primary">Print Credit Memo</a>
                                        @else
                                            <a href="{{ route('credit-memos.index', ['tab' => $record->credit_memo_id ? 'draft' : 'ready', 'search' => $record->zret_number]) }}" class="zret-action primary">{{ $record->credit_memo_id ? 'Continue Credit Memo' : 'Process Credit Memo' }}</a>
                                        @endif
                                    @else
                                        <span class="zret-muted">No action available</span>
                                    @endif

                                    @if($record->poa_id && ($record->status !== \App\Models\ZretReturn::STATUS_POA_CREATED || auth()->user()->can('manage-grs')))
                                        <details class="zret-action-menu">
                                            <summary aria-label="More actions for {{ $record->zret_number }}" title="More actions">•••</summary>
                                            <div>
                                                <a href="{{ route('poa.print', $record->poa_id) }}" target="_blank" rel="noopener">Print POA</a>
                                                @can('manage-grs')
                                                    @if($record->grs_id && $record->grs_completed_at)
                                                        <a href="{{ route('grs.print', $record->grs_id) }}" target="_blank" rel="noopener">Print GRS</a>
                                                    @endif
                                                @endcan
                                            </div>
                                        </details>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8">
                            <div class="zret-empty">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M9 7h6m-6 4h6m-6 4h3M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z"/></svg>
                                <strong>No returns in this stage</strong>
                                <span>{{ $tab === 'filed' ? 'Use “New Return” to start from a completed DR or SI.' : 'Records move here automatically as the return progresses.' }}</span>
                            </div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($records->hasPages())<div class="zret-pagination">{{ $records->links() }}</div>@endif
    </div>

    @if($showReturnModal)
        <div class="zret-modal-backdrop" wire:click.self="closeReturnModal">
            <div class="zret-modal zret-return-modal" role="dialog" aria-modal="true" aria-labelledby="zret-modal-title">
                <div class="zret-modal-header">
                    <div><span class="zret-modal-kicker">ZRET filing</span><h2 id="zret-modal-title">Create Customer Return</h2></div>
                    <button type="button" wire:click="closeReturnModal" class="zret-modal-close" aria-label="Close">×</button>
                </div>

                <div class="zret-form-progress">
                    @foreach([1 => 'Find document', 2 => 'Select items', 3 => 'Return details'] as $number => $label)
                        <button type="button" wire:click="backToStep({{ $number }})" class="{{ $formStep === $number ? 'active' : '' }} {{ $formStep > $number ? 'done' : '' }}" {{ $number > $formStep ? 'disabled' : '' }}>
                            <span>{{ $formStep > $number ? '✓' : $number }}</span>{{ $label }}
                        </button>
                    @endforeach
                </div>

                <div class="zret-modal-body">
                    @if($formStep === 1)
                        <section class="zret-step-panel zret-lookup-panel">
                            <div class="zret-step-heading"><strong>Which document is being returned?</strong><span>Use the exact SAP document number.</span></div>
                            <div class="zret-reference-types">
                                <button type="button" wire:click="chooseReferenceType('DR')" class="{{ $referenceType === 'DR' ? 'active' : '' }}"><strong>DR</strong><span>Delivery Receipt / DO</span></button>
                                <button type="button" wire:click="chooseReferenceType('SI')" class="{{ $referenceType === 'SI' ? 'active' : '' }}"><strong>SI</strong><span>Sales Invoice / SO</span></button>
                            </div>
                            <label class="zret-field-label">{{ $referenceType }} number</label>
                            <div class="zret-lookup-control">
                                <input wire:model.defer="referenceNumber" wire:keydown.enter="lookupReference" type="text" class="form-control" placeholder="{{ $referenceType === 'DR' ? 'Enter DR or DO number' : 'Enter SI or SO number' }}" autofocus>
                                <button type="button" wire:click="lookupReference" wire:loading.attr="disabled" wire:target="lookupReference" class="btn btn-primary">
                                    <span wire:loading.remove wire:target="lookupReference">Find document</span><span wire:loading wire:target="lookupReference">Searching...</span>
                                </button>
                            </div>
                            @error('referenceNumber')<div class="zret-field-error">{{ $message }}</div>@enderror
                            <div class="zret-lookup-tip"><strong>Tip:</strong> You can use the system-generated DR/SI number or the linked DO/SO number.</div>
                        </section>
                    @elseif($formStep === 2)
                        <section class="zret-step-panel">
                            <div class="zret-document-summary">
                                <div><span>Customer</span><strong>{{ $documentSummary['customer_name'] ?? 'N/A' }}</strong><small>{{ !empty($documentSummary['bp_code']) ? 'BP '.str_pad((string) $documentSummary['bp_code'], 10, '0', STR_PAD_LEFT) : '' }}</small></div>
                                <div><span>Sales document</span><strong>SI / SO {{ $documentSummary['so_number'] ?? '—' }}</strong><small>DR / DO {{ $documentSummary['do_number'] ?? '—' }}</small></div>
                                <div><span>Completed</span><strong>{{ $documentSummary['completed_at'] ?? '—' }}</strong><small>{{ $documentSummary['pillar'] ?? '' }}</small></div>
                            </div>
                            <div class="zret-step-heading inline"><div><strong>Select the items being returned</strong><span>Available quantity already subtracts earlier ZRET filings.</span></div><button type="button" wire:click="backToStep(1)" class="zret-text-button">Change document</button></div>
                            @error('items')<div class="zret-field-error block">{{ $message }}</div>@enderror
                            <div class="zret-item-table-wrap">
                                <table class="zret-item-table">
                                    <thead><tr><th>Material</th><th class="num">Sold</th><th class="num">Previously filed</th><th class="num">Available</th><th class="return-col">Return quantity</th><th>Item remarks</th></tr></thead>
                                    <tbody>
                                        @foreach($items as $index => $item)
                                            <tr wire:key="zret-form-item-{{ $item['booking_item_id'] }}">
                                                <td><strong>{{ $item['material_code'] }}</strong><span>{{ $item['material_description'] }}</span><small>{{ $item['unit_of_measure'] }}</small></td>
                                                <td class="num">{{ number_format($item['original_quantity'], 3) }}</td>
                                                <td class="num">{{ number_format($item['returned_quantity'], 3) }}</td>
                                                <td class="num available">{{ number_format($item['available_quantity'], 3) }}</td>
                                                <td class="return-col">
                                                    <div class="zret-qty-control"><input wire:model.defer="items.{{ $index }}.return_quantity" type="number" min="0" max="{{ $item['available_quantity'] }}" step="0.001" class="form-control"><button type="button" wire:click="useFullAvailableQuantity({{ $index }})">All</button><button type="button" wire:click="clearItemQuantity({{ $index }})">×</button></div>
                                                    @error("items.$index.return_quantity")<div class="zret-field-error">{{ $message }}</div>@enderror
                                                </td>
                                                <td><input wire:model.defer="items.{{ $index }}.remarks" type="text" class="form-control" placeholder="Optional line reason"></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    @else
                        <section class="zret-step-panel">
                            <div class="zret-review-banner"><span>Ready to file</span><strong>{{ collect($items)->filter(fn($item) => (float)($item['return_quantity'] ?? 0) > 0)->count() }} item(s) · {{ number_format(collect($items)->sum(fn($item) => (float)($item['return_quantity'] ?? 0)), 3) }} unit(s)</strong><small>{{ $referenceType }} {{ $referenceNumber }} · {{ $documentSummary['customer_name'] ?? '' }}</small></div>
                            <div class="zret-form-grid">
                                <div><label>Pullout Reason <em>*</em></label><select wire:model.defer="pullOutReasonId" class="form-control"><option value="">Select a reason</option>@foreach($reasons as $reason)<option value="{{ $reason->id }}">{{ $reason->pull_out_reason_code }} — {{ $reason->description }}</option>@endforeach</select>@error('pullOutReasonId')<div class="zret-field-error">{{ $message }}</div>@enderror</div>
                                <div><label>Return Filing Date <em>*</em></label><input wire:model.defer="returnDate" type="date" max="{{ now()->toDateString() }}" class="form-control">@error('returnDate')<div class="zret-field-error">{{ $message }}</div>@enderror</div>
                                <div class="wide"><label>Customer-facing Return Notes</label><textarea wire:model.defer="customerNotes" rows="3" class="form-control" placeholder="Reason or details that may appear on return documents..."></textarea>@error('customerNotes')<div class="zret-field-error">{{ $message }}</div>@enderror</div>
                                <div class="wide"><label>Internal DPC Notes</label><textarea wire:model.defer="internalNotes" rows="2" class="form-control" placeholder="Internal coordination notes (not for customer printouts)..."></textarea>@error('internalNotes')<div class="zret-field-error">{{ $message }}</div>@enderror</div>
                            </div>
                            <div class="zret-info-note"><strong>ZRET and POA stay separate.</strong> Filing this return records the request. You will create the POA from the queue after pullout scheduling is confirmed.</div>
                        </section>
                    @endif
                </div>

                <div class="zret-modal-footer">
                    <button type="button" wire:click="closeReturnModal" class="btn btn-outline">Cancel</button>
                    <div>
                        @if($formStep > 1)<button type="button" wire:click="backToStep({{ $formStep - 1 }})" class="btn btn-outline">Back</button>@endif
                        @if($formStep === 2)<button type="button" wire:click="continueToDetails" class="btn btn-primary">Continue to details</button>@endif
                        @if($formStep === 3)<button type="button" wire:click="fileReturn" wire:loading.attr="disabled" wire:target="fileReturn" class="btn btn-primary"><span wire:loading.remove wire:target="fileReturn">File Return (ZRET)</span><span wire:loading wire:target="fileReturn">Filing return...</span></button>@endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if($showPoaModal)
        <div class="zret-modal-backdrop" wire:click.self="closePoaModal">
            <div class="zret-modal zret-poa-modal" role="dialog" aria-modal="true">
                <div class="zret-modal-header"><div><span class="zret-modal-kicker">Next workflow step</span><h2>Create Pullout Authorization</h2></div><button type="button" wire:click="closePoaModal" class="zret-modal-close">×</button></div>
                <div class="zret-modal-body">
                    <div class="zret-poa-summary"><span>ZRET</span><strong>{{ $selectedZret['zret_number'] ?? '' }}</strong><small>{{ $selectedZret['reference_type'] ?? '' }} {{ $selectedZret['reference_number'] ?? '' }} · {{ $selectedZret['customer_name'] ?? '' }}</small></div>
                    <div class="zret-form-grid one-column"><div><label>Scheduled Pullout Date <span class="zret-optional">Optional</span></label><input wire:model.defer="scheduledPulloutDate" type="date" min="{{ now()->toDateString() }}" class="form-control">@error('scheduledPulloutDate')<div class="zret-field-error">{{ $message }}</div>@enderror</div></div>
                    @error('selectedZretId')<div class="zret-field-error block">{{ $message }}</div>@enderror
                    <div class="zret-info-note"><strong>What happens next?</strong> The POA will use the filed ZRET items and quantities, appear in the warehouse GRS queue, and open in a print-ready window.</div>
                </div>
                <div class="zret-modal-footer"><button type="button" wire:click="closePoaModal" class="btn btn-outline">Cancel</button><button type="button" wire:click="createPoa" wire:loading.attr="disabled" wire:target="createPoa" class="btn btn-primary"><span wire:loading.remove wire:target="createPoa">Create &amp; Open POA</span><span wire:loading wire:target="createPoa">Creating POA...</span></button></div>
            </div>
        </div>
    @endif

    <script>
        document.addEventListener('livewire:load', function () {
            window.addEventListener('open-poa-print', function (event) {
                window.open(event.detail.url, '_blank', 'noopener');
            });
        });
    </script>
</div>

@once
@push('styles')
    @vite('resources/css/pages/zret-return-list.css')
@endpush
@endonce
