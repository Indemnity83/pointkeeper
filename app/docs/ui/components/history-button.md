# History button

`x-history-button`, with `<livewire:history-drawer>`

A record's History: a small button that opens the page's History drawer for the record, what has been done to it, who did it and when. It goes in the record's header (a chore's page, Settings for the household's settings) or in its drawer's `actions` slot (a kid, a parent).

```blade
<livewire:history-drawer key="history-drawer" />

<x-page-header :title="$chore->name">
    <x-slot:action>
        <x-history-button :subject="$chore" data-test="chore-history" />
    </x-slot:action>
</x-page-header>
```

A row's History (a Day Off) or a details row's (a chore's Points) is a text link that runs the same dispatch:

```blade
<flux:link as="button" :accent="false" wire:click="{{ \App\Support\History::opener($dayOff) }}">History</flux:link>
```

## Reference

| Prop | Description |
| --- | --- |
| `subject` | The record: a chore, kid, Rotation, Bounty, Day Off or parent, or `History::SETTINGS` for the settings. Required. |

Any other attribute goes on the button, such as `data-test`.

### livewire:history-drawer

Included once per page, keyed `history-drawer`, and opened by `show-history` with `subject` and `id` (`History::opener()`). It reads nothing until opened, then the latest 15 entries with Show earlier above them, drawn by the shared timeline partial ([Timeline](timeline.md)). With nothing yet it says "No history yet".

## Rules

- **It's left out for anybody who may not open that history** (`History::allows`). Never a disabled button.
- **Not the page's primary.** It's a plain small button, so a header's one add stays the page's add.
- **The drawer never hides.** An empty history is the empty state, so the button always leads somewhere.
