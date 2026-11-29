{{--
    A decision about something already on screen
    (docs/ui/components/confirm-modal.md): the heading says what will happen
    with the verb and the specifics, the optional callout what will NOT
    happen, the body holds inputs, the `result` slot shows the outcome
    before it happens, and the button repeats the verb, never "OK". The
    form submits to `action`. Open and close it with Flux::modal($name).
    `confirm-disabled` keeps the button in place for a choice that can't be
    taken yet; `width` and `height` size a body that needs it.
--}}
@props ([
    'name',
    'heading',
    'confirm',
    'action',
    'variant' => 'primary',
    'callout' => null,
    'height' => null,
    'confirmDisabled' => false,
    'width' => 'max-w-md',
])

<flux:modal
    :name="$name"
    {{ $attributes->class(['w-full', $width, $height ? $height.' max-h-[calc(100dvh-2rem)]' : '']) }}
>
    <form
        wire:submit="{{ $action }}"
        class="flex h-full flex-col gap-6"
    >
        <div class="min-h-0 flex-1 space-y-6 overflow-y-auto">
            <flux:heading size="lg">{{ $heading }}</flux:heading>

            @if ($callout)
                <flux:callout
                    variant="secondary"
                    icon="information-circle"
                    data-test="confirm-callout"
                >
                    <flux:callout.text>{{ $callout }}</flux:callout.text>
                </flux:callout>
            @endif

            @if (trim($slot))
                <div class="space-y-4">{{ $slot }}</div>
            @endif
        </div>

        <div
            class="mt-auto space-y-4"
            data-test="confirm-footer"
        >
            @isset ($result)
                <div
                    class="flex items-center justify-between gap-4 border-t border-zinc-200 pt-4 text-sm dark:border-zinc-700"
                    data-test="confirm-result"
                >
                    {{ $result }}
                </div>
            @endisset

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button
                        type="button"
                        variant="ghost"
                        >{{ __('Cancel') }}</flux:button
                    >
                </flux:modal.close>
                <flux:button
                    type="submit"
                    :variant="$variant"
                    :disabled="$confirmDisabled"
                    data-test="confirm-button"
                >
                    {{ $confirm }}
                </flux:button>
            </div>
        </div>
    </form>
</flux:modal>
