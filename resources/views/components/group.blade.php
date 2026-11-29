{{--
    A block of a one-page record (docs/ui/components/group.md): its facts or
    rows in a bordered group whose top row is the gray band naming it
    (x-section-band, `heading`), with the block's adds or actions (`band`)
    on the band's right. The slot is the block, padded inside the border,
    or `flush` for a block that pads its own rows edge to edge (an x-details
    inset). A form's save goes in `footer`, at the bottom right under a thin
    rule; wrap the group in the form so the save submits it. Other
    attributes go on the group.
--}}
@props (['heading', 'flush' => false])

@php
    $block = match ((bool) $flush) {
        true => '',
        false => 'p-4',
    };
@endphp

<section
    {{ $attributes->class('rounded-md border border-zinc-200 dark:border-white/10 [&_[data-flux-cell]]:border-zinc-100 dark:[&_[data-flux-cell]]:border-white/10 [&_[data-flux-column]]:border-zinc-100 dark:[&_[data-flux-column]]:border-white/10') }}
>
    <div
        class="overflow-hidden rounded-t-[calc(var(--radius-md)-1px)]"
        data-band
    >
        <x-section-band :$heading>{{ $band ?? '' }}</x-section-band>
    </div>
    <div class="{{ $block }}">{{ $slot }}</div>
    @isset ($footer)
        <div
            class="flex items-center justify-end gap-3 border-t border-zinc-200 px-4 py-3 dark:border-white/10"
            data-footer
        >
            {{ $footer }}
        </div>
    @endisset
</section>
