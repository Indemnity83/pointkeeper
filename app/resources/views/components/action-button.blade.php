{{--
    A labeled button that becomes a square icon on a phone
    (docs/ui/components/action-button.md): a header's add, a toolbar's add
    or Export. The label is the slot and the button's aria-label, so
    the square is still named. `size` is `base` in a header, `sm` in a
    toolbar. Other attributes (href, wire:click, x-on:click, disabled) go
    on the button.
--}}
@props (['icon', 'size' => 'base'])

@php
    $size = match ($size) {
        'sm' => 'sm',
        default => 'base',
    };

    $classes = Flux::classes()
        ->add('max-sm:px-0 max-sm:[&>span]:hidden max-sm:[&>[data-flux-icon]]:ms-0')
        ->add(match ($size) {
            'sm' => 'max-sm:w-8',
            default => 'max-sm:w-10',
        });
@endphp

<flux:button
    :$icon
    :$size
    :aria-label="trim(strip_tags($slot))"
    :data-size="$size"
    {{ $attributes->class($classes) }}
    >{{ $slot }}</flux:button
>
