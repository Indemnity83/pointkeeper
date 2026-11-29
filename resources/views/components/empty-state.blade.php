@props (['heading', 'text' => null])

<div
    {{ $attributes->class('rounded-lg border border-dashed border-zinc-300 px-6 py-10 text-center dark:border-zinc-700') }}
>
    <flux:heading>{{ $heading }}</flux:heading>
    @if ($text)
        <flux:text class="mt-1">{{ $text }}</flux:text>
    @endif
    @if (trim($slot))
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
