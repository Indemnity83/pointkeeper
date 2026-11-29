{{--
    One row of x-details (docs/ui/components/details.md): `label` on the
    left, the value (the slot) beside it, and `action` at the row's end
    (Edit, Correct, History); the label over the value on a phone. The first
    row has no space above it, unless the list is `inset` in a bordered
    group, where every row is padded alike. An empty action collapses.
--}}
@aware (['inset' => false])
@props (['label'])

@php
    $row = match ((bool) $inset) {
        true => 'py-4 pr-5 pl-4',
        false => 'py-6 first:pt-0',
    };

    $value = match ((bool) $inset) {
        true => 'dark:text-zinc-300',
        false => 'dark:text-zinc-400',
    };
@endphp

<div {{ $attributes->class([$row, 'sm:grid sm:grid-cols-3 sm:gap-4']) }}>
    <dt class="text-sm/6 font-medium text-zinc-900 dark:text-zinc-100">
        {{ $label }}
    </dt>
    <dd
        class="mt-1 flex text-sm/6 text-zinc-700 sm:col-span-2 sm:mt-0 {{ $value }}"
    >
        <div class="min-w-0 grow">{{ $slot }}</div>
        <div class="ml-4 flex shrink-0 gap-4 empty:hidden">
            {{ $action ?? '' }}
        </div>
    </dd>
</div>
