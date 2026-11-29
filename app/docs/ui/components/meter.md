# Meter

`x-meter`

A share as a bar: its label and figure on one line, the bar under them. How often a chore gets done, how much of a kid's week is complete.

```blade
<x-meter figure="31 · 52%" :percent="52">Unload the dishwasher</x-meter>

<x-meter figure="90% · 9 of 10" :percent="90" tone="good">
    Mia
    <x-slot:badge><span class="flex items-center gap-1 text-xs font-semibold text-green-600 dark:text-green-400"><flux:icon.check variant="micro" />Perfect Day</span></x-slot:badge>
</x-meter>
```

## Reference

| Prop | Description |
| --- | --- |
| `figure` | The figure on the right: a count, a percent, or both. Required. |
| `percent` | How full the bar is, 0 to 100. Required. |
| `tone` | The bar's color: `default` (slate), `good` (green) for the one to notice, or `active` (blue) for something under way, such as a day part done. |

| Slot | Description |
| --- | --- |
| default | The label. |
| `badge` | After the label: a mark such as ✓ Perfect Day. |

## Rules

- **Slate, never the accent:** a count is information, not a state. Flux's progress takes the accent by default.
