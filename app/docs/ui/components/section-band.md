# Section band

`x-section-band`

A section's name on a gray band, on a record page laid out as one page rather than `x-sections`: a kid's Ledger, a chore's Kids. The name is small and uppercase; on the right sit the section's small plus buttons, where it has adds.

```blade
<section>
    <x-section-band :heading="__('Ledger')">
        <flux:button size="xs" icon="plus" wire:click="openAddAdjustment" :aria-label="__('Add an adjustment')">{{ __('Adjustment') }}</flux:button>
    </x-section-band>
    <flux:table class="mt-1">…</flux:table>
</section>
```

## Reference

| Prop | Description |
| --- | --- |
| `heading` | The section's name. Required. |

| Slot | Description |
| --- | --- |
| default | Its adds: `flux:button size="xs" icon="plus"`, a short noun ("Adjustment", "Day Off") with the whole phrase as its `aria-label`. |

## Rules

- **Adds on a band are small plus buttons,** never an add row under the list (a ledger, and a bordered list headed by its band).
- **A bordered list's own band is its first row:** [`x-attachments.band`](attachments.md) draws this band inside the list's border, with the list's corners.
- **A block of facts gets the same band in a border:** [`x-group`](group.md), a one-page record's Details or Balance; a table's band holds its toolbar ([`x-toolbar.group`](toolbar.md)).
- **No description under it.** A warning that prevents a mistake is a field's description instead (a chore's name shows on the Board exactly as written).
