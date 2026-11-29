{{--
    The Parent Admin shell (.ai/rules/layouts.md): a sticky, collapsible
    sidebar with one flat nav of the screens, a header carrying the phone's
    toggle and the page's breadcrumbs, and the content with a 16px gutter on
    a phone. There is no login (Authentik is in front), so the shell only
    names the signed-in Parent. A screen whose route isn't there yet shows
    in the nav without a link.
--}}
@php
    $screens = [
        ['today', 'home', __('Today')],
        ['chores.index', 'clipboard-document-list', __('Chores')],
        ['kids.index', 'users', __('Kids')],
        ['bounties.index', 'star', __('Bounties')],
        ['days-off.index', 'calendar-days', __('Days Off')],
        ['settings', 'cog-6-tooth', __('Settings')],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include ('partials.head')
</head>
<body class="min-h-screen bg-white dark:bg-zinc-800">
    <flux:sidebar
        sticky
        collapsible
        class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900"
    >
        <flux:sidebar.header>
            <flux:sidebar.brand
                :href="route('today')"
                :name="config('app.name')"
                wire:navigate
            />
            <flux:sidebar.collapse
                class="in-data-flux-sidebar-on-desktop:not-in-data-flux-sidebar-collapsed-desktop:-mr-2"
            />
        </flux:sidebar.header>

        <flux:sidebar.nav data-test="nav">
            @foreach ($screens as [$route, $icon, $label])
                <flux:sidebar.item
                    :icon="$icon"
                    :href="Route::has($route) ? route($route) : null"
                    :current="request()->routeIs($route, Str::before($route, '.').'.*')"
                    :wire:navigate="Route::has($route)"
                    data-test="nav-{{ $route }}"
                >
                    {{ $label }}
                </flux:sidebar.item>
            @endforeach
        </flux:sidebar.nav>

        <flux:sidebar.spacer />

        <div
            class="flex items-center gap-2 px-2 py-1.5 in-data-flux-sidebar-collapsed-desktop:px-0"
            data-test="signed-in-parent"
        >
            <x-avatar
                :user="auth()->user()"
                size="sm"
            />
            <flux:text
                class="truncate in-data-flux-sidebar-collapsed-desktop:hidden"
                >{{ auth()->user()->name }}</flux:text
            >
        </div>
    </flux:sidebar>

    <flux:header
        container
        class="border-b border-zinc-200 bg-white max-sm:[&>div]:px-4 lg:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900"
    >
        <flux:sidebar.toggle
            class="me-4 lg:hidden"
            icon="bars-2"
            inset="left"
        />

        @isset ($breadcrumbs)
            <div
                class="me-4 min-w-0 overflow-x-auto whitespace-nowrap"
                data-test="breadcrumbs"
            >
                {{ $breadcrumbs }}
            </div>
        @endisset

        <flux:spacer />

        <x-avatar
            :user="auth()->user()"
            size="xs"
            class="lg:hidden"
        />
    </flux:header>

    <flux:main
        container
        class="max-sm:px-4"
    >
        {{ $slot }}
    </flux:main>

    @persist ('toast')
        <flux:toast />
    @endpersist

    @fluxScripts
</body>
</html>
