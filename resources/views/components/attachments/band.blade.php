{{--
    A bordered list's first row (docs/ui/components/attachments.md): its name
    on the section band (x-section-band), with the list's small plus buttons
    on the right, so the list needs no add row. `heading` is the name; the
    slot is the buttons; `wire:sort:ignore` keeps it out of a sortable
    list's drag; other attributes go on the band.
--}}
@props (['heading'])

<li
    class="overflow-hidden rounded-t-[calc(var(--radius-md)-1px)]"
    {{ $attributes->only('wire:sort:ignore') }}
>
    <x-section-band
        :$heading
        {{ $attributes->except('wire:sort:ignore') }}
        >{{ $slot }}</x-section-band
    >
</li>
