{{--
    A parent or a kid as Flux's avatar (docs/ui/components/avatar.md): a
    kid's own avatar (an emoji) or, with none, initials from the name, named
    for screen readers. `user` is the HouseholdParent or Kid; size, circle
    and any other attribute go to flux:avatar as they are.
--}}
@props (['user'])

<flux:avatar
    :name="$user->name"
    :initials="$user->avatar ?? null"
    {{ $attributes }}
/>
