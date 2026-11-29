{{--
    A Kid's profile fields, as the Add a kid and Edit drawers both take them
    (Kid::rules()): name, color and emoji avatar. The slug is not a field:
    it comes from the name once, on creation.
--}}
<flux:input
    wire:model="name"
    :label="__('Name')"
    :description="__('Shown on the Board as written.')"
    data-test="kid-name"
/>

<flux:color-picker
    wire:model="color"
    :label="__('Color')"
    data-test="kid-color"
/>

<flux:input
    wire:model="avatar"
    :label="__('Avatar')"
    :description="__('One emoji.')"
    placeholder="🦊"
    data-test="kid-avatar"
/>
