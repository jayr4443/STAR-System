@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<div>
    @php
        use Illuminate\Support\Facades\DB;
        use Illuminate\Support\Facades\Cache;
        use Carbon\Carbon;

        $now = now();
        $firstName = explode(' ', auth()->user()->name)[0] ?? 'User';
        $selectedYear = (int) request('year', $now->year);
        $selectedMonth = request('month', '');
        if ($selectedYear > $now->year) $selectedYear = $now->year;
        $monthNumber = $selectedMonth !== '' ? max(1, min(12, (int) $selectedMonth)) : null;

        $safeCount = function ($callback, $fallback = 0) {
            try {
                return (int) $callback();
            } catch (\Throwable $e) {
                return (int) $fallback;
            }
        };

        // Cache short-lived dashboard data so every refresh does not recompute all totals.
        // Use Redis in production for best result: CACHE_DRIVER=redis / CACHE_STORE=redis.
        $dashboardCounts = Cache::remember('dashboard:counts:' . today()->toDateString(), 300, function () use ($safeCount) {
            try {
                $counts = DB::table('tbl_bookings')
                    ->selectRaw("
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
                        SUM(CASE WHEN status = 'booked' THEN 1 ELSE 0 END) as booked_orders,
                        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
                        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_orders,
                        COUNT(*) as total_bookings
                    ")
                    ->first();

                $pendingBookings = (int) ($counts->pending_orders ?? 0);
                $bookedBookings = (int) ($counts->booked_orders ?? 0);
                $completedBookings = (int) ($counts->completed_orders ?? 0);
                $cancelledBookings = (int) ($counts->cancelled_orders ?? 0);
                $totalBookings = (int) ($counts->total_bookings ?? 0);
            } catch (\Throwable $e) {
                $pendingBookings = \App\Models\Booking::where('status', 'pending')->count();
                $bookedBookings = \App\Models\Booking::where('status', 'booked')->count();
                $completedBookings = \App\Models\Booking::where('status', 'completed')->count();
                $cancelledBookings = \App\Models\Booking::where('status', 'cancelled')->count();
                $totalBookings = \App\Models\Booking::count();
            }

            $completedToday = $safeCount(fn () => \App\Models\Booking::where('status', 'completed')
                ->where('completed_at', '>=', today()->startOfDay())
                ->where('completed_at', '<=', today()->endOfDay())
                ->count());

            $draftPicklists = $safeCount(fn () => DB::table('tbl_picklists')->where('status', 'draft')->count());
            $generatedDocuments = $safeCount(fn () => DB::table('tbl_delivery_documents')->where('status', 'generated')->count());
            $totalDocuments = $safeCount(fn () => DB::table('tbl_delivery_documents')->count());
            $picklistedBookings = $safeCount(fn () => DB::table('tbl_bookings as b')->join('tbl_picklists as pl', 'pl.booking_id', '=', 'b.id')->distinct()->count('b.id'));
            $documentedBookings = $safeCount(fn () => DB::table('tbl_bookings as b')->join('tbl_delivery_documents as dd', 'dd.booking_id', '=', 'b.id')->distinct()->count('b.id'));
            $avgFulfillmentDays = 0;

            try {
                $avgFulfillmentDays = (float) (DB::table('tbl_bookings')
                    ->where('status', 'completed')
                    ->whereNotNull('completed_at')
                    ->whereNotNull('created_at')
                    ->selectRaw('AVG(DATEDIFF(completed_at, created_at)) as avg_days')
                    ->value('avg_days') ?? 0);
            } catch (\Throwable $e) {}

            return compact(
                'pendingBookings', 'bookedBookings', 'completedBookings', 'cancelledBookings', 'totalBookings',
                'completedToday', 'draftPicklists', 'generatedDocuments', 'totalDocuments',
                'picklistedBookings', 'documentedBookings', 'avgFulfillmentDays'
            );
        });

        extract($dashboardCounts);
        $activeBookings = $pendingBookings + $bookedBookings;
        $cancellationRate = $totalBookings > 0 ? ($cancelledBookings / $totalBookings) * 100 : 0;

        $masterData = Cache::remember('dashboard:master-data:' . today()->toDateString(), 600, function () use ($safeCount) {
            $activeProducts = $safeCount(fn () => DB::table('tbl_products')->where('is_active', 1)->count());
            $activeCustomers = $safeCount(fn () => DB::table('tbl_customers')->where('is_active', 1)->count());
            $activePillars = $safeCount(fn () => DB::table('tbl_pillars')->where('is_active', 1)->count());
            $activeUsers = $safeCount(fn () => DB::table('tbl_users')->where('is_active', 1)->count());
            $totalPrices = $safeCount(fn () => DB::table('tbl_product_prices')->count());
            $activePrices = $safeCount(fn () => DB::table('tbl_product_prices')->where('is_active', 1)->count());
            $totalDiscounts = $safeCount(fn () => DB::table('tbl_discounts')->count());
            $activeDiscounts = $safeCount(fn () => DB::table('tbl_discounts')
                ->where('is_active', 1)
                ->where('valid_from', '<=', today()->endOfDay())
                ->where(function ($q) {
                    $q->whereNull('valid_to')->orWhere('valid_to', '>=', today()->startOfDay());
                })
                ->count()
            );
            $expiringDiscounts = $safeCount(fn () => DB::table('tbl_discounts')
                ->where('is_active', 1)
                ->whereNotNull('valid_to')
                ->where('valid_to', '>=', today()->startOfDay())
                ->where('valid_to', '<=', today()->addDays(30)->endOfDay())
                ->count()
            );

            return compact('activeProducts', 'activeCustomers', 'activePillars', 'activeUsers', 'totalPrices', 'activePrices', 'totalDiscounts', 'activeDiscounts', 'expiringDiscounts');
        });

        extract($masterData);

        $recentBookings = Cache::remember('dashboard:recent-bookings', 120, function () {
            try {
                return DB::table('v_booking_list')->orderBy('created_at', 'desc')->limit(5)->get();
            } catch (\Throwable $e) {
                return \App\Models\Booking::orderBy('created_at', 'desc')->limit(5)->get();
            }
        });

        $discountSummary = Cache::remember('dashboard:discount-summary', 600, function () {
            return DB::table('tbl_discounts as d')
                ->leftJoin('tbl_pillars as p', 'p.id', '=', 'd.pillar_id')
                ->select(
                    'd.pillar_id',
                    'p.pillar_number',
                    'p.pillar_name',
                    DB::raw('COUNT(*) as total_records'),
                    DB::raw('SUM(CASE WHEN d.is_active = 1 THEN 1 ELSE 0 END) as active_records'),
                    DB::raw('AVG(d.max_value_pct) as avg_max_discount_pct'),
                    DB::raw('MAX(d.max_value_pct) as max_discount_pct'),
                    DB::raw('MIN(d.valid_from) as earliest_valid_from'),
                    DB::raw('MAX(d.valid_to) as latest_valid_to')
                )
                ->groupBy('d.pillar_id', 'p.pillar_number', 'p.pillar_name')
                ->orderBy('p.pillar_number')
                ->get();
        });

        $availableYears = Cache::remember('dashboard:available-years', 3600, function () use ($now) {
            $availableYears = collect(range($now->year, max($now->year - 5, $now->year - 10)));
            try {
                $dbYears = DB::table('tbl_bookings')->selectRaw('YEAR(created_at) as year')->whereNotNull('created_at')->distinct()->orderByDesc('year')->pluck('year')->filter();
                if ($dbYears->count()) $availableYears = $dbYears;
            } catch (\Throwable $e) {}
            return $availableYears;
        });

        $analytics = Cache::remember("dashboard:analytics:{$selectedYear}:" . ($monthNumber ?: 'all'), 300, function () use ($selectedYear, $monthNumber, $safeCount) {
            $completionDateExpr = DB::raw('COALESCE(b.completed_at, b.updated_at)');

            $analyticsBase = DB::table('tbl_bookings as b')
                ->leftJoin('tbl_booking_items as bi', 'bi.booking_id', '=', 'b.id')
                ->where('b.status', 'completed')
                ->whereYear($completionDateExpr, $selectedYear)
                ->when($monthNumber, fn($q) => $q->whereMonth($completionDateExpr, $monthNumber));

            $earnedAmount = 0;
            try { $earnedAmount = (float) (clone $analyticsBase)->sum('bi.total_amount'); } catch (\Throwable $e) {}
            $analyticsCompleted = $safeCount(fn () => (clone $analyticsBase)->distinct('b.id')->count('b.id'));
            $avgOrderValue = $analyticsCompleted > 0 ? $earnedAmount / $analyticsCompleted : 0;

            $discountImpact = ['gross' => 0.0, 'net' => 0.0, 'discount' => 0.0, 'rate' => 0.0];
            try {
                $impactRow = (clone $analyticsBase)
                    ->selectRaw('COALESCE(SUM(bi.unit_price * bi.quantity),0) as gross, COALESCE(SUM(bi.total_amount),0) as net')
                    ->first();
                $gross = (float) ($impactRow->gross ?? 0);
                $net = (float) ($impactRow->net ?? 0);
                $discountImpact = [
                    'gross' => $gross,
                    'net' => $net,
                    'discount' => max(0, $gross - $net),
                    'rate' => $gross > 0 ? ((($gross - $net) / $gross) * 100) : 0,
                ];
            } catch (\Throwable $e) {}

            $bestSellerByQty = null;
            try {
                $bestSellerByQty = DB::table('tbl_bookings as b')
                    ->join('tbl_booking_items as bi', 'bi.booking_id', '=', 'b.id')
                    ->join('tbl_products as pr', 'pr.id', '=', 'bi.product_id')
                    ->where('b.status', 'completed')
                    ->whereYear($completionDateExpr, $selectedYear)
                    ->when($monthNumber, fn($q) => $q->whereMonth($completionDateExpr, $monthNumber))
                    ->groupBy('bi.product_id', 'pr.material_code', 'pr.material_description', 'pr.unit_of_measure')
                    ->selectRaw('pr.material_code, pr.material_description, pr.unit_of_measure, SUM(bi.quantity) as total_qty, SUM(bi.total_amount) as total_amount')
                    ->orderByDesc('total_qty')
                    ->first();
            } catch (\Throwable $e) {}

            try {
                $monthlyPerfRows = DB::table('tbl_bookings as b')
                    ->leftJoin('tbl_booking_items as bi', 'bi.booking_id', '=', 'b.id')
                    ->where('b.status', 'completed')
                    ->whereYear($completionDateExpr, $selectedYear)
                    ->selectRaw('MONTH(COALESCE(b.completed_at, b.updated_at)) as month_no, COALESCE(SUM(bi.total_amount),0) as revenue, COUNT(DISTINCT b.id) as orders')
                    ->groupBy(DB::raw('MONTH(COALESCE(b.completed_at, b.updated_at))'))
                    ->get()
                    ->keyBy('month_no');
            } catch (\Throwable $e) { $monthlyPerfRows = collect(); }

            $monthlyPerformance = collect();
            $prevMonthRevenue = null;
            for ($m = 1; $m <= 12; $m++) {
                $row = $monthlyPerfRows[$m] ?? null;
                $revenue = (float) ($row->revenue ?? 0);
                $orders = (int) ($row->orders ?? 0);
                $monthlyPerformance->push([
                    'month' => Carbon::create()->month($m)->format('M'),
                    'revenue' => $revenue,
                    'orders' => $orders,
                    'aov' => $orders > 0 ? $revenue / $orders : 0,
                    'growth' => ($prevMonthRevenue !== null && $prevMonthRevenue > 0) ? (($revenue - $prevMonthRevenue) / $prevMonthRevenue) * 100 : null,
                ]);
                $prevMonthRevenue = $revenue;
            }

            $monthlyEarned = $monthlyPerformance->map(fn ($r) => ['month' => $r['month'], 'value' => $r['revenue']]);
            $maxMonthlyEarned = max(1, (float) $monthlyEarned->max('value'));

            if ($monthNumber) {
                $prevMonth = $monthNumber - 1;
                $prevYear = $selectedYear;
                if ($prevMonth < 1) { $prevMonth = 12; $prevYear = $selectedYear - 1; }
                $prevLabel = Carbon::create()->month($prevMonth)->format('F') . " {$prevYear}";
            } else {
                $prevMonth = null;
                $prevYear = $selectedYear - 1;
                $prevLabel = "{$prevYear} (whole year)";
            }

            $prevEarned = 0;
            try {
                $prevBase = DB::table('tbl_bookings as b')
                    ->leftJoin('tbl_booking_items as bi', 'bi.booking_id', '=', 'b.id')
                    ->where('b.status', 'completed')
                    ->whereYear($completionDateExpr, $prevYear)
                    ->when($prevMonth, fn($q) => $q->whereMonth($completionDateExpr, $prevMonth));
                $prevEarned = (float) $prevBase->sum('bi.total_amount');
            } catch (\Throwable $e) {}
            $growthPct = $prevEarned > 0 ? (($earnedAmount - $prevEarned) / $prevEarned) * 100 : ($earnedAmount > 0 ? 100 : 0);

            $pillarBreakdown = collect();
            try {
                $pillarBreakdown = DB::table('tbl_bookings as b')
                    ->leftJoin('tbl_booking_items as bi', 'bi.booking_id', '=', 'b.id')
                    ->leftJoin('tbl_pillars as p', 'p.id', '=', 'b.pillar_id')
                    ->where('b.status', 'completed')
                    ->whereYear($completionDateExpr, $selectedYear)
                    ->when($monthNumber, fn($q) => $q->whereMonth($completionDateExpr, $monthNumber))
                    ->groupBy('b.pillar_id', 'p.pillar_name')
                    ->selectRaw('COALESCE(p.pillar_name, "Unassigned") as pillar_name, COALESCE(SUM(bi.total_amount),0) as total_amount, COUNT(DISTINCT b.id) as order_count')
                    ->orderByDesc('total_amount')
                    ->get();
            } catch (\Throwable $e) {}
            $maxPillarAmount = max(1, (float) $pillarBreakdown->max('total_amount'));

            $topProducts = collect();
            try {
                $topProducts = DB::table('tbl_bookings as b')
                    ->join('tbl_booking_items as bi', 'bi.booking_id', '=', 'b.id')
                    ->join('tbl_products as pr', 'pr.id', '=', 'bi.product_id')
                    ->where('b.status', 'completed')
                    ->whereYear($completionDateExpr, $selectedYear)
                    ->when($monthNumber, fn($q) => $q->whereMonth($completionDateExpr, $monthNumber))
                    ->groupBy('bi.product_id', 'pr.material_code', 'pr.material_description')
                    ->selectRaw('pr.material_code, pr.material_description, SUM(bi.quantity) as total_qty, SUM(bi.total_amount) as total_amount')
                    ->orderByDesc('total_amount')
                    ->limit(5)
                    ->get();
            } catch (\Throwable $e) {}
            $maxProductAmount = max(1, (float) $topProducts->max('total_amount'));

            $topCustomers = collect();
            try {
                $topCustomers = DB::table('tbl_bookings as b')
                    ->join('tbl_booking_items as bi', 'bi.booking_id', '=', 'b.id')
                    ->leftJoin('tbl_customers as c', 'c.id', '=', 'b.customer_id')
                    ->where('b.status', 'completed')
                    ->whereYear($completionDateExpr, $selectedYear)
                    ->when($monthNumber, fn($q) => $q->whereMonth($completionDateExpr, $monthNumber))
                    ->groupBy('b.customer_id', 'c.name')
                    ->selectRaw('COALESCE(c.name, "Unknown Customer") as customer_name, SUM(bi.total_amount) as total_amount, COUNT(DISTINCT b.id) as order_count')
                    ->orderByDesc('total_amount')
                    ->limit(5)
                    ->get();
            } catch (\Throwable $e) {}
            $maxCustomerAmount = max(1, (float) $topCustomers->max('total_amount'));

            return compact(
                'earnedAmount', 'analyticsCompleted', 'avgOrderValue', 'discountImpact', 'bestSellerByQty',
                'monthlyPerformance', 'monthlyEarned', 'maxMonthlyEarned', 'prevEarned', 'growthPct', 'prevLabel',
                'pillarBreakdown', 'maxPillarAmount', 'topProducts', 'maxProductAmount', 'topCustomers', 'maxCustomerAmount'
            );
        });

        extract($analytics);

        $funnelSteps = [
            ['label' => 'Bookings', 'value' => $totalBookings],
            ['label' => 'Picklisted', 'value' => $picklistedBookings],
            ['label' => 'Documented', 'value' => $documentedBookings],
            ['label' => 'Completed', 'value' => $completedBookings],
        ];
        $maxFunnelValue = max(1, collect($funnelSteps)->max('value'));

        $workflowCards = [
            ['label' => 'Booking Queue', 'value' => $activeBookings, 'sub' => "{$pendingBookings} pending · {$bookedBookings} booked", 'color' => '#1B3A6B', 'icon' => '📄'],
            ['label' => 'Picklists Draft', 'value' => $draftPicklists, 'sub' => 'Ready for DPC processing', 'color' => '#7C3AED', 'icon' => '📋'],
            ['label' => 'Documents Generated', 'value' => $generatedDocuments, 'sub' => "{$totalDocuments} total documents", 'color' => '#C8102E', 'icon' => '📑'],
            ['label' => 'Completed Today', 'value' => $completedToday, 'sub' => "{$completedBookings} completed all time", 'color' => '#166534', 'icon' => '✅'],
        ];

        $masterCards = [
            ['label' => 'Products', 'value' => $activeProducts, 'sub' => 'Active material master records', 'color' => '#2563EB', 'icon' => '📦'],
            ['label' => 'Customers', 'value' => $activeCustomers, 'sub' => 'Active customer master records', 'color' => '#7C3AED', 'icon' => '👥'],
            ['label' => 'List Prices', 'value' => $activePrices, 'sub' => "{$totalPrices} total price records", 'color' => '#0891B2', 'icon' => '💰'],
            ['label' => 'Discounts', 'value' => $activeDiscounts, 'sub' => "{$totalDiscounts} total · {$expiringDiscounts} expiring soon", 'color' => '#D97706', 'icon' => '🏷️'],
            ['label' => 'Pillars', 'value' => $activePillars, 'sub' => 'Active sales pillars', 'color' => '#0F766E', 'icon' => '🏛️'],
            ['label' => 'Users', 'value' => $activeUsers, 'sub' => 'Active system users', 'color' => '#4B5563', 'icon' => '👤'],
        ];
    @endphp

    <div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;">
        <div>
            <div class="page-title">Good {{ $now->hour < 12 ? 'morning' : ($now->hour < 18 ? 'afternoon' : 'evening') }}, {{ $firstName }} 👋</div>
            <div class="page-subtitle">{{ auth()->user()->role?->name ?? 'User' }} · STAR-DO System · <span id="live-clock" data-now="{{ $now->toIso8601String() }}">{{ $now->format('M d, Y h:i:s A') }}</span></div>
        </div>
        <a href="{{ route('dashboard') }}" class="btn btn-outline" style="font-size:12px;text-decoration:none;">⟳ Refresh</a>
    </div>

    @can('view-aging')
    <div class="card mb-4">
        <div class="card-header">
            <div><div class="card-title">💰 Accounts Receivable Aging</div><div style="font-size:11px;color:var(--gray-400);">CMCU — current outstanding balances by bucket</div></div>
            <a href="{{ route('aging.index') }}" class="btn btn-outline" style="font-size:12px;text-decoration:none;">View Aging →</a>
        </div>
        <div style="padding:14px;display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;">
            @php
                $agingSummary = \Illuminate\Support\Facades\Cache::remember('dashboard:aging-summary', 300, function () {
                    return \Illuminate\Support\Facades\DB::table('v_aging_summary')->get();
                });
            @endphp
            @foreach(\App\Models\Aging::BUCKETS as $bucket)
                <div style="border:1px solid var(--gray-200,#e2e8f0);border-radius:8px;padding:10px;">
                    <div style="font-size:11px;color:#718096;text-transform:uppercase;">{{ $bucket }}</div>
                    <div style="font-size:16px;font-weight:700;">₱{{ number_format($agingSummary->where('aging_bucket', $bucket)->sum('total_amount'), 2) }}</div>
                </div>
            @endforeach
        </div>
    </div>
    @endcan

    <div class="card mb-4 analytics-card">
        <div class="card-header" style="align-items:flex-start;gap:16px;flex-wrap:wrap;">
            <div>
                <div class="card-title">📈 Sales Analytics</div>
                <div style="font-size:11px;color:var(--gray-400);">Completed transaction earnings by selected month or year</div>
            </div>
            <form method="GET" action="{{ route('dashboard') }}" style="display:flex;gap:8px;align-items:end;flex-wrap:wrap;">
                <div>
                    <label class="form-label" style="font-size:10px;margin-bottom:3px;">YEAR</label>
                    <select name="year" class="form-control" style="min-width:105px;" onchange="this.form.submit()">
                        @foreach($availableYears as $year)
                            <option value="{{ $year }}" @selected((int)$year === $selectedYear)>{{ $year }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" style="font-size:10px;margin-bottom:3px;">MONTH</label>
                    <select name="month" class="form-control" style="min-width:145px;" onchange="this.form.submit()">
                        <option value="">Whole Year</option>
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" @selected($monthNumber === $m)>{{ Carbon::create()->month($m)->format('F') }}</option>
                        @endfor
                    </select>
                </div>
            </form>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;padding:16px;">
            <div class="dash-card metric-card"><div class="metric-label">{{ $monthNumber ? Carbon::create()->month($monthNumber)->format('F') : 'Year' }} Earned</div><div class="metric-value">₱{{ number_format($earnedAmount, 2) }}</div><div class="metric-sub">Completed sales value for {{ $selectedYear }}</div></div>
            <div class="dash-card metric-card"><div class="metric-label">Completed Transactions</div><div class="metric-value">{{ number_format($analyticsCompleted) }}</div><div class="metric-sub">Filtered completed bookings</div></div>
            <div class="dash-card metric-card"><div class="metric-label">Average Order Value</div><div class="metric-value">₱{{ number_format($avgOrderValue, 2) }}</div><div class="metric-sub">Earned ÷ completed transactions</div></div>
            <div class="dash-card metric-card">
                <div class="metric-label">vs. Previous Period</div>
                <div class="metric-value" style="color:{{ $growthPct >= 0 ? '#166534' : '#DC2626' }};">
                    {{ $growthPct >= 0 ? '▲' : '▼' }} {{ number_format(abs($growthPct), 1) }}%
                </div>
                <div class="metric-sub">Earned vs {{ $prevLabel }} (₱{{ number_format($prevEarned, 2) }})</div>
            </div>
        </div>
        <div style="padding:0 16px 18px;">
            <div class="mini-chart">
                @foreach($monthlyEarned as $point)
                    <div class="bar-wrap" title="{{ $point['month'] }}: ₱{{ number_format($point['value'], 2) }}">
                        <div class="bar" style="height:{{ max(6, ($point['value'] / $maxMonthlyEarned) * 100) }}%;"></div>
                        <span>{{ $point['month'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <div>
                <div class="card-title">💸 Discount Impact & Best Seller</div>
                <div style="font-size:11px;color:var(--gray-400);">
                    {{ $monthNumber ? Carbon::create()->month($monthNumber)->format('F') : 'Whole year' }} {{ $selectedYear }} —
                    gross/net figures use list price vs. actual booked amount. No cost/COGS data exists in this
                    system, so this is a discount-impact view, not gross profit.
                </div>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;padding:16px;">
            <div class="dash-card metric-card" style="margin:0;">
                <div class="metric-label">Gross Sales</div>
                <div class="metric-value" style="font-size:22px;">₱{{ number_format($discountImpact['gross'], 2) }}</div>
                <div class="metric-sub">List price × quantity, before discounts</div>
            </div>
            <div class="dash-card metric-card" style="margin:0;">
                <div class="metric-label">Net Sales</div>
                <div class="metric-value" style="font-size:22px;">₱{{ number_format($discountImpact['net'], 2) }}</div>
                <div class="metric-sub">Actual booked amount</div>
            </div>
            <div class="dash-card metric-card" style="margin:0;">
                <div class="metric-label">Discount Given</div>
                <div class="metric-value" style="font-size:22px;color:#D97706;">₱{{ number_format($discountImpact['discount'], 2) }}</div>
                <div class="metric-sub">{{ number_format($discountImpact['rate'], 1) }}% effective discount rate</div>
            </div>
            <div class="dash-card metric-card" style="margin:0;">
                <div class="metric-label">Best Seller (by Qty)</div>
                @if($bestSellerByQty)
                    <div class="metric-value" style="font-size:16px;">{{ Str::limit($bestSellerByQty->material_description, 24) }}</div>
                    <div class="metric-sub">{{ $bestSellerByQty->material_code }} · {{ number_format($bestSellerByQty->total_qty, 0) }} {{ $bestSellerByQty->unit_of_measure }} · ₱{{ number_format($bestSellerByQty->total_amount, 2) }}</div>
                @else
                    <div class="metric-value" style="font-size:16px;color:var(--gray-400);">No data</div>
                    <div class="metric-sub">No completed items for this period</div>
                @endif
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <div>
                <div class="card-title">📅 Monthly Performance — {{ $selectedYear }}</div>
                <div style="font-size:11px;color:var(--gray-400);">Revenue, orders, average order value, and month-over-month growth</div>
            </div>
        </div>
        <div style="padding:0 20px 20px;overflow-x:auto;">
            <table class="table" style="font-size:13px;">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th style="text-align:right;">Revenue</th>
                        <th style="text-align:right;">Orders</th>
                        <th style="text-align:right;">Avg Order Value</th>
                        <th style="text-align:right;">MoM Growth</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($monthlyPerformance as $row)
                    <tr @if($monthNumber && Carbon::create()->month($monthNumber)->format('M') === $row['month']) style="background:#EFF6FF;" @endif>
                        <td><strong>{{ $row['month'] }}</strong></td>
                        <td style="text-align:right;">₱{{ number_format($row['revenue'], 2) }}</td>
                        <td style="text-align:right;">{{ number_format($row['orders']) }}</td>
                        <td style="text-align:right;">₱{{ number_format($row['aov'], 2) }}</td>
                        <td style="text-align:right;">
                            @if($row['growth'] === null)
                                <span style="color:var(--gray-400);">—</span>
                            @else
                                <span style="color:{{ $row['growth'] >= 0 ? '#166534' : '#DC2626' }};font-weight:700;">
                                    {{ $row['growth'] >= 0 ? '▲' : '▼' }} {{ number_format(abs($row['growth']), 1) }}%
                                </span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <div>
                <div class="card-title">📊 Operational Status</div>
                <div style="font-size:11px;color:var(--gray-400);">Current activity across booking, picklist, and document processing</div>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;padding:16px;">
            @foreach($workflowCards as $card)
            <div class="dash-card" style="border-left:4px solid {{ $card['color'] }};">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;">
                    <div>
                        <div style="font-size:12px;color:var(--gray-500);font-weight:700;">{{ $card['label'] }}</div>
                        <div style="font-size:28px;font-weight:900;color:{{ $card['color'] }};line-height:1.1;">{{ number_format($card['value']) }}</div>
                    </div>
                    <div style="font-size:22px;">{{ $card['icon'] }}</div>
                </div>
                <div style="font-size:11px;color:var(--gray-400);margin-top:6px;">{{ $card['sub'] }}</div>
            </div>
            @endforeach
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <div>
                <div class="card-title">🧾 Master Data Health</div>
                <div style="font-size:11px;color:var(--gray-400);">Active records used by bookings, pricing, customers, and discounts</div>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;padding:16px;">
            @foreach($masterCards as $card)
            <div class="dash-card">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <div style="font-size:12px;font-weight:800;color:var(--gray-600);">{{ $card['label'] }}</div>
                    <div style="font-size:20px;">{{ $card['icon'] }}</div>
                </div>
                <div style="font-size:25px;font-weight:900;color:{{ $card['color'] }};line-height:1.15;">{{ number_format($card['value']) }}</div>
                <div style="font-size:11px;color:var(--gray-400);margin-top:4px;">{{ $card['sub'] }}</div>
            </div>
            @endforeach
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <div>
                <div class="card-title">🔍 Deeper Sales Insights</div>
                <div style="font-size:11px;color:var(--gray-400);">Rankings for {{ $monthNumber ? Carbon::create()->month($monthNumber)->format('F') : 'the whole year' }} {{ $selectedYear }} — same filter as Sales Analytics above</div>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:0;">
            {{-- Sales by Pillar --}}
            <div style="padding:16px;border-right:1px solid var(--gray-100);">
                <div style="font-size:12px;font-weight:800;color:var(--gray-600);margin-bottom:10px;">🏛️ Sales by Pillar</div>
                @forelse($pillarBreakdown as $row)
                    <div class="rank-row">
                        <div class="rank-row-top">
                            <span class="rank-row-label">{{ $row->pillar_name }}</span>
                            <span class="rank-row-value">₱{{ number_format($row->total_amount, 2) }}</span>
                        </div>
                        <div class="rank-bar-track"><div class="rank-bar-fill" style="width:{{ max(3, ($row->total_amount / $maxPillarAmount) * 100) }}%;background:#1B3A6B;"></div></div>
                        <div class="rank-row-sub">{{ $row->order_count }} completed order{{ $row->order_count == 1 ? '' : 's' }}</div>
                    </div>
                @empty
                    <div style="padding:16px 0;text-align:center;color:var(--gray-400);font-size:12px;">No data for this period.</div>
                @endforelse
            </div>

            {{-- Top Products --}}
            <div style="padding:16px;border-right:1px solid var(--gray-100);">
                <div style="font-size:12px;font-weight:800;color:var(--gray-600);margin-bottom:10px;">📦 Top 5 Products</div>
                @forelse($topProducts as $row)
                    <div class="rank-row">
                        <div class="rank-row-top">
                            <span class="rank-row-label" title="{{ $row->material_description }}">{{ Str::limit($row->material_description, 22) }}</span>
                            <span class="rank-row-value">₱{{ number_format($row->total_amount, 2) }}</span>
                        </div>
                        <div class="rank-bar-track"><div class="rank-bar-fill" style="width:{{ max(3, ($row->total_amount / $maxProductAmount) * 100) }}%;background:#0891B2;"></div></div>
                        <div class="rank-row-sub">{{ $row->material_code }} · {{ number_format($row->total_qty, 0) }} units</div>
                    </div>
                @empty
                    <div style="padding:16px 0;text-align:center;color:var(--gray-400);font-size:12px;">No data for this period.</div>
                @endforelse
            </div>

            {{-- Top Customers --}}
            <div style="padding:16px;">
                <div style="font-size:12px;font-weight:800;color:var(--gray-600);margin-bottom:10px;">👥 Top 5 Customers</div>
                @forelse($topCustomers as $row)
                    <div class="rank-row">
                        <div class="rank-row-top">
                            <span class="rank-row-label" title="{{ $row->customer_name }}">{{ Str::limit($row->customer_name, 22) }}</span>
                            <span class="rank-row-value">₱{{ number_format($row->total_amount, 2) }}</span>
                        </div>
                        <div class="rank-bar-track"><div class="rank-bar-fill" style="width:{{ max(3, ($row->total_amount / $maxCustomerAmount) * 100) }}%;background:#7C3AED;"></div></div>
                        <div class="rank-row-sub">{{ $row->order_count }} order{{ $row->order_count == 1 ? '' : 's' }}</div>
                    </div>
                @empty
                    <div style="padding:16px 0;text-align:center;color:var(--gray-400);font-size:12px;">No data for this period.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <div>
                <div class="card-title">🚚 Fulfillment Funnel & Turnaround</div>
                <div style="font-size:11px;color:var(--gray-400);">All-time booking progression, from creation to completion</div>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:minmax(0,1.4fr) minmax(220px,.6fr);gap:16px;padding:16px;">
            <div>
                <div class="funnel">
                    @foreach($funnelSteps as $i => $step)
                        @php
                            $pct = $maxFunnelValue > 0 ? ($step['value'] / $maxFunnelValue) * 100 : 0;
                            $prevStepValue = $i > 0 ? $funnelSteps[$i - 1]['value'] : null;
                            $conversion = $prevStepValue ? ($step['value'] / max(1, $prevStepValue)) * 100 : null;
                        @endphp
                        <div class="funnel-row">
                            <div class="funnel-label">{{ $step['label'] }}</div>
                            <div class="funnel-track"><div class="funnel-fill" style="width:{{ max(3, $pct) }}%;"></div></div>
                            <div class="funnel-value">{{ number_format($step['value']) }}</div>
                            <div class="funnel-conv">{{ $conversion !== null ? number_format($conversion, 1).'%' : '' }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div style="display:flex;flex-direction:column;gap:12px;">
                <div class="dash-card metric-card" style="margin:0;">
                    <div class="metric-label">Avg. Turnaround</div>
                    <div class="metric-value" style="font-size:22px;">{{ number_format($avgFulfillmentDays, 1) }} days</div>
                    <div class="metric-sub">Booking created → completed</div>
                </div>
                <div class="dash-card metric-card" style="margin:0;">
                    <div class="metric-label">Cancellation Rate</div>
                    <div class="metric-value" style="font-size:22px;color:{{ $cancellationRate > 10 ? '#DC2626' : '#166534' }};">{{ number_format($cancellationRate, 1) }}%</div>
                    <div class="metric-sub">{{ $cancelledBookings }} of {{ $totalBookings }} bookings, all-time</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><div class="card-title">⚡ Quick Actions</div></div>
        <div class="grid-3">
            <a href="{{ route('history.index') }}" class="quick-action"><div class="qa-icon" style="background:#F1F5F9;">🕘</div><div><div class="qa-title">History</div><div class="qa-sub">View completed, deleted, and audit records</div></div></a>
            @can('create-bookings')
            <a href="{{ route('bookings.upload') }}" class="quick-action"><div class="qa-icon" style="background:#EFF6FF;">📤</div><div><div class="qa-title">Upload SAP Scrap</div><div class="qa-sub">Import and validate source data</div></div></a>
            <a href="{{ route('bookings.create') }}" class="quick-action"><div class="qa-icon" style="background:#EFF6FF;">➕</div><div><div class="qa-title">Create Booking</div><div class="qa-sub">Create STAR sales order booking</div></div></a>
            @endcan
            @can('create-picklists')
            <a href="{{ route('picklists.create') }}" class="quick-action"><div class="qa-icon" style="background:#F5F3FF;">📋</div><div><div class="qa-title">Create Picklist</div><div class="qa-sub">Generate DPC picklist</div></div></a>
            @endcan
            @can('generate-documents')
            <a href="{{ route('documents.index') }}" class="quick-action"><div class="qa-icon" style="background:#FEF2F2;">📄</div><div><div class="qa-title">Generate Documents</div><div class="qa-sub">Prepare delivery documents</div></div></a>
            @endcan
            @can('manage-maintenance')
            <a href="{{ route('maintenance.products') }}" class="quick-action"><div class="qa-icon" style="background:#EFF6FF;">📦</div><div><div class="qa-title">Products</div><div class="qa-sub">Material master data</div></div></a>
            <a href="{{ route('maintenance.prices') }}" class="quick-action"><div class="qa-icon" style="background:#EFF6FF;">💰</div><div><div class="qa-title">List Prices</div><div class="qa-sub">ZSLP prices per pillar</div></div></a>
            <a href="{{ route('maintenance.discounts') }}" class="quick-action"><div class="qa-icon" style="background:#FFFBEB;">🏷️</div><div><div class="qa-title">Discounts</div><div class="qa-sub">Discount rules and validity</div></div></a>
            <a href="{{ route('maintenance.customers') }}" class="quick-action"><div class="qa-icon" style="background:#F5F3FF;">👥</div><div><div class="qa-title">Customers</div><div class="qa-sub">Customer master data</div></div></a>
            @endcan
        </div>
    </div>

    <div style="display:grid;grid-template-columns:minmax(0,1.2fr) minmax(320px,.8fr);gap:16px;">
        <div class="card">
            <div class="card-header">
                <div><div class="card-title">📋 Recent Bookings</div><div style="font-size:11px;color:var(--gray-400);">Latest booking activity</div></div>
            </div>
            <div style="padding:0 20px 20px;overflow-x:auto;">
                @if($recentBookings->count() > 0)
                <table class="table" style="font-size:13px;">
                    <thead><tr><th>SO Number</th><th>Customer</th><th>Pillar</th><th>Status</th><th>Created</th></tr></thead>
                    <tbody>
                        @foreach($recentBookings as $booking)
                        <tr>
                            <td><strong>{{ $booking->so_number ?? 'N/A' }}</strong></td>
                            <td>{{ $booking->sold_to_name ?? $booking->sold_to ?? 'N/A' }}</td>
                            <td><span class="badge badge-secondary">{{ $booking->pillar ?? 'N/A' }}</span></td>
                            <td><span class="badge badge-{{ $booking->status === 'completed' ? 'success' : ($booking->status === 'cancelled' ? 'danger' : ($booking->status === 'pending' ? 'warning' : 'info')) }}">{{ ucfirst($booking->status ?? 'Unknown') }}</span></td>
                            <td>{{ !empty($booking->created_at) ? Carbon::parse($booking->created_at)->format('M d, Y') : '—' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @else
                <div style="padding:28px;text-align:center;color:var(--gray-400);font-size:13px;">No recent bookings yet.</div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div><div class="card-title">🏷️ Discounts by Pillar</div><div style="font-size:11px;color:var(--gray-400);">Active rules and maximum discount limits</div></div>
            </div>
            <div style="padding:0 20px 20px;overflow-x:auto;">
                @if($discountSummary->count() > 0)
                <table class="table" style="font-size:13px;">
                    <thead><tr><th>Pillar</th><th>Active</th><th style="text-align:right;">Avg</th><th style="text-align:right;">Max</th></tr></thead>
                    <tbody>
                        @foreach($discountSummary as $summary)
                        <tr>
                            <td><strong>{{ $summary->pillar_number ?? $summary->pillar_id }}</strong><div style="font-size:11px;color:var(--gray-400);">{{ $summary->pillar_name ?? '—' }}</div></td>
                            <td><span class="badge {{ ($summary->active_records ?? 0) > 0 ? 'badge-success' : 'badge-secondary' }}">{{ number_format($summary->active_records ?? 0) }}</span><div style="font-size:10px;color:var(--gray-400);">{{ number_format($summary->total_records ?? 0) }} total</div></td>
                            <td style="text-align:right;">{{ number_format((float) ($summary->avg_max_discount_pct ?? 0) * 100, 1) }}%</td>
                            <td style="text-align:right;font-weight:800;color:#D97706;">{{ number_format((float) ($summary->max_discount_pct ?? 0) * 100, 1) }}%</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @else
                <div style="padding:28px;text-align:center;color:var(--gray-400);font-size:13px;">No discount summary available.</div>
                @endif
            </div>
        </div>
    </div>
</div>

<style>
    .dash-card{background:#fff;border:1px solid var(--gray-100);border-radius:12px;padding:14px;box-shadow:0 1px 3px rgba(0,0,0,.05);transition:transform .15s,box-shadow .15s}
    .dash-card:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(15,23,42,.08)}
    .quick-action{display:flex;align-items:center;gap:12px;padding:16px;border:1.5px solid var(--gray-200);border-radius:12px;text-decoration:none;transition:all .15s;color:inherit;background:#fff}
    .quick-action:hover{border-color:var(--primary);background:#F8FAFC;transform:translateY(-1px)}
    .qa-icon{width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:20px}
    .qa-title{font-weight:800;font-size:13.5px;color:var(--gray-800)}
    .qa-sub{font-size:12px;color:var(--gray-500);margin-top:1px}
    .badge-success{background:#D1FAE5;color:#065F46}.badge-danger{background:#FEF2F2;color:#991B1B}.badge-warning{background:#FFFBEB;color:#92400E}.badge-info{background:#EFF6FF;color:#1E40AF}.badge-secondary{background:#F3F4F6;color:#6B7280}
    .grid-3{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:12px;padding:20px}
    .metric-label{font-size:12px;color:var(--gray-500);font-weight:800;text-transform:uppercase;letter-spacing:.04em}.metric-value{font-size:28px;font-weight:900;color:var(--primary);line-height:1.15}.metric-sub{font-size:11px;color:var(--gray-400);margin-top:4px}.mini-chart{height:170px;display:grid;grid-template-columns:repeat(12,1fr);gap:8px;align-items:end;border-top:1px solid var(--gray-100);padding-top:16px}.bar-wrap{height:140px;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;gap:6px}.bar{width:100%;min-width:14px;border-radius:8px 8px 2px 2px;background:linear-gradient(180deg,var(--primary),var(--blue));box-shadow:0 4px 10px rgba(37,99,235,.18)}.bar-wrap span{font-size:10px;color:var(--gray-500);font-weight:700}
    @media(max-width:980px){div[style*="grid-template-columns:minmax(0,1.2fr)"]{grid-template-columns:1fr!important}}

    /* Deeper Sales Insights — ranking rows (pillar/product/customer) */
    .rank-row{margin-bottom:12px}
    .rank-row:last-child{margin-bottom:0}
    .rank-row-top{display:flex;justify-content:space-between;align-items:baseline;gap:8px;margin-bottom:4px}
    .rank-row-label{font-size:12.5px;font-weight:700;color:var(--gray-700);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .rank-row-value{font-size:12px;font-weight:800;color:var(--gray-800);white-space:nowrap}
    .rank-bar-track{height:6px;border-radius:4px;background:var(--gray-100);overflow:hidden}
    .rank-bar-fill{height:100%;border-radius:4px}
    .rank-row-sub{font-size:10.5px;color:var(--gray-400);margin-top:3px}

    /* Fulfillment funnel */
    .funnel{display:flex;flex-direction:column;gap:14px}
    .funnel-row{display:grid;grid-template-columns:100px 1fr 70px 55px;align-items:center;gap:10px}
    .funnel-label{font-size:12px;font-weight:700;color:var(--gray-600)}
    .funnel-track{height:20px;border-radius:6px;background:var(--gray-100);overflow:hidden}
    .funnel-fill{height:100%;border-radius:6px;background:linear-gradient(90deg,var(--primary),var(--blue))}
    .funnel-value{font-size:13px;font-weight:800;color:var(--gray-800);text-align:right}
    .funnel-conv{font-size:11px;font-weight:700;color:var(--gray-400);text-align:right}
</style>
<script>
(function(){
    const el = document.getElementById('live-clock');
    if (!el) return;
    let now = new Date(el.dataset.now || Date.now());
    function tick(){
        now = new Date(now.getTime() + 1000);
        el.textContent = now.toLocaleString('en-US', { month:'short', day:'2-digit', year:'numeric', hour:'2-digit', minute:'2-digit', second:'2-digit', hour12:true });
    }
    setInterval(tick, 1000);
    tick();
})();
</script>
@endsection
