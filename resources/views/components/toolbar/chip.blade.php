{{--
    An applied filter in the toolbar (docs/ui/components/toolbar.md): its
    name and an ✕ that clears it. Attributes (wire:click) go on the ✕.
--}}
<flux:badge size="sm">
    {{ $slot }}
    <flux:badge.close
        :aria-label="__('Clear the :label filter', ['label' => trim(strip_tags($slot))])"
        {{ $attributes }}
    />
</flux:badge>
