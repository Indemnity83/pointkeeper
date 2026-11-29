{{--
    A signed Points figure (docs/ui/components/points.md) in tabular
    figures: a balance, or with `signed` a Ledger Entry's change, which
    shows a gain's plus. Below zero it is orange with its minus sign
    (Points owed back), never red, which is kept for Missed.
--}}
@props (['amount', 'signed' => false])

@php
    $sign = match (true) {
        $amount < 0 => '−',
        $signed && $amount > 0 => '+',
        default => '',
    };
@endphp

<span
    {{ $attributes->merge(['data-negative' => $amount < 0])->class(['tabular-nums', 'text-orange-600 dark:text-orange-400' => $amount < 0]) }}
    >{{ $sign }}{{ trans_choice(':count pt|:count pts', abs($amount)) }}</span
>
