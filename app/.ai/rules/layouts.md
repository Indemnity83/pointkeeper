---
paths:
  - 'resources/views/layouts/**'
---

# Layouts

## The Parent Admin shell: flat nav, crumbs in the header, a 16px phone gutter
The Parent Admin is phone-first. Its sidebar is a `sticky collapsible` `flux:sidebar` (icons only when collapsed on desktop) with one flat `flux:sidebar.nav` of the screens (Today, Chores, Kids, Bounties, Days Off, Settings). Never add `flux:sidebar.group heading=…`: Flux hides a headed group completely when the sidebar is collapsed, so its items vanish. There is no login (Authentik authenticates in front of the app), so the shell has no sign-in, sign-out or account settings.

One `flux:header container` at every size carries the mobile toggle and the page's breadcrumbs. Content is `<flux:main container class="max-sm:px-4">` and the header's container `max-sm:[&>div]:px-4`: a 16px gutter on a phone. Breadcrumbs are a layout slot, not part of `x-page-header`: a page fills it with `<x-slot:breadcrumbs>` placed outside its root element (Livewire full-page slot), and only nested pages (a kid's Ledger, a Chore) pass any. The crumbs show on phones too (they are the only way back up from a nested page there): the wrapper is `me-4 min-w-0 overflow-x-auto whitespace-nowrap`, so a long name scrolls sideways instead of wrapping or hiding.
