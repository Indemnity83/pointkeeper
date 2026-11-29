{{--
    One section of x-sections (docs/ui/components/sections.md): its heading
    and description on the left, its content on the right, filling the rest of the row,
    the heading over the content in a narrow container. The `link` slot
    sits under the description: an x-more-link.
--}}
@props (['heading', 'description' => null])

<div
    {{ $attributes->class('grid grid-cols-1 gap-x-8 gap-y-10 @3xl:grid-cols-3') }}
>
    <div>
        <flux:heading size="lg">{{ $heading }}</flux:heading>
        <flux:text class="mt-1 empty:hidden">{{ $description }}</flux:text>
        {{ $link ?? '' }}
    </div>

    <div class="@3xl:col-span-2">{{ $slot }}</div>
</div>
