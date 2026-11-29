{{--
    A state in a list or a table (docs/ui/components/status-dot.md): a small
    dot beside its word, in the size and color of the text around it. `for`
    is the enum or model whose state it shows; its word and the dot's color
    come from App\View\Components\StatusBadge, as a badge's do, and the
    color it resolved to is its data-status-color. The slot, when given,
    says more than the state's own label.
--}}
@props (['for' => null])

@php
    $state = new \App\View\Components\StatusBadge($for);
    $color = $state->color ?? 'zinc';

    $dot = match ($color) {
        'green' => 'bg-green-500',
        'amber' => 'bg-amber-500',
        'orange' => 'bg-orange-500',
        'blue' => 'bg-blue-500',
        'red' => 'bg-red-500',
        default => 'bg-zinc-400',
    };
@endphp

<span
    {{ $attributes->merge(['data-status-color' => $color])->class('inline-flex items-center gap-x-1.5') }}
    ><span class="{{ $dot }} size-1.5 shrink-0 rounded-full"></span
    >{{ $slot->isEmpty() ? __($state->label ?? '') : $slot }}</span
>
