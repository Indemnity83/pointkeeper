{{--
    A form's fields on a six-column grid, one column on a phone
    (docs/ui/components/sections.md). Each field sets its own width:
    sm:col-span-3, sm:col-span-4 or col-span-full. It doesn't make the form.
--}}
<div
    {{ $attributes->class('grid grid-cols-1 items-start gap-x-6 gap-y-8 sm:grid-cols-6') }}
>
    {{ $slot }}
</div>
