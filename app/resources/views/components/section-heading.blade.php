{{--
    A heading over a block that isn't a two-column section
    (docs/ui/components/section-heading.md): a chart, a table, a list on the
    Parent Admin's Today. `heading`, and `description` under it.
--}}
@props (['heading', 'description' => null])

<div {{ $attributes }}>
    <flux:heading size="lg">{{ $heading }}</flux:heading>
    <flux:text class="mt-1 empty:hidden">{{ $description }}</flux:text>
</div>
