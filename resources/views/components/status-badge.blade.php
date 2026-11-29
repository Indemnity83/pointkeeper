@if ($label)
    <flux:badge
        :color="$color"
        size="sm"
        inset="top bottom"
        {{ $attributes }}
    >
        {{ __($label) }}
    </flux:badge>
@endif
