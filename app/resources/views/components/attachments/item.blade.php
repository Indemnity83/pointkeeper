{{--
    A bordered list's row (docs/ui/components/attachments.md): `leading` at
    its start, the title, `note` beside it from sm (under it on a phone),
    `meta` a line under them, and `action` at its end. Given `href` or
    `modal` the row opens something instead: its title (an x-row-link)
    stretches over the row, the row lightens on hover, and a chevron takes
    the action's place. Empty parts collapse.
--}}
@props (['href' => null, 'modal' => null])

@php
    $opens = $href !== null || $modal !== null;

    $classes = Flux::classes()
        ->add('relative flex items-center gap-4 py-4 pr-5 pl-4 text-sm/6')
        ->add(match ($opens) {
            true => 'hover:bg-zinc-50 dark:hover:bg-white/5',
            false => '',
        });

    $chevron = match ($opens) {
        true => '',
        false => 'hidden',
    };
@endphp

<li {{ $attributes->class($classes) }}>
    <span
        class="flex shrink-0 items-center gap-2 empty:hidden"
        >{{ $leading ?? '' }}</span
    >
    <div class="min-w-0 flex-1">
        <div class="flex min-w-0 flex-col sm:flex-row sm:gap-2">
            <x-row-link
                :$href
                :$modal
                class="truncate"
                >{{ $slot }}</x-row-link
            >
            <span
                class="text-zinc-400 empty:hidden sm:shrink-0 dark:text-zinc-500"
                >{{ $note ?? '' }}</span
            >
        </div>
        <p class="truncate text-xs/5 text-zinc-500 empty:hidden dark:text-zinc-400">{{ $meta ?? '' }}</p>
    </div>
    <span
        class="ml-4 flex shrink-0 items-center gap-4 empty:hidden"
        >{{ $action ?? '' }}</span
    >
    <x-chevron :class="$chevron" />
</li>
