{{--
    A drawer's form (docs/ui/components/drawer.md): it adds no box of its
    own, so its fields and footer stay the drawer's rows. Attributes
    (wire:submit, x-data) go on the form.
--}}
<form {{ $attributes->class('contents') }}>{{ $slot }}</form>
