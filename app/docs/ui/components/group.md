# Group

`x-group`

A block of a one-page record (a kid, a chore, a Bounty) in a bordered group whose top row is the gray [section band](section-band.md) naming it: a chore's Details, a kid's Balance. The block's adds or actions sit on the band's right. A list is an [`x-attachments`](attachments.md) headed by `x-attachments.band`, and a table an [`x-toolbar.group`](toolbar.md); everything else is this.

```blade
<x-group
    :heading="__('Details')"
    flush
>
    <x-details inset>
        <x-details.item :label="__('When')">
            Daily · same day</x-details.item
        >
    </x-details>
</x-group>

<x-group :heading="__('Balance')">
    <div class="text-sm/6">…the balance, the last Cash-out, this week's Points…</div>
</x-group>
```

## Reference

| Prop      | Description                                                                                                  |
| --------- | ------------------------------------------------------------------------------------------------------------ |
| `heading` | The block's name. Required.                                                                                  |
| `flush`   | The block pads its own rows edge to edge (an `x-details inset`). Default `false`: the block is padded `p-4`. |

| Slot     | Description                                                                                                                                          |
| -------- | ---------------------------------------------------------------------------------------------------------------------------------------------------- |
| default  | The block, padded inside the border unless `flush`.                                                                                                  |
| `band`   | The block's adds or actions, on the band's right.                                                                                                    |
| `footer` | A form's save, at the bottom right under a thin rule, on the card's own background (no fill). Wrap the group in the `<form>` so the save submits it. |

A table inside the group, or a ledger's `x-toolbar.group`, divides its rows in the same color as `x-details` rows (`zinc-100`, `white/10` in dark), not Flux's darker table lines, so every row in a card reads alike.

Other attributes (`data-test`, a margin) go on the group.

## Rules

- **A one-page record page groups its blocks** (`views.md`): every block of facts or rows sits in a bordered group whose top row is a gray band naming it, with the block's add or actions on the band's right. A form is boxed too, its save in the group's footer: the bottom right under a thin rule, on the card's own background, no fill (Tailwind UI's form in a card), the form wrapping the group; a single field on a band saves when changed (a chore's Assignment Mode on its Kids band). Settings pages keep plain `x-sections`.
