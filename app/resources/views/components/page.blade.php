{{--
    A Parent Admin page's frame (docs/ui/components/page.md): its header (an
    x-page-header), its tabs when it has them (an x-page.tabs), and its
    content at the settled distance below them: 24px on a phone; from sm up
    32px under the header, or 52px under tabs (the tabs carry the other
    20px). A page without tabs leaves the slot out and nothing is drawn for
    them, so it needs no option. Its full-width tables are bleed at 12px
    (docs/ui/components/page.md), so a row's hover and bands reach past the
    text, which stays in line with the page.
--}}
<div {{ $attributes->class('[--flux-bleed:--spacing(3)]') }}>
    {{ $header }} {{ $tabs ?? '' }}
    <div class="pt-6 sm:pt-8">{{ $slot }}</div>
</div>
