# Danger button

`x-danger-button`

A destructive act that isn't the last step of its window: Remove, Archive, Delete. A ghost button with red text, at the bottom left of a drawer.

```blade
<x-drawer.footer>
    <x-slot:start><x-danger-button wire:click="confirmRemove">Remove</x-danger-button></x-slot:start>
    …
</x-drawer.footer>
```

Attributes go on the button: `wire:click`, `disabled` (Delete, while a Rotation still includes the kid).

## Rules

- **It opens a confirmation;** the modal's own button does the act (`x-confirm-modal` with `variant="danger"`).
- **In a Danger Zone** (`x-attachments variant="danger"`) it's each row's action, `size="sm"`: Turn off access, Archive this kid, Delete account.
- **Not for an ordinary list row.** A row's Remove is a neutral link (`flux:link as="button" :accent="false"`); see [Foundations](../foundations.md#the-words-for-everyday-acts).
