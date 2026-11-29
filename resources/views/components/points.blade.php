{{--
    A signed Points figure (docs/ui/components/points.md) in tabular
    figures: a balance, or with `signed` a Ledger Entry's change, which
    shows a gain's plus. Below zero it is orange with its minus sign
    (Points owed back); with `missed` (a Missed Penalty) it is red.
--}}
@props (['amount', 'signed' => false, 'missed' => false])

@php
    $sign = match (true) {
        $amount < 0 => '−',
        $signed && $amount > 0 => '+',
        default => '',
    };
    $missed = $missed && $amount < 0;
@endphp

<span
    {{
        $attributes->merge(['data-negative' => $amount < 0, 'data-missed' => $missed])->class([
            'tabular-nums',
            'text-orange-600 dark:text-orange-400' => $amount < 0 && ! $missed,
            'text-red-600 dark:text-red-400' => $missed,
        ])
    }}
    >{{ $sign }}{{ trans_choice(':count pt|:count pts', abs($amount)) }}</span
>
