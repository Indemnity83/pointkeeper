{{-- A count chip, for tab labels. Always zinc: a count is information, not a state. A class it's given joins its own. --}}
@props (['value'])

<flux:badge
    size="sm"
    color="zinc"
    inset="top bottom"
    {{ $attributes->class('tabular-nums') }}
>
    {{ $value }}
</flux:badge>
