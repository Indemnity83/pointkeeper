# Sections

`x-sections`, `x-section`, `x-fields`, `x-fields.actions`

The details layout: a page's settings or a record's details in sections, each with its heading and description on the left and its content on the right, a rule between them. Settings, its tabs, and a kid's drawer are all sections; a one-page record (a kid, a chore) puts a [section band](section-band.md) over each part instead.

```blade
<x-sections>
    <x-section heading="Rewards" description="How Points turn into dollars, and what a Perfect Day earns.">
        <form wire:submit="saveRewards">
            <x-fields>
                <div class="sm:col-span-3">
                    <flux:input type="number" label="Points per dollar" wire:model="conversionRate" />
                </div>
                <div class="sm:col-span-3">
                    <flux:input type="number" label="Perfect Day Bonus" wire:model="perfectDayBonus" />
                </div>
                <x-fields.actions>
                    <flux:button type="submit">Save rewards</flux:button>
                </x-fields.actions>
            </x-fields>
        </form>
    </x-section>

    <x-section heading="On the Board" description="Which kids the Board shows, in this order.">
        <x-slot:link><x-more-link :href="route('board')" target="_blank">View the Board ↗</x-more-link></x-slot:link>

        <x-attachments>…</x-attachments>
    </x-section>
</x-sections>
```

## Layout

`x-sections` is a container: each section lays itself out by the room it has, not the screen. From 48rem wide (a page) the heading takes a third and the content the rest, to the page's edge; narrower (a phone, a drawer) the heading sits over the content. Sections are 48px apart with a rule halfway, drawn by `x-sections`, so no section needs to know whether it's last.

## Reference

### x-sections

| Slot | Description |
| --- | --- |
| default | The sections. Its children are `x-section`s, or a full-width block that belongs between them (Backups' health, a description list). A section's own drawers and modals go inside that section, never between sections. |

Spacing above it comes from what's above: `class="mt-10"` under a callout.

### x-section

| Prop | Description |
| --- | --- |
| `heading` | The section's heading. Required. |
| `description` | What the section is for, under the heading. |

| Slot | Description |
| --- | --- |
| `link` | A quiet link under the description: an `x-more-link`. |
| default | The content: a form with `x-fields`, a list, a switch, cards. |

### x-fields

A form's fields on a six-column grid, one column on a phone. Each field sets its own width: `sm:col-span-3` (half), `sm:col-span-4` (two-thirds), `col-span-full`, on a `div` around it (a labeled `flux:input` hands its `class` to the input, not to its field). It doesn't make the form: wrap it in `<form wire:submit>`, or put several sections in one form when the page saves once.

### x-fields.actions

The form's actions under its fields, at the bottom right: Save last, anything else (Preview, Reset) before it.

## Rules

- **Each section saves on its own** with its own Save, unless the page saves once (then one Save after the last section).
- **A section's Save is the default button,** never primary: the accent is for the last step of a drawer or modal.
- **Every field has a label;** limits and units go in help text and suffixes ("From 0 to 100", "pts"), not in the label.
