# Confirm modal

`x-confirm-modal`

A decision about something already on screen: a confirmation, one choice, a prompt that does one thing. Anything that reads, edits or adds a record is a [drawer](drawer.md) instead.

```blade
<x-confirm-modal name="mark-missed" heading="Mark “Feed the cat” Missed?" confirm="Mark Missed" action="markMissed">
    <flux:text>Mia loses the 10 pts it earned, and its 5 pt Missed Penalty applies.</flux:text>
</x-confirm-modal>
```

## Reference

| Prop | Description |
| --- | --- |
| `name` | The modal's name, which opens it. Required. |
| `heading` | What will happen, with the verb and the specifics: "Archive Unload the dishwasher?". Required. |
| `confirm` | The button's label, repeating the verb ("Mark Missed", "Archive 2 chores"), never "OK". Required. |
| `action` | The Livewire method the form submits to. Required. |
| `variant` | The button's: `primary` (default), or `danger` for a destructive act. |
| `callout` | A line saying what will *not* happen, when the controls don't already say it. |
| `confirm-disabled` | Keeps the button in place, disabled, for a choice that can't be taken yet. |
| `width`, `height` | A wider window for a body that needs it; a fixed height so a body that changes shape doesn't make the window jump. |

| Slot | Description |
| --- | --- |
| default | The body: a sentence, the inputs. |
| `result` | A line above the buttons showing the outcome before it happens ("After this: Mia's balance is 325 pts"). |

## Rules

- **One decision per modal.** A modal may open over a drawer (Archive in the chore drawer).
- **Destructive acts use `variant="danger"`.**
