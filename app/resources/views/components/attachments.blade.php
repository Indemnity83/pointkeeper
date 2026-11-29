{{--
    The bordered list (docs/ui/components/attachments.md): a short list in a
    rounded border, usually a section's content. `variant` is `default`, or
    `danger` for a Danger Zone, outlined in red. `flush` drops its border
    for a list inside a group that draws one (Questions in its
    x-toolbar.group). Its rows are x-attachments.band, first, and
    x-attachments.item.
--}}
@props (['variant' => 'default', 'flush' => false])

@php
    $classes = Flux::classes()
        ->add('divide-y')
        ->add(match ((bool) $flush) {
            true => '',
            false => 'rounded-md border',
        })
        ->add(match ($variant) {
            'danger' => 'divide-red-500/20 border-red-500/50 dark:divide-red-400/15 dark:border-red-400/40',
            default => 'divide-zinc-100 border-zinc-200 dark:divide-white/5 dark:border-white/10',
        });
@endphp

<ul
    role="list"
    {{ $attributes->class($classes) }}
>
    {{ $slot }}
</ul>
