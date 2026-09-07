@php
    $workflowSteps = [
        1 => ['Return Filed', 'DR or SI recorded'],
        2 => ['POA Created', 'Pullout authorized'],
        3 => ['Pulled Out', 'Released to warehouse'],
        4 => ['Warehouse / GRS', 'Items reconciled'],
        5 => ['Credit Memo', 'DPC processing'],
    ];
    $itemCount = count($items);
    $returnQuantity = collect($items)->sum(fn($item) => (float) $item['return_quantity']);
    $receivedQuantity = collect($items)->sum(fn($item) => (float) $item['received_quantity']);
    $returnValue = collect($items)->sum(fn($item) => (float) $item['total_amount']);
@endphp

<div class="zret-show-page">
    @if(session()->has('success'))<div class="zret-show-alert success">{{ session('success') }}</div>@endif
    @if(session()->has('error'))<div class="zret-show-alert error">{{ session('error') }}</div>@endif

    <a href="{{ route('zret.index') }}" class="zret-show-back">
        <span aria-hidden="true">←</span> Customer Returns
    </a>

    <header class="zret-show-header">
        <div>
            <div class="zret-show-eyebrow">Customer Return · ZRET</div>
            <div class="zret-show-title-row">
                <h1>{{ $return['zret_number'] }}</h1>
                <span class="zret-show-status {{ str_replace(' ', '-', strtolower($displayStatus)) }}">{{ $displayStatus }}</span>
            </div>
            <p>{{ $return['customer_name'] ?: 'Unknown customer' }} · {{ $return['reference_type'] }} {{ $return['reference_number'] }}</p>
        </div>

        <div class="zret-show-primary-action">
            @if($lifecycleKey === 'completed')
                <a href="{{ route('credit-memos.print', $return['credit_memo_id']) }}" target="_blank" rel="noopener" class="btn btn-primary">Print Credit Memo</a>
            @elseif($lifecycleKey === 'credit_memo_draft')
                <a href="{{ route('credit-memos.index', ['tab' => 'draft', 'search' => $return['credit_memo_number']]) }}" class="btn btn-primary">Continue Credit Memo</a>
            @elseif($currentStage === 0)
                <span class="zret-show-no-action">This return is cancelled</span>
            @elseif(empty($return['poa_id']))
                <a href="{{ route('zret.index', ['tab' => 'filed', 'search' => $return['zret_number']]) }}" class="btn btn-primary">Create POA in Queue</a>
            @elseif(empty($return['actual_pullout_at']))
                <button type="button" wire:click="openPulloutConfirmation" class="btn btn-primary">Confirm Pullout</button>
            @elseif(empty($return['grs_id']))
                @can('manage-grs')
                    <a href="{{ route('grs.index', ['tab' => 'awaiting', 'search' => $return['poa_number']]) }}" class="btn btn-primary">Receive Items</a>
                @else
                    <a href="{{ route('poa.print', $return['poa_id']) }}" target="_blank" rel="noopener" class="btn btn-primary">Print POA</a>
                @endcan
            @elseif(empty($return['grs_completed_at']))
                @can('manage-grs')
                    <a href="{{ route('grs.index', ['tab' => 'draft', 'search' => $return['poa_number']]) }}" class="btn btn-primary">Continue GRS</a>
                @else
                    <span class="zret-show-no-action">Warehouse receiving in progress</span>
                @endcan
            @else
                <a href="{{ route('credit-memos.index', ['search' => $return['zret_number']]) }}" class="btn btn-primary">Process Credit Memo</a>
            @endif
        </div>
    </header>

    <section class="zret-show-workflow" aria-label="Progress for {{ $return['zret_number'] }}">
        @foreach($workflowSteps as $number => [$label, $description])
            @php
                $state = $currentStage === 0 ? 'cancelled' : ($number < $currentStage ? 'completed' : ($number === $currentStage ? 'current' : 'upcoming'));
            @endphp
            <div class="zret-show-step {{ $state }}" @if($state === 'current') aria-current="step" @endif>
                <span aria-hidden="true">{{ $state === 'completed' ? '✓' : $number }}</span>
                <div><strong>{{ $label }}</strong><small>{{ $description }}</small></div>
            </div>
            @if(!$loop->last)<div class="zret-show-line {{ $number < $currentStage ? 'completed' : '' }}" aria-hidden="true"></div>@endif
        @endforeach
    </section>

    <section class="zret-show-summary" aria-label="Return summary">
        <article><span>Source Document</span><strong>{{ $return['reference_type'] }} {{ $return['reference_number'] }}</strong><small>SO {{ $return['so_number'] ?: '—' }} @if($return['do_number']) · DO {{ $return['do_number'] }} @endif</small></article>
        <article><span>Returned Items</span><strong>{{ $itemCount }} item(s) · {{ number_format($returnQuantity, 3) }} units</strong><small>₱{{ number_format($returnValue, 2) }} return value</small></article>
        <article><span>Pullout Reason</span><strong>{{ $return['pull_out_reason_code'] ?: 'Not specified' }}</strong><small>{{ $return['reason_description'] ?: 'No description' }}</small></article>
        <article><span>Filed</span><strong>{{ \Illuminate\Support\Carbon::parse($return['return_date'])->format('M d, Y') }}</strong><small>By {{ $return['filed_by_name'] ?: 'Unknown user' }}</small></article>
    </section>

    @if(!empty($return['has_exceptions']))
        <div class="zret-show-exception">
            <strong>Warehouse receipt has exceptions</strong>
            <span>{{ $return['exception_summary'] ?: 'Review the received quantities, condition, and disposition before processing the Credit Memo.' }}</span>
        </div>
    @endif

    <div class="zret-show-layout">
        <main class="zret-show-main">
            <section class="card zret-show-section">
                <div class="zret-show-section-header">
                    <div><h2>Returned Items</h2><p>Compare the filed quantity with the warehouse receipt.</p></div>
                    <span>{{ number_format($receivedQuantity, 3) }} / {{ number_format($returnQuantity, 3) }} received</span>
                </div>
                <div class="zret-show-table-wrap">
                    <table class="zret-show-table">
                        <thead><tr><th>Material</th><th class="num">Original Qty</th><th class="num">Return Qty</th><th class="num">Received Qty</th><th>Condition</th><th>Disposition</th></tr></thead>
                        <tbody>
                            @foreach($items as $item)
                                <tr>
                                    <td><strong>{{ $item['material_code'] }}</strong><span>{{ $item['material_description'] }}</span><small>{{ $item['unit_of_measure'] }} @if($item['remarks']) · {{ $item['remarks'] }} @endif</small></td>
                                    <td class="num">{{ number_format((float) $item['original_quantity'], 3) }}</td>
                                    <td class="num return-qty">{{ number_format((float) $item['return_quantity'], 3) }}</td>
                                    <td class="num received-qty">{{ number_format((float) $item['received_quantity'], 3) }}</td>
                                    <td>{{ $item['condition'] ?: 'Pending receipt' }}</td>
                                    <td>{{ $item['disposition'] ?: 'Pending receipt' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card zret-show-section">
                <div class="zret-show-section-header"><div><h2>Return Information</h2><p>Customer, destination, and filing notes.</p></div></div>
                <dl class="zret-show-details">
                    <div><dt>Customer</dt><dd>{{ $return['customer_name'] ?: 'N/A' }}</dd></div>
                    <div><dt>BP Code</dt><dd>{{ $return['bp_code'] ? str_pad((string) $return['bp_code'], 10, '0', STR_PAD_LEFT) : 'N/A' }}</dd></div>
                    <div><dt>Ship To</dt><dd>{{ $return['ship_to_name'] ?: $return['customer_name'] ?: 'N/A' }}</dd></div>
                    <div><dt>Scheduled Pullout</dt><dd>{{ $return['scheduled_pullout_date'] ? \Illuminate\Support\Carbon::parse($return['scheduled_pullout_date'])->format('M d, Y') : 'Not scheduled' }}</dd></div>
                    <div class="wide"><dt>Customer Notes</dt><dd>{{ $return['customer_notes'] ?: 'No customer-facing notes.' }}</dd></div>
                    <div class="wide"><dt>Internal Notes</dt><dd>{{ $return['internal_notes'] ?: 'No internal notes.' }}</dd></div>
                </dl>
            </section>
        </main>

        <aside class="zret-show-sidebar">
            <section class="card zret-show-section">
                <div class="zret-show-section-header"><div><h2>Documents</h2><p>Documents linked to this return.</p></div></div>
                <div class="zret-show-documents">
                    <article class="available"><div><span>Source {{ $return['reference_type'] }}</span><strong>{{ $return['reference_number'] }}</strong></div><small>Original transaction</small></article>
                    <article class="{{ $return['poa_id'] ? 'available' : '' }}">
                        <div><span>Pullout Authorization</span><strong>{{ $return['poa_number'] ?: 'Not created' }}</strong></div>
                        @if($return['poa_id'])<a href="{{ route('poa.print', $return['poa_id']) }}" target="_blank" rel="noopener">Open</a>@else<small>Upcoming</small>@endif
                    </article>
                    <article class="{{ $return['grs_completed_at'] ? 'available' : '' }}">
                        <div><span>Goods Return Slip</span><strong>{{ $return['grs_number'] ?: ($return['grs_id'] ? 'Draft' : 'Not created') }}</strong></div>
                        @can('manage-grs')
                            @if($return['grs_completed_at'])<a href="{{ route('grs.print', $return['grs_id']) }}" target="_blank" rel="noopener">Open</a>@else<small>{{ $return['grs_id'] ? 'In progress' : 'Upcoming' }}</small>@endif
                        @else
                            <small>{{ $return['grs_completed_at'] ? 'Completed' : ($return['grs_id'] ? 'In progress' : 'Upcoming') }}</small>
                        @endcan
                    </article>
                    <article class="{{ $return['credit_memo_id'] ? 'available' : '' }}"><div><span>Credit Memo</span><strong>{{ $return['credit_memo_number'] ?: 'Not created' }}</strong></div>@if($return['credit_memo_status'] === 'completed')<a href="{{ route('credit-memos.print', $return['credit_memo_id']) }}" target="_blank" rel="noopener">Open</a>@elseif($return['credit_memo_id'])<a href="{{ route('credit-memos.index', ['tab' => 'draft', 'search' => $return['credit_memo_number']]) }}">Continue</a>@else<small>{{ $return['grs_completed_at'] ? 'Ready to process' : 'Upcoming' }}</small>@endif</article>
                </div>
            </section>

            <section class="card zret-show-section">
                <div class="zret-show-section-header"><div><h2>Return Owner</h2><p>Person responsible for the next handoff.</p></div></div>
                <div class="zret-show-assignment">
                    <label for="zret-owner">Assigned To</label>
                    <select id="zret-owner" wire:model.defer="assignedTo" class="form-control">
                        <option value="">Unassigned</option>
                        @foreach($assignees as $assignee)
                            <option value="{{ $assignee['id'] }}">{{ $assignee['name'] }}{{ $assignee['department'] ? ' · '.$assignee['department'] : '' }}</option>
                        @endforeach
                    </select>
                    @error('assignedTo')<div class="zret-show-field-error">{{ $message }}</div>@enderror
                    <button type="button" wire:click="updateAssignment" wire:loading.attr="disabled" wire:target="updateAssignment" class="btn btn-outline">Save Owner</button>
                    @if(!empty($return['assigned_at']))
                        <small>Last assigned {{ \Illuminate\Support\Carbon::parse($return['assigned_at'])->format('M d, Y · h:i A') }}@if($return['assigned_by_name']) by {{ $return['assigned_by_name'] }}@endif</small>
                    @endif
                </div>
            </section>

            <section class="card zret-show-section">
                <div class="zret-show-section-header"><div><h2>Activity</h2><p>Recorded workflow events.</p></div></div>
                <ol class="zret-show-activity">
                    @foreach($activity as $event)
                        <li><span aria-hidden="true"></span><div><strong>{{ $event['title'] }}</strong><p>{{ $event['description'] }}</p><time>{{ \Illuminate\Support\Carbon::parse($event['timestamp'])->format('M d, Y · h:i A') }}</time></div></li>
                    @endforeach
                </ol>
            </section>
        </aside>
    </div>

    @if($showPulloutModal)
        <div class="zret-show-modal-backdrop" wire:click.self="closePulloutConfirmation">
            <div class="zret-show-modal" role="dialog" aria-modal="true" aria-labelledby="pullout-modal-title">
                <div class="zret-show-modal-header">
                    <div><span>Workflow handoff</span><h2 id="pullout-modal-title">Confirm Customer Pullout</h2></div>
                    <button type="button" wire:click="closePulloutConfirmation" aria-label="Close">×</button>
                </div>
                <div class="zret-show-modal-body">
                    <p>Confirm that the items covered by <strong>{{ $return['poa_number'] }}</strong> were physically pulled out and released for delivery to the warehouse.</p>
                    <label for="actual-pullout-at">Actual Pullout Date and Time</label>
                    <input id="actual-pullout-at" wire:model.defer="actualPulloutAt" type="datetime-local" max="{{ now()->format('Y-m-d\TH:i') }}" class="form-control">
                    @error('actualPulloutAt')<div class="zret-show-field-error">{{ $message }}</div>@enderror
                </div>
                <div class="zret-show-modal-footer">
                    <button type="button" wire:click="closePulloutConfirmation" class="btn btn-outline">Cancel</button>
                    <button type="button" wire:click="confirmPullout" wire:loading.attr="disabled" wire:target="confirmPullout" class="btn btn-primary">
                        <span wire:loading.remove wire:target="confirmPullout">Confirm Pullout</span><span wire:loading wire:target="confirmPullout">Confirming...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>

@once
@push('styles')
    @vite('resources/css/pages/zret-return-show.css')
@endpush
@endonce
