{{--
    The top of every Parent Admin page (docs/ui/components/page-header.md).
    Pass `meta` for the one-line summary under the title (schedule · who ·
    Points), the `badge` slot for the page's status and the `action` slot
    for its one plain action, top right: an index page's add or a record's
    History. No red here, and no menu: a record's other acts sit with what
    they act on.
--}}
@props (['title', 'meta' => null])

<div {{ $attributes }}>
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-3">
                <flux:heading
                    size="xl"
                    level="1"
                    >{{ $title }}</flux:heading
                >
                {{ $badge ?? '' }}
            </div>
            @if ($meta)
                <flux:text class="mt-1 block">{{ $meta }}</flux:text>
            @endif
        </div>

        @isset ($action)
            <div class="flex shrink-0 items-center gap-2">{{ $action }}</div>
        @endisset
    </div>
</div>
