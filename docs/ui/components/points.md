# Points

`x-points`

A signed Points figure: a Ledger Entry's change or a running balance, in tabular figures so a column lines up. A figure below zero is orange (Points owed back, [Foundations](../foundations.md#color)); a Missed Penalty's is red, because red is kept for Missed and a Missed Penalty.

```blade
<flux:table.cell align="end">
    <x-points :amount="$entry->points" signed :missed="$entry->reason->isMissed()" />
</flux:table.cell>
<flux:table.cell align="end">
    <x-points :amount="$balance" />
</flux:table.cell>
```

## Reference

| Prop     | Description                                                                                                                 |
| -------- | --------------------------------------------------------------------------------------------------------------------------- |
| `amount` | Points, an integer. Required. Below zero it is orange, with its minus sign.                                                  |
| `signed` | Shows a gain with its `+`, for a change rather than a total (a Ledger Entry). Default `false`: a balance shows no `+`.     |
| `missed` | The figure is a Missed Penalty: below zero it is red, not orange. Default `false`. Pass `$entry->reason->isMissed()`.        |

## Rules

- **A negative figure is orange, except a Missed Penalty's, which is red.** A Cash-out, an un-tap, a Correction and a balance below zero all read alike; the entry's reason says what it was.
- **The unit is "pts"** (`1 pt`, `5 pts`), as everywhere in the Parent Admin.
