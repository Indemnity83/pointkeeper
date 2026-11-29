{{--
    A form's actions under its fields, bottom right
    (docs/ui/components/sections.md): Save last, anything else before it.
--}}
<div {{ $attributes->class('col-span-full flex justify-end gap-2') }}>
    {{ $slot }}
</div>
