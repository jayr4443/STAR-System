{{--
    Reusable confirmation / warning dialog.

    This is the "icon + title/subtitle + info callout + footer buttons"
    pattern that was previously copy-pasted (with only colors, copy and
    wire:click targets changed) across several list views — e.g. the
    Cancel Booking / Delete DO / Void Booking dialogs in booking-list,
    and the Void DO / Void Booking dialogs in picklist-list.

    Props:
        close      (string) Livewire method called on backdrop click and
                             wire'd to the default "Cancel/Go Back" button.
        title      (string) Dialog title.
        subtitle   (string) Supporting line under the title.
        titleColor (string) Optional title color override (e.g. '#DC2626').
        iconBg     (string) Background color behind the icon circle.
        maxWidth   (string) Modal width. Default: 420px.
        cancelLabel(string) Label for the built-in cancel button. Default: "Cancel".

    Slots:
        icon    Required. The SVG icon markup shown in the icon circle.
        info    Optional. Renders inside a highlighted callout box — pass a
                `variant` via the `info-variant` prop ('red' or 'yellow').
        default Optional. Extra body content (notices, a reason textarea, etc.)
                rendered between the info box and the footer.
        footer  Required. The action buttons — usually a "Go back/Cancel"
                outline button wired to the `close` method, plus one
                confirming action button. The component doesn't assume how
                many buttons there are or what they do, since wording and
                the confirming action differ per use case, so just write
                them the same way you would inside a plain <div class="modal-footer">.

    Example (mirrors the old "Cancel Booking" modal in booking-list):

        <x-confirm-modal
            close="closeCancelModal"
            title="Cancel Booking"
            title-color="#DC2626"
            subtitle="This will permanently delete the booking and all associated records."
            icon-bg="#FEE2E2"
        >
            <x-slot:icon>
                <svg width="20" height="20" fill="none" stroke="#DC2626" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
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
--}}
@props([
    'close' => null,
    'title' => '',
    'subtitle' => '',
    'titleColor' => null,
    'iconBg' => '#FEE2E2',
    'maxWidth' => '420px',
])

<x-modal :close="$close" :max-width="$maxWidth">
    <div class="modal-icon-row">
        <div class="modal-icon" style="background:{{ $iconBg }};">
            {{ $icon }}
        </div>
        <div>
            <div class="modal-title" @if($titleColor) style="color:{{ $titleColor }};" @endif>{{ $title }}</div>
            @if($subtitle)
                <div class="modal-subtitle">{!! $subtitle !!}</div>
            @endif
        </div>
    </div>

    @isset($info)
        <div class="modal-info {{ $info->attributes->get('variant') ? 'modal-info--'.$info->attributes->get('variant') : '' }}">
            {{ $info }}
        </div>
    @endisset

    {{ $slot }}

    <div class="modal-footer">
        {{ $footer }}
    </div>
</x-modal>
