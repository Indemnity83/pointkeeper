{{--
    The left-aligned description list (docs/ui/components/details.md): a
    label in the left third and its value in the rest, rows divided by
    lines. Its rows are x-details.item. `inset` pads the rows edge to edge
    for a bordered group (x-group flush): Tailwind UI's description list in
    a card.
--}}
@props (['inset' => false])

<dl {{ $attributes->class('divide-y divide-zinc-100 dark:divide-white/10') }}>
    {{ $slot }}
</dl>
