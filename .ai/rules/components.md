---
paths:
  - 'resources/views/components/**'
  - 'docs/ui/**'
---

# Components

## Application components live at the root of components/, and only where they enforce a rule
The Parent Admin is the whole application, so its components sit directly in `resources/views/components/` (`x-page-header`, `x-empty-state`, `x-status-badge`, `x-drawer` and the rest of `docs/ui`), with no namespace folder. Pages otherwise use Flux directly. Add a component only when it encodes a design rule Flux cannot (one status vocabulary, the confirm contract, one primary action per page), and give it a rendered-output Pest test in `tests/Feature/Components/`. Status colors are decided in one place, the status badge (`docs/ui/components/status-badge.md`): never pick a `flux:badge color=` in a page, and never use red for anything but Missed and Missed Penalties.

## The Parent Admin is built from our own component library, documented like Flux's
Every building block a page may use has an entry, laid out the way Flux documents its own (fluxui.dev/docs): what it's for, an example, its props and slots, its variants, and our rules for using it. A page is put together from those entries and nothing else. Some entries are a Flux component used as it stands (a button, an input, a link), documented for how we use it (where a primary button may go, links are `:accent="false"`); the rest are ours, in `components/`, each with a rendered-output test. The docs are `docs/ui/`: `foundations.md` (the rules every page follows) and `components/<name>.md` per entry. An `x-*` component is built from its entry the first time a page needs it, so docs and components never disagree. Markup repeated across pages becomes a component even when Flux could draw it (the drawer frame, the two-column section, the stacked list): a layout the design settled on is a rule.

## A component does one thing, and near-duplicates become one
Single responsibility, interface segregation and DRY. Variation belongs to pages, which differ by which components they put together; a component has one fixed shape, never a family of near-copies, and never a shape that shifts with how a caller assembles it. Before extracting, compare every use: where differences give substantially the same UI and UX (a `mt-1` against a `mt-2`, `py-3` against `py-4`, a `form` against a `div`), pick one and change the uses to match rather than give the component a prop for it. A real difference is a prop, as Flux has them (`flux:accordion`'s `variant="reverse"`, `transition`, `exclusive`): an enum or a boolean naming a behavior of the component, with a default, and a row in its docs entry's prop table. A prop exists for what the component can do, never for one caller's quirk, and is built the way Flux builds its own: class lists assembled with `Flux::classes()` and `match`, not branches of markup. Slots carry a component's content, as Flux's do, not alternative layouts; a shape so different it needs its own markup is its own component. Prefer several small components a page composes over one with many options; a caller passes only what it uses.

## A full-screen window on a phone uses max-sm: utilities, not a Flux flyout
Flux's `flyout` variant has no breakpoint, so making a modal fill a phone with it would change desktop too. A window that must cover a phone screen does it with `max-sm:` utilities (`max-sm:h-dvh`, no margin, radius or padding on the dialog), its header and actions pinned and only its body scrolling, while desktop keeps the centered modal.
