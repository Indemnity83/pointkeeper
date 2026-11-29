{{--
    A destructive act that isn't the last step of its window
    (docs/ui/components/danger-button.md): Remove, Retire, Refund, Delete, a
    ghost button in red at the bottom left of a drawer, opening a
    confirmation. Attributes (wire:click, disabled) go on the button.
--}}
<flux:button
    variant="ghost"
    {{ $attributes->class('text-red-600! dark:text-red-400!') }}
    >{{ $slot }}</flux:button
>
