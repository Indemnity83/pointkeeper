# Page

`x-page`, `x-page.tabs`

A Parent Admin page's frame: its header, its tabs when it has them, and its content at the settled distance below them.

```blade
<x-page>
    <x-slot:header>
        <x-page-header :title="__('Chores')" :meta="$meta" />
    </x-slot:header>

    <x-slot:tabs>
        <x-page.tabs :aria-label="__('Chores')">
            <flux:tab :href="route('chores.index')" :selected="CurrentRoute::is('chores.index')" wire:navigate>Chores</flux:tab>
            <flux:tab … >Bounties</flux:tab>
        </x-page.tabs>
    </x-slot:tabs>

    …the tab's content…
</x-page>
```

A page without tabs leaves the `tabs` slot out:

```blade
<x-page>
    <x-slot:header>
        <x-page-header title="Chores" meta="Every chore, who it belongs to and what it pays.">
            <x-slot:action><x-action-button icon="plus" :href="route('chores.create')">Add a chore</x-action-button></x-slot:action>
        </x-page-header>
    </x-slot:header>

    …
</x-page>
```

## Spacing

The content sits 24px under the header or tabs on a phone. From `sm` up it sits 32px under the header, or 52px under tabs. The frame sets this (`x-page`, with `x-page.tabs` bringing the extra 20px under itself); nothing inside it adds space at the top.

## Reference

### x-page

| Slot | Description |
| --- | --- |
| `header` | The page's `x-page-header`. Required. |
| `tabs` | The page's `x-page.tabs`, when it has tabs. Leave it out otherwise. |
| default | The page's content. |

### x-page.tabs

Flux's tabs as every page uses them: scrollable, faded at the edges, padded from `xl` up. Each tab is a `flux:tab` linking to its own page; a count is an `x-count` after the label.

| Attribute | Description |
| --- | --- |
| `aria-label` | What the tabs belong to, usually the page's title. |

## Rules

- **Each tab is its own page,** with its own address, and `selected` on the current one.
- **The app's navigation is already a nav,** so sections use tabs, never a second side navigation.
- **A full-width table is `bleed`.** `x-page` sets `--flux-bleed` to 12px, so a `flux:table bleed` on the page keeps its text in line with the page while its rows' hover and any band reach 12px past it on each side. A table in a bordered group sets its own (`x-toolbar.group`).
- **A record's page has breadcrumbs** (the app layout's `breadcrumbs` slot), back through what it belongs to: Kids › kid › Task.
