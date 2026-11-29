{{--
    The title of a row that opens something (docs/ui/components/row-link.md),
    stretched over the whole row (the row is `relative`): a link to a page
    (`href`) or a button that opens a drawer (`modal`), as flux:button is a
    link or a button. With neither it's the row's plain title and stretches
    over nothing. Its text is the row's strong text.
--}}
@props (['href' => null, 'modal' => null])

@php
    $tag = match (true) {
        $href !== null => 'a',
        $modal !== null => 'button',
        default => 'span',
    };

    $target = match ($tag) {
        'a' => ['href' => $href, 'data-row-link' => true],
        'button' => ['type' => 'button', 'x-on:click' => "\$flux.modal('{$modal}').show()", 'data-row-link' => true],
        default => [],
    };

    $stretch = match ($tag) {
        'span' => 'hidden',
        default => 'absolute inset-0',
    };
@endphp

<{{ $tag }}
    {{ $attributes->merge($target)->class('text-start font-medium text-zinc-800 dark:text-white') }}
    ><span class="{{ $stretch }}"></span>{{ $slot }}</{{ $tag }}
>
