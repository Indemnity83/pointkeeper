---
paths:
  - 'resources/views/**'
  - 'docs/ui/**'
---

# Views

## The Parent Admin's UI reference is docs/ui
Before building or changing a Parent Admin page, read `docs/ui/`: `foundations.md` for the rules every page follows (color, links, buttons, drawers and modals, where adds go, states, empty lists, layout) and the entry for each component the page uses. A page is built only from what's documented there; something new gets its entry first. The sections below are the decisions behind it; the guide is the reference. The accent is indigo; red is reserved for Missed and Missed Penalties.

## Inside a Livewire page, don't ask request()->routeIs() which page you're on
A Livewire update (a drag, a save, a filter) is a request to Livewire's own route, so `request()->routeIs()` matches nothing there: a tab or current marker drawn from it goes blank after the first update. Anything a Livewire page draws that depends on the page's route reads the page's route from the update's snapshot, not the live request. The sidebar and other markup drawn only with the full page may keep `request()->routeIs()`.

## Livewire 4: a field that saves on blur needs wire:model.live.blur
In Livewire 4, `wire:model.blur` syncs on blur, `.change` on the `change` event and `.enter` when Enter is pressed, but without `.live` each only syncs the browser-side value; no request reaches the server, so an `updatedX` hook never runs. A field that saves itself when the user tabs away must be `wire:model.live.blur`. `Livewire::test()->set()` calls the hook either way, so a Pest test pins the modifier by asserting the rendered `wire:model.live.blur="…"` beside the `set()` that proves the hook.

## Livewire 4: never name a wire:sort handler sort
`wire:sort="sort"` breaks every drop: the expression is evaluated with the dragged key and position as arguments where `sort` is `Array.prototype.sort`, so the browser throws "The comparison function must be either a function or undefined" and no request is sent. Name the handler for the drop (`drop`, `reorder`), as a Rotation's drag-to-reorder kid list must. `Livewire::test()->call()` can't catch it; only a real browser drag does.

## Flux escapes description:trailing twice
Flux escapes a field's `description:trailing` twice (every field, `flux:input` too) and plain `description` once, so `'` in a trailing description shows as `&#039;`: its text carries no `'`, `&`, `<` or `"`; use `description` if it must.

## A Flux field with a label shows its own error; a plain-form flux:textarea needs error:name
A `flux:input` or `flux:textarea` with a `label` or `description` draws its field's validation error itself, under the name from `wire:model` (an input's `name` too), so it gets no `@error` or `flux:error` of its own beside it, or the error shows twice. The one gap is a `flux:textarea` in a plain form, named only by `name`: Flux takes `name` as the textarea's own prop and never hands it to the error, so it shows only with `error:name="<field>"` on it. A field with no label or description draws no error, so it keeps a `flux:error`.

## A field's error is quiet, and field rows align to the top
Flux's error view is published (`resources/views/flux/error.blade.php`): no icon unless one is passed, `text-xs`, `mt-1` on its own, and inside a field `-mt-1.5` against the field's `gap-2` (`resources/css/app.css`), so it sits 2px under its control. Re-copy it from `vendor/livewire/flux/stubs/resources/views/flux/error.blade.php` after a Flux upgrade and keep those three changes. A grid of fields side by side is `items-start` (`x-fields` is), so an error under one field never stretches the fields beside it and moves their labels and icons.

## Save actions sit bottom right; adds go with what they add to
A form's save action goes at the bottom right of its form or section (`flex justify-end`), with Cancel, when there is one, to its left; in a modal a destructive action like Remove sits bottom left, away from Save. A save on a page section is Flux's default secondary button, never `variant="primary"`: the primary button is for the last step in a modal or drawer. Where adding lives depends on what it adds to: the header acts on the page, the toolbar on its list, a band on a short list. An index page (Chores, Kids, Bounties, Days Off) has its add in the header, a plain button with a plus ("Add a chore"), a square plus on a phone (`x-action-button`), and its table has no add-row. A list with a data-table toolbar has its add at the toolbar's end, after search and any view switch, a `size="sm"` plus button, square on a phone. A short list with no toolbar has its add on its band, never an add row. No page has a header menu: an occasional act sits with what it acts on.

## A ledger keeps its adds on its section band
A ledger's rows are all entries, so it has no add rows: its adds are small plus buttons (`flux:button size="xs" icon="plus"`) on the right of its gray section band, the heading's own row (`x-section-band`).

## A one-page record page groups its blocks
On a record page with no tabs, every block of facts or rows sits in a bordered group whose top row is a gray band naming it, with the block's add or actions on the band's right. A form is boxed too, its save in the group's footer: the bottom right under a thin rule, on the card's own background, no fill. A single field on a band saves when changed. Settings keeps plain `x-sections`. A block of facts is `x-group`, a list is `x-attachments` headed by `x-attachments.band`, and a table `x-toolbar.group` (`docs/ui/components/group.md`).

