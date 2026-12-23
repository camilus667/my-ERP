@php
    $record = $getRecord();
    $typeVal = is_object($record?->type) && isset($record->type->value)
        ? (string) $record->type->value
        : (string) ($record?->type ?? '');
    $isColor = $typeVal === 'color' || mb_strtolower(trim((string) ($record?->name ?? ''))) === 'color';

    $currency = null;
    if (class_exists(\Webkul\Security\Settings\CurrencySettings::class) && class_exists(\Webkul\Support\Models\Currency::class)) {
        try {
            $defaultCurrencyId = app(\Webkul\Security\Settings\CurrencySettings::class)->default_currency_id;
            if ($defaultCurrencyId) {
                $currency = \Webkul\Support\Models\Currency::where('id', $defaultCurrencyId)->first(['name', 'symbol']);
            }
        } catch (\Throwable) {
        }
    }
    if (! $currency && class_exists(\Webkul\Support\Models\Company::class)) {
        $currency = \Webkul\Support\Models\Company::with('currency')->orderBy('id')->first()?->currency;
    }
    $symbol = $currency?->symbol ?: ($currency?->name ?: '');

    $options = $record
        ? $record->options()->orderBy('sort')->orderBy('id')->get(['id', 'name', 'color', 'extra_price', 'sort'])
        : collect();
@endphp

@once
    <style>
        .ao-wrap {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border-radius: 8px;
            border: 1px solid rgba(15, 23, 42, 0.1);
        }
        .dark .ao-wrap {
            border-color: rgba(255, 255, 255, 0.09);
        }
        .ao-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.84rem;
        }
        .ao-table thead tr {
            background: rgba(15, 23, 42, 0.04);
        }
        .dark .ao-table thead tr {
            background: rgba(255, 255, 255, 0.04);
        }
        .ao-table th {
            padding: 0.5rem 0.75rem;
            font-size: 0.72rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            text-align: left;
            white-space: nowrap;
        }
        .dark .ao-table th {
            color: #94a3b8;
        }
        .ao-table td {
            padding: 0.42rem 0.75rem;
            border-top: 1px solid rgba(15, 23, 42, 0.06);
            color: #1e293b;
            vertical-align: middle;
            white-space: nowrap;
        }
        .dark .ao-table td {
            border-top-color: rgba(255, 255, 255, 0.06);
            color: #e2e8f0;
        }
        .ao-table th.is-center,
        .ao-table td.is-center {
            text-align: center;
            font-variant-numeric: tabular-nums;
        }
        .ao-swatch {
            display: inline-block;
            width: 1.15rem;
            height: 1.15rem;
            border-radius: 0.3rem;
            border: 1px solid rgba(148, 163, 184, 0.45);
            vertical-align: middle;
        }
    </style>
@endonce

@if ($options->isEmpty())
    <div class="py-4 text-center text-xs text-gray-500 dark:text-gray-400">
        Este atributo aún no tiene opciones registradas.
    </div>
@else
    <div class="ao-wrap">
        <table class="ao-table">
            <thead>
                <tr>
                    <th class="is-center" style="width: 1%;">#</th>
                    <th>Opción</th>
                    @if ($isColor)
                        <th class="is-center">Color</th>
                    @endif
                    <th class="is-center">{{ $symbol ? "Precio extra {$symbol}" : 'Precio extra' }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($options as $idx => $opt)
                    <tr>
                        <td class="is-center text-gray-500 dark:text-gray-400">{{ $idx + 1 }}</td>
                        <td class="font-medium">{{ $opt->name }}</td>
                        @if ($isColor)
                            <td class="is-center">
                                @if ($opt->color)
                                    <span class="ao-swatch" style="background-color: {{ $opt->color }};" title="{{ $opt->color }}"></span>
                                    <span class="ml-1.5 text-xs text-gray-500 dark:text-gray-400">{{ strtoupper($opt->color) }}</span>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                        @endif
                        <td class="is-center">{{ number_format((float) ($opt->extra_price ?? 0), 2, '.', ',') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
