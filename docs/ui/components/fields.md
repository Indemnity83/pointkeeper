# Fields

`x-fields`, `x-fields.actions`

A form's fields on a six-column grid, one column on a phone, with its actions under them at the bottom right. Usually the content of an [`x-section`](sections.md) (Settings' Rollover and Rewards). It lays out the fields; it doesn't make the form.

```blade
<form wire:submit="saveRewards">
    <x-fields>
        <div class="sm:col-span-3">
            <flux:input type="number" :label="__('Points per dollar')" wire:model="conversionRate" />
        </div>
        <div class="sm:col-span-3">
            <flux:input type="number" :label="__('Perfect Day Bonus')" wire:model="perfectDayBonus" />
        </div>
        <x-fields.actions>
            <flux:button type="submit" data-test="save-rewards">{{ __('Save rewards') }}</flux:button>
        </x-fields.actions>
    </x-fields>
</form>
```

## Reference

### x-fields

| Slot | Description |
| --- | --- |
| default | The fields, each in a `div` that sets its width from `sm`: `sm:col-span-3` (half), `sm:col-span-4` (two-thirds) or `col-span-full`. Then `x-fields.actions`, last. |

It takes no props. Other attributes go on the grid.

### x-fields.actions

The form's actions, under the fields at the bottom right, across the full width of the grid.

| Slot | Description |
| --- | --- |
| default | The buttons: Save last, anything else (Preview, Reset) before it. |

Other attributes go on its row.

## Rules

- **Put the width on a `div` around the field,** not on the field: a labeled `flux:input` hands its `class` to the input, not to its field.
- **It isn't the form.** Wrap it in `<form wire:submit>`, or put several sections in one form when the page saves once.
- **A section's Save is the default button,** never primary: the accent is for the last step of a drawer or modal ([`flux:button`](button.md)).
- **Every field has a label;** limits and units go in help text and suffixes ("From 0 to 100", "pts"), not in the label.
