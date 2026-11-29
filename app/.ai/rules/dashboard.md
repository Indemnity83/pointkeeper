---
paths:
    - 'resources/views/pages/**'
    - routes/web.php
---

# Parent Admin

The Parent Admin is the parents' side of Pointkeeper (`GLOSSARY.md`): Today, Chores, Kids, Bounties, Days Off and Settings (spec, "Parent Admin"). It is phone-first, because parents use it from their phones, and it is built from the design language in `docs/ui/` (views.md). Kids never see it, and it has no public side.

## Every request is a parent; the app has no login of its own

Traefik checks every request against Authentik, and the app trusts `X-authentik-username` to say which parent is acting (ADR 0002). There is no Fortify, no login, no registration, no roles and no staff: every request that reaches the app is a parent, and every parent may do everything. Every parent action that changes Points records the acting parent from that header (spec). `web` listens only on the internal Docker network, because a request that gets around Traefik gets around authentication too.

## A Livewire page checks access on every request, not only when it mounts

`mount()` runs once. Every filter, search and action after it is a separate request to Livewire's own route, and that request skips `mount()`. Route middleware that Livewire persists runs on every request, so whatever reads the Authentik header must be persistent middleware, or a Livewire update would get through without it. A check made inside the component must also run on every request. Put a check that needs no model in `boot()`. Put a check on the page's own model in `mount()`, where the model arrives, and repeat it in `hydrate()` against the property.

## Pages: one primary action, real tables, the toolbar, the confirm contract

Every page starts with `x-page-header`. Its `action` slot holds at most one plain action (an index page's add, as `x-action-button`), never red. It has no menu slot: a record's other actions sit beside what they act on (views.md, `docs/ui/components/page-header.md`). Lists are `flux:table` (with `:paginate` once they need it). The row above a table is `x-toolbar` (`docs/ui/components/toolbar.md`). A page with several tabs uses `flux:tabs` with `x-count` chips in the tab labels, and the toolbar sits inside the tab panel. An empty collection renders `x-empty-state` instead of the table.

Anything that cannot be undone confirms through `x-confirm-modal`, never a bare `wire:click`. The modal has:
- a heading with the verb and the specifics,
- a callout only for what will NOT happen,
- a result line,
- a button that repeats the verb.

An action the user cannot take right now is a plain disabled `flux:menu.item`, with no reason beside it, no tooltip and no fix link. It stays in the menu so the menu keeps its shape; it is not hidden.

Red is reserved for Missed and Missed Penalties (spec).

Business logic lives in the domain classes (`app/Domain`) or an action, not in the page.

## A page is a full-width table or two-column details; on a phone a table row is a link

A tab uses one of two layouts:
- **A full-width table:** `x-toolbar`, then `flux:table bleed`. `x-page` sets `--flux-bleed`, so a row's hover reaches past its text while the text stays in line with the page.
- **Details:** `x-sections`, with a heading and description on the left and the content on the right.

The right column never looks like a table. A collection there is a stacked list (`x-list`) or cards. A record's own facts can be a description list (`x-details`) instead of `x-sections`.

Below `sm`, a table drops its row menus (`max-sm:hidden` on the actions column) and any columns a phone has no room for. The row's own link opens the record's page, and changes are made there. Where a wide row spreads one thing over several columns, the phone gets one stacked column for it instead: show the stacked column `sm:hidden` and hide the wide ones `max-sm:hidden`.

## Tables: secondary columns hide on phones, the headline figure is strong

On a phone a table shows four things: the identifying column, the one figure that matters (a kid's balance, a Chore's Points), the status, and the trailing row-button or checkbox column. Every other column carries `class="max-md:hidden"`. A wide/stacked pair is the exception: both switch at `sm`, the wide cells `max-sm:hidden` and the stacked one `sm:hidden`, so one of them always shows. Put the class on BOTH the `flux:table.column` and its `flux:table.cell`, so a header never sits over the wrong data. The headline figure is `variant="strong"` with `align="end"` and never hides on a phone. Filters go in `x-toolbar`'s Filter menu, with a removable chip for each one applied, never segmented filters (`docs/ui/components/toolbar.md`).

## A worklist you act on in bulk is an action table: tick rows, one counted button

When a table is a list of things to do in bulk, set it up like this:
- Wrap the `flux:table` in `<flux:checkbox.group wire:model.live="selected">`.
- Put `<flux:checkbox.all />` in a narrow first column header, and a `<flux:checkbox :value="(string) $id" />` in each row's first cell.
- Give the toolbar one button that names the verb and counts the ticks ("Correct 2"). It is disabled until something is ticked and opens an `x-confirm-modal`. It is `variant="primary"` when the page header has no primary of its own, and `variant="filled"` when it does.

Don't add per-row action buttons or a "do it to all" button: the header box is select-all. The action decides for each row whether it applies, and the confirm modal's callout says how many ticked rows are skipped and why. Ticks clear on every filter change. Before acting, the server re-checks the ticked ids against what can still be acted on.

## Shared modal components carry an explicit key

A nested Livewire component whose state must survive a parent re-render (a shared modal at the top of the page's root div) gets an explicit `key` on its tag, such as `<livewire:… key="…" />`. Livewire's generated key for a nested component is baked into the compiled view, so it depends on what compiled last and on any `wire:key` an earlier child rendered (Flux's `select.option` has one). On a cold view cache, the first render and the next re-render can disagree. The page then mounts a fresh child in its place, and the modal that was just opened closes. CI, which has no cache, fails where a warm local run passes. A `key` on the tag replaces the generated key outright.

## Lock what only the server writes; scope what an id opens

A public Livewire property the browser has no business setting is `#[Locked]`. That covers which drawer or record is open, and anything drawn unescaped. An action that opens a record by id finds it through the page's own scope (a kid's page opens a Ledger Entry through that kid's entries), never a bare `findOrFail($id)`. A drawer opened from a `?query` in `mount()` runs the same check as its action. A typed count or amount has a `max`.

## A page asks; the model, enum or domain class answers

A page's markup only asks questions; it never works out the answers.
- A rule about a record is a method on its model, enum or domain class.
- A filter's values are an enum with `label()` and `scope()`, and its menu and chips read from `cases()`.
- A sentence built from several facts is built in `with()` or by the class that owns them, never in an `@php` block.

A public method on a page is an action the browser can call, so a helper the template needs lives on the model, not on the page. A list page resets its pagination in one `updated(string $property)` hook that names the filters and the search (`explode('.', $property)[0]`, so a ticked box in an array filter counts), never in an `updatedX()` per filter.
