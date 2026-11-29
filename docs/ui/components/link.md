# Link

`flux:link`, used as Flux ships it ([Flux docs](https://fluxui.dev/components/link)).

```blade
<flux:link :accent="false" :href="route('chores.edit', $chore)">Edit</flux:link>

{{-- A link-styled action that isn't a navigation --}}
<flux:link as="button" :accent="false" wire:click="undo({{ $task->id }})">Undo</flux:link>
```

## Rules

- **Always `:accent="false"`.** Links are neutral; the accent is for the last step of a drawer or modal, and red for danger.
- **`as="button"`** for an action that reads as a link (Undo, Correct, Remove in a bordered list).
- **Inside a row that is itself a link,** a link of its own needs `class="relative z-10"` to sit above the row's link (Assign one, Undo).
