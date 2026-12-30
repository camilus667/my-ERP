<?php

namespace Aureus\PosModern\Filament\Overrides;

use Carbon\Carbon;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema as DbSchema;
use Webkul\Inventory\Enums\LocationType;
use Webkul\PointOfSale\Filament\Admin\Pages\Dashboard as BasePosDashboard;
use Webkul\Product\Models\Product;
use Webkul\Security\Settings\CurrencySettings;
use Webkul\Support\Models\Company;
use Webkul\Support\Models\Currency;
use Webkul\Support\Services\CompanyContext;

class PosDashboardClean extends BasePosDashboard
{
    protected string $view = 'pos-modern::filament.pages.pos-dashboard-clean';

    public string $period = 'month';

    public ?string $customStart = null;

    public ?string $customEnd = null;

    public string $selectedSeller = 'all';

    protected static function isAdminUser(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }
        if (! empty($user->is_default)) {
            return true;
        }

        return method_exists($user, 'hasAnyRole')
            && $user->hasAnyRole(['Admin', 'admin', 'super_admin', 'Super Admin']);
    }

    public function getTitle(): string
    {
        return 'Panel de control';
    }

    public function getHeader(): ?View
    {
        $isAdmin = static::isAdminUser();
        $sellers = [];
        if ($isAdmin && DbSchema::hasTable('users')) {
            $sellers = DB::table('users')
                ->when(DbSchema::hasColumn('users', 'is_active'), fn ($q) => $q->where('is_active', true))
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all();
        }

        return view('pos-modern::filament.pages.pos-dashboard-header', [
            'period'         => $this->period,
            'periodLabel'    => $this->getPeriodLabel(),
            'customStart'    => $this->customStart,
            'customEnd'      => $this->customEnd,
            'selectedSeller' => $this->selectedSeller,
            'sellers'        => $sellers,
            'isAdmin'        => $isAdmin,
        ]);
    }

    private function resolveDateRange(): array
    {
        $now = Carbon::now();

        if ($this->period === 'custom' && $this->customStart && $this->customEnd) {
            $s = Carbon::parse($this->customStart)->startOfDay();
            $e = Carbon::parse($this->customEnd)->endOfDay();
            if ($s->gt($e)) {
                [$s, $e] = [$e->copy()->startOfDay(), $s->copy()->endOfDay()];
            }

            return [$s, $e, $s->format('d/m/Y').' – '.$e->format('d/m/Y')];
        }

        return match ($this->period) {
            'day'   => [$now->copy()->startOfDay(), $now->copy()->endOfDay(), $now->translatedFormat('l, d \d\e F Y')],
            'week'  => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay(), 'Últimos 7 días'],
            'year'  => [$now->copy()->startOfYear(), $now->copy()->endOfYear(), 'Año '.$now->year],
            default => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth(), ucfirst($now->translatedFormat('F Y'))],
        };
    }

    private function getPeriodLabel(): string
    {
        return $this->resolveDateRange()[2];
    }

    public function setPeriod(string $period): void
    {
        if (in_array($period, ['day', 'week', 'month', 'year', 'custom'], true)) {
            $this->period = $period;
            if ($period === 'custom') {
                $this->customStart ??= Carbon::now()->startOfMonth()->format('Y-m-d');
                $this->customEnd ??= Carbon::now()->format('Y-m-d');
            }
        }
    }

    protected function getViewData(): array
    {
        [$start, $end, $periodLabel] = $this->resolveDateRange();

        $currencySymbol = $this->resolveCurrencySymbol();

        $totalRevenue = 0.0;
        $totalOrders = 0;
        $unitsSold = 0.0;
        $series = [];
        $categorySales = [];
        $topProducts = [];
        $topSellers = [];
        $recentSales = [];

        // Pre-cargar todas las categorías (excepto raíz interna 'All') aunque no tengan ventas
        $catAgg = [];
        if (DbSchema::hasTable('products_categories')) {
            $allCats = DB::table('products_categories')
                ->where('name', '!=', 'All')
                ->orderBy('name')
                ->pluck('name')
                ->all();
            foreach ($allCats as $cName) {
                $catAgg[(string) $cName] = 0.0;
            }
        }

        // Pre-cargar todos los usuarios activos (habilitados para POS) aunque tengan 0 pedidos
        $usersMap = [];
        $sellerAgg = [];
        if (DbSchema::hasTable('users')) {
            $activeUsers = DB::table('users')
                ->when(DbSchema::hasColumn('users', 'is_active'), fn ($q) => $q->where('is_active', true))
                ->orderBy('name')
                ->get(['id', 'name']);

            foreach ($activeUsers as $u) {
                $uid = (int) $u->id;
                $usersMap[$uid] = (string) $u->name;
                $sellerAgg[$uid] = ['name' => (string) $u->name, 'orders' => 0, 'total' => 0.0];
            }
        }

        $isAdmin = static::isAdminUser();
        $effectiveSellerId = ! $isAdmin && Auth::id()
            ? (int) Auth::id()
            : ($this->selectedSeller !== 'all' && is_numeric($this->selectedSeller) ? (int) $this->selectedSeller : null);

        if (DbSchema::hasTable('pos_orders')) {
            $ordersQuery = DB::table('pos_orders')
                ->whereBetween(DB::raw('COALESCE(ordered_at, created_at)'), [$start, $end])
                ->whereNotIn('state', ['cancel', 'draft']);

            if ($effectiveSellerId !== null) {
                $ordersQuery->whereRaw('COALESCE(creator_id, user_id) = ?', [$effectiveSellerId]);
            }

            $orders = (clone $ordersQuery)
                ->selectRaw('id, COALESCE(ordered_at, created_at) as dt, amount_total, COALESCE(creator_id, user_id) as seller_id, name, reference, state')
                ->get();

            $totalOrders = $orders->count();
            $totalRevenue = (float) $orders->sum('amount_total');
            $orderIds = $orders->pluck('id')->all();

            // Serie de ingresos en el tiempo
            $series = $this->buildRevenueSeries($orders, $start, $end);

            // Top vendedores (por nombre corto, nunca correo)
            $extraSellerIds = $orders->pluck('seller_id')->filter()->diff(array_keys($usersMap))->unique()->all();
            if (! empty($extraSellerIds) && DbSchema::hasTable('users')) {
                foreach (DB::table('users')->whereIn('id', $extraSellerIds)->pluck('name', 'id') as $uid => $uName) {
                    $usersMap[(int) $uid] = (string) $uName;
                }
            }

            foreach ($orders as $o) {
                $uid = (int) ($o->seller_id ?? 0);
                $sellerName = $usersMap[$uid] ?? 'Sin asignar';
                if (! isset($sellerAgg[$uid])) {
                    $sellerAgg[$uid] = ['name' => $sellerName, 'orders' => 0, 'total' => 0.0];
                }
                $sellerAgg[$uid]['orders']++;
                $sellerAgg[$uid]['total'] += (float) $o->amount_total;
            }

            // Últimas ventas
            $recentSales = $orders
                ->sortByDesc('dt')
                ->take(6)
                ->map(function ($o) use ($usersMap): array {
                    $stateRaw = (string) ($o->state ?? '');
                    [$stateLabel, $stateColor] = match ($stateRaw) {
                        'paid' => ['Pagado', 'success'],
                        'done' => ['Completado', 'success'],
                        'invoiced' => ['Facturado', 'info'],
                        'cancel' => ['Cancelado', 'danger'],
                        default => [ucfirst($stateRaw ?: '—'), 'gray'],
                    };

                    return [
                        'date'   => $o->dt ? Carbon::parse($o->dt)->format('d/m H:i') : '—',
                        'name'   => $o->reference ?: ($o->name ?: "#{$o->id}"),
                        'seller' => $usersMap[(int) ($o->seller_id ?? 0)] ?? '—',
                        'state'  => $stateLabel,
                        'color'  => $stateColor,
                        'total'  => number_format((float) ($o->amount_total ?? 0), 2, '.', ','),
                    ];
                })
                ->values()
                ->all();

            if (! empty($orderIds) && DbSchema::hasTable('pos_order_lines')) {
                $lines = DB::table('pos_order_lines as l')
                    ->leftJoin('products_products as p', 'p.id', '=', 'l.product_id')
                    ->leftJoin('products_categories as c', 'c.id', '=', 'p.category_id')
                    ->whereIn('l.order_id', $orderIds)
                    ->select([
                        'l.product_id',
                        'l.qty',
                        'l.price_subtotal_incl',
                        DB::raw('COALESCE(p.name, l.full_product_name, l.name) as product_name'),
                        'c.name as category_name',
                    ])
                    ->get();

                $unitsSold = (float) $lines->sum('qty');

                $prodAgg = [];
                foreach ($lines as $line) {
                    $amt = (float) ($line->price_subtotal_incl ?? 0);
                    $qty = (float) ($line->qty ?? 0);

                    $catName = (string) ($line->category_name ?: 'Sin categoría');
                    if ($catName === 'All') {
                        $catName = 'Sin categoría';
                    }
                    $catAgg[$catName] = ($catAgg[$catName] ?? 0.0) + $amt;

                    $pKey = (string) ($line->product_id ?: $line->product_name);
                    if (! isset($prodAgg[$pKey])) {
                        $prodAgg[$pKey] = ['name' => (string) ($line->product_name ?: 'Producto'), 'qty' => 0.0, 'total' => 0.0];
                    }
                    $prodAgg[$pKey]['qty'] += $qty;
                    $prodAgg[$pKey]['total'] += $amt;
                }

                usort($prodAgg, fn (array $a, array $b): int => $b['total'] <=> $a['total']);
                $topProducts = array_slice($prodAgg, 0, 6);
            }
        }

        // Ordenar y construir Top vendedores y Ventas por categoría (incluyendo 0 ventas)
        if ($effectiveSellerId !== null) {
            $sellerAgg = isset($sellerAgg[$effectiveSellerId]) ? [$effectiveSellerId => $sellerAgg[$effectiveSellerId]] : [];
        }
        usort($sellerAgg, fn (array $a, array $b): int => $b['total'] <=> $a['total'] ?: strcmp($a['name'], $b['name']));
        $topSellers = $isAdmin ? array_slice($sellerAgg, 0, 10) : [];

        uksort($catAgg, fn (string $a, string $b): int => $catAgg[$b] <=> $catAgg[$a] ?: strcmp($a, $b));
        $catTotalSum = array_sum($catAgg);
        foreach ($catAgg as $catName => $sum) {
            $categorySales[] = [
                'name'    => $catName,
                'total'   => $sum,
                'fmt'     => number_format($sum, 2, '.', ','),
                'percent' => $catTotalSum > 0 ? round(($sum / $catTotalSum) * 100, 1) : 0.0,
            ];
        }

        // Stock en alerta (productos físicos ≤ 5 o agotados)
        $alertCount = 0;
        if (DbSchema::hasTable('inventories_product_quantities') && DbSchema::hasTable('inventories_locations')) {
            $stockMap = DB::table('inventories_product_quantities as pq')
                ->join('inventories_locations as loc', 'loc.id', '=', 'pq.location_id')
                ->where('loc.type', LocationType::INTERNAL->value)
                ->where('loc.is_scrap', false)
                ->selectRaw('pq.product_id, SUM(pq.quantity) as total_qty')
                ->groupBy('pq.product_id')
                ->pluck('total_qty', 'pq.product_id')
                ->map(fn ($v): float => (float) $v)
                ->all();

            $parents = Product::query()
                ->whereNull('parent_id')
                ->with(['variants'])
                ->get(['id', 'reference', 'type']);

            foreach ($parents as $product) {
                $typeVal = is_object($product->type) && isset($product->type->value)
                    ? (string) $product->type->value
                    : (string) ($product->type ?? '');
                if ($typeVal === 'service' || strtoupper((string) ($product->reference ?? '')) === 'DISCOUNT') {
                    continue;
                }

                $qty = $product->variants->isNotEmpty()
                    ? (float) $product->variants->sum(fn ($v): float => (float) ($stockMap[$v->id] ?? 0))
                    : (float) ($stockMap[$product->id] ?? 0);

                if ($qty <= 5) {
                    $alertCount++;
                }
            }
        }

        $maxSeries = 0.0;
        foreach ($series as $pt) {
            if ($pt['value'] > $maxSeries) {
                $maxSeries = $pt['value'];
            }
        }

        return [
            'isAdmin'        => $isAdmin,
            'period'         => $this->period,
            'periodLabel'    => $periodLabel,
            'currencySymbol' => $currencySymbol,
            'totalRevenue'   => number_format($totalRevenue, 2, '.', ','),
            'totalOrders'    => $totalOrders,
            'unitsSold'      => rtrim(rtrim(number_format($unitsSold, 4, '.', ''), '0'), '.') ?: '0',
            'alertCount'     => $alertCount,
            'series'         => $series,
            'maxSeries'      => $maxSeries > 0 ? $maxSeries : 1.0,
            'categorySales'  => $categorySales,
            'topProducts'    => $topProducts,
            'topSellers'     => $topSellers,
            'recentSales'    => $recentSales,
        ];
    }

    /**
     * @return array<int, array{label: string, value: float, fmt: string}>
     */
    private function buildRevenueSeries($orders, Carbon $start, Carbon $end): array
    {
        $buckets = [];
        if ($this->period === 'day') {
            for ($h = 0; $h <= 23; $h++) {
                $key = sprintf('%02d', $h);
                $buckets[$key] = ['label' => $key.'h', 'value' => 0.0];
            }
            foreach ($orders as $o) {
                $key = Carbon::parse($o->dt)->format('H');
                if (isset($buckets[$key])) {
                    $buckets[$key]['value'] += (float) $o->amount_total;
                }
            }
        } elseif ($this->period === 'week' || $this->period === 'custom') {
            $cursor = $start->copy()->startOfDay();
            $limit = 0;
            while ($cursor->lte($end) && $limit < 62) {
                $key = $cursor->format('Y-m-d');
                $buckets[$key] = ['label' => $cursor->format('d/m'), 'value' => 0.0];
                $cursor->addDay();
                $limit++;
            }
            foreach ($orders as $o) {
                $key = Carbon::parse($o->dt)->format('Y-m-d');
                if (isset($buckets[$key])) {
                    $buckets[$key]['value'] += (float) $o->amount_total;
                }
            }
        } elseif ($this->period === 'year') {
            $months = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
            for ($m = 1; $m <= 12; $m++) {
                $key = sprintf('%02d', $m);
                $buckets[$key] = ['label' => $months[$m - 1], 'value' => 0.0];
            }
            foreach ($orders as $o) {
                $key = Carbon::parse($o->dt)->format('m');
                if (isset($buckets[$key])) {
                    $buckets[$key]['value'] += (float) $o->amount_total;
                }
            }
        } else {
            $daysInMonth = $start->daysInMonth;
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $key = sprintf('%02d', $d);
                $buckets[$key] = ['label' => (string) $d, 'value' => 0.0];
            }
            foreach ($orders as $o) {
                $key = Carbon::parse($o->dt)->format('d');
                if (isset($buckets[$key])) {
                    $buckets[$key]['value'] += (float) $o->amount_total;
                }
            }
        }

        return array_values(array_map(fn (array $b): array => [
            'label' => $b['label'],
            'value' => $b['value'],
            'fmt'   => number_format($b['value'], 2, '.', ','),
        ], $buckets));
    }

    private function resolveCurrencySymbol(): string
    {
        $currency = null;
        if (class_exists(CurrencySettings::class) && class_exists(Currency::class)) {
            try {
                $defaultCurrencyId = app(CurrencySettings::class)->default_currency_id;
                if ($defaultCurrencyId) {
                    $currency = Currency::where('id', $defaultCurrencyId)->first(['name', 'symbol']);
                }
            } catch (\Throwable) {
            }
        }
        if (! $currency && class_exists(CompanyContext::class)) {
            $currency = app(CompanyContext::class)->currentCompany()?->currency;
        }
        if (! $currency && class_exists(Company::class)) {
            $currency = Company::with('currency')->orderBy('id')->first()?->currency;
        }

        return $currency?->symbol ?: ($currency?->name ?: config('app.currency', 'S/'));
    }
}
