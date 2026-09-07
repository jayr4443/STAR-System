{{--
    Generic modal wrapper.

    Renders the shared .modal-backdrop / .modal-box markup so individual
    Livewire views don't need to repeat it. Styling comes from the single
    shared block in resources/views/layouts/app.blade.php.

    Props:
        close     (string) The Livewire method to call when the backdrop
                            (area outside the box) is clicked. Optional —
                            omit to disable click-outside-to-close.
        maxWidth  (string) CSS max-width for the box. Default: 520px.
        large     (bool)   Use the wide "document/detail" variant
                            (.modal-box-large: ~1100px wide, no built-in
                            padding — pair with <x-slot:header> below).

    Visibility is controlled by the caller, e.g. @if($showThing) ... @endif
    around the component — this keeps the Livewire property check explicit
    and matches how the rest of the app already gates modals.

    Slots:
        default   Main modal body.
        header    Optional. Renders a .modal-header row above the body
                   (only meaningful together with large="true", since the
                   default modal-box already has its own padding + title).

    Basic usage:
        @if($showThing)
            <x-modal close="closeThing" max-width="480px">
                <div class="modal-title">Title</div>
                <div class="modal-subtitle">Subtitle</div>
                ... body ...
            </x-modal>
        @endif

    Large/document usage:
        @if($viewBooking)
            <x-modal close="closeView" large>
                <x-slot:header>
                    <div>
                        <div class="modal-title">Booking Details</div>
                        <div class="modal-subtitle">SO {{ $viewBooking->so_number }}</div>
                    </div>
                    <button class="modal-close" wire:click="closeView">&times;</button>
                </x-slot:header>
                ... body ...
            </x-modal>
        @endif
--}}
@props([
    'close' => null,
    'maxWidth' => null,
    'large' => false,
])
<div class="modal-backdrop" @if($close) wire:click.self="{{ $close }}" @endif>
    <div {{ $attributes->class(['modal-box', 'modal-box-large' => $large])->merge($maxWidth ? ['style' => "max-width:{$maxWidth};"] : []) }}>
        @isset($header)
            <div class="modal-header">
                {{ $header }}
            </div>
        @endisset
        {{ $slot }}
    </div>
</div>