## A Danger Zone comes last, with extra space above it
A Danger Zone (`x-attachments variant="danger"`, its actions `x-danger-button`) is always the last thing in its column or drawer, set further from what comes before it than sections are from each other: `mt-16` in a plain stack, `mt-12` above its rule among `x-sections`. No divider of its own. `docs/ui/components/attachments.md` is the specification.

## A record opens in a drawer, a decision in a modal
Anything that opens a record to read or edit it, or adds a new one, is a drawer: Flux's `flux:modal variant="flyout"` from the right, `:closable="false"`, the page dimmed behind it (`backdrop:bg-zinc-500/75!`, `dark:backdrop:bg-zinc-900/50!`) and Tailwind UI's plain outline ✕ hung off the panel's left edge (the panel `overflow-visible! p-0!` with an inner `h-dvh overflow-y-auto p-8` that scrolls, so the ✕ isn't clipped; `w-[calc(100%-2.5rem)] sm:w-[calc(100%-4rem)]` leaves it a gutter on a phone), its actions pinned to the foot (`mt-auto`). Most are `md:max-w-2xl`. A modal is a short decision about something already on screen: a confirmation, one choice, a prompt that does one thing. Decide by what the window is, not how many fields it has. A modal may open over a drawer. `x-drawer` (`docs/ui/components/drawer.md`) is the frame.

## A data table's toolbar: Filter left, search right
One row above a table or list, at every width: a `flux:dropdown` Filter button on the left (`size="sm" icon="funnel" icon:variant="outline"`, reading "Filter", with an `x-count` of how many filters are applied once any are), then a removable `flux:badge size="sm"` chip with `flux:badge.close` for each applied filter (`max-sm:hidden`: on a phone the count says enough), then search on the right (`ml-auto`, `max-sm:flex-1 sm:max-w-64`), and after search only a view switch where there is one and the list's add. The menu is `keep-open`, its filters grouped under headings (`flux:menu.group` of checkboxes, nothing ticked meaning no filter; `flux:menu.radio.group` for one-of, like Active/Archived); a filter applied by default gets no chip. Sorting lives on the column headings, never in the filter. No segmented filters and no filter on the right. `x-toolbar` (`docs/ui/components/toolbar.md`) is the specification.

A table or list in a bordered group carries its toolbar in its band: the label on the left; on the right the applied chips, Filter, search, Actions (a dropdown styled like Filter, for the list's occasional acts) and the add; the applied chips sit in the band just left of Filter, wrapping there when they crowd it, never on a row of their own. A full-width table with no band keeps the toolbar above it. `x-toolbar.group` draws it; on a phone Filter and Actions drop their words and search takes its own line.

## A row that opens something is a link across the whole row
When a table or list row opens a record (a page or a drawer), its title is the one link, stretched over the row (`<span class="absolute inset-0">` inside it, the row `relative`), the row lightens on hover (`hover:bg-zinc-50 dark:hover:bg-white/5`), and a gray `flux:icon.chevron-right variant="mini"` ends it, in a last narrow column of a table. Anything else in the row must choose: decoration that would catch the click is `pointer-events-none`, and a control of its own sits above the link with `relative z-10` (a drag handle on the left, `bars-2`, the only place a `wire:sort:handle` drag starts, so it never fights the link; the stretched link comes later in the markup, so without the z-index it covers the handle); the row carries no ⋮ menu, since the record it opens has its own. A row that opens nothing gets none of this. `x-row-link` and `x-list` (`docs/ui/components/row-link.md`, `list.md`) draw it.

## One control for each everyday act
Reordering is a drag handle on the row's left (`bars-2`, "Drag to reorder", saved on drop), never ↑ ↓ buttons. Removing from a bordered list is a "Remove" text link on the right (`flux:link :accent="false"`), never an ✕; a row that opens a drawer has Remove bottom left in the drawer instead. Changing something is "Edit"; changing a Task's outcome after the fact is "Correct" (a Correction), a different act. Text links are neutral (`:accent="false"`). A state in a list or table is a status dot beside its word (`size-1.5 rounded-full`; red only for Missed); a badge is for a page header's state and for tags (Archived).

## An empty list says what goes there and offers the add
A list with nothing in it yet is one `x-empty-state` in its place: a heading ("No chores yet"), a sentence on what a row is and where it comes from, and the add as a plain plus button, repeated even when the header or toolbar has it. With nothing to count, filter or search, the stats and toolbar go too. A list emptied by a search or filter keeps its toolbar (that's what emptied it) and the empty state names what was searched and offers to clear it.

## A line of facts split by dots is joined in one place
A muted meta line (a list row's meta, a page header's meta) is the parts that are there, split by ` · `, with null, empty and false left out, built by one support helper (`App\Support\MetaLine::join([...])`, written the first time a page needs a meta line). Never restate it inline as `implode(' · ', array_filter(...))` or `collect(...)->filter()->join(' · ')`.

## Internal links are route names
A link, form action or redirect to a page of ours is `route('name', ...)` (`to_route()` in a controller), never a typed path, so a changed address is changed once, in its route file.
