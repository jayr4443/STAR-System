<?php $__env->startSection('title', 'Dashboard'); ?>

<?php $__env->startSection('content'); ?>
<div>
    <?php
        use Illuminate\Support\Facades\DB;
        use Carbon\Carbon;

        $now = now();
        $firstName = explode(' ', auth()->user()->name)[0] ?? 'User';
        $selectedYear = (int) request('year', $now->year);
        $selectedMonth = request('month', '');
        if ($selectedYear > $now->year) $selectedYear = $now->year;
        $monthNumber = $selectedMonth !== '' ? max(1, min(12, (int) $selectedMonth)) : null;

        try {
            $counts = DB::selectOne('CALL sp_get_dashboard_counts()');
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

        $activeBookings = $pendingBookings + $bookedBookings;
        $completedToday = \App\Models\Booking::where('status', 'completed')->whereDate('updated_at', today())->count();

        $safeCount = function ($callback, $fallback = 0) {
            try {
                return (int) $callback();
            } catch (\Throwable $e) {
                return (int) $fallback;
            }
        };

        $activeProducts = $safeCount(fn () => DB::table('tbl_products')->where('is_active', 1)->count());
        $activeCustomers = $safeCount(fn () => DB::table('tbl_customers')->where('is_active', 1)->count());
        $activePillars = $safeCount(fn () => DB::table('tbl_pillars')->where('is_active', 1)->count());
        $activeUsers = $safeCount(fn () => DB::table('tbl_users')->where('is_active', 1)->count());
        $totalPrices = $safeCount(fn () => DB::table('tbl_product_prices')->count());
        $activePrices = $safeCount(fn () => DB::table('tbl_product_prices')->where('is_active', 1)->count());

        $totalDiscounts = $safeCount(fn () => DB::table('tbl_discounts')->count());
        $activeDiscounts = $safeCount(fn () => DB::table('tbl_discounts')
            ->where('is_active', 1)
            ->whereDate('valid_from', '<=', today())
            ->where(function ($q) {
                $q->whereNull('valid_to')->orWhereDate('valid_to', '>=', today());
            })
            ->count()
        );
        $expiringDiscounts = $safeCount(fn () => DB::table('tbl_discounts')
            ->where('is_active', 1)
            ->whereNotNull('valid_to')
            ->whereDate('valid_to', '>=', today())
            ->whereDate('valid_to', '<=', today()->addDays(30))
            ->count()
        );

        $draftPicklists = $safeCount(fn () => DB::table('tbl_picklists')->where('status', 'draft')->count());
        $generatedDocuments = $safeCount(fn () => DB::table('tbl_delivery_documents')->where('status', 'generated')->count());
        $totalDocuments = $safeCount(fn () => DB::table('tbl_delivery_documents')->count());

        try {
            $recentBookings = DB::table('v_booking_list')->orderBy('created_at', 'desc')->limit(5)->get();
        } catch (\Throwable $e) {
            $recentBookings = \App\Models\Booking::orderBy('created_at', 'desc')->limit(5)->get();
        }

        try {
            $discountSummary = DB::table('v_discount_summary')->get();
        } catch (\Throwable $e) {
            $discountSummary = DB::table('tbl_discounts as d')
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
        }

        
        $availableYears = collect(range($now->year, max($now->year - 5, $now->year - 10)));
        try {
            $dbYears = DB::table('tbl_bookings')->selectRaw('YEAR(created_at) as year')->whereNotNull('created_at')->distinct()->orderByDesc('year')->pluck('year')->filter();
            if ($dbYears->count()) $availableYears = $dbYears;
        } catch (\Throwable $e) {}

        $analyticsBase = DB::table('tbl_bookings as b')
            ->leftJoin('tbl_booking_items as bi', 'bi.booking_id', '=', 'b.id')
            ->where('b.status', 'completed')
            ->whereYear('b.updated_at', $selectedYear)
            ->when($monthNumber, fn($q) => $q->whereMonth('b.updated_at', $monthNumber));

        $earnedAmount = 0; try { $earnedAmount = (float) (clone $analyticsBase)->sum('bi.total_amount'); } catch (\Throwable $e) { $earnedAmount = 0; }
        $analyticsCompleted = $safeCount(fn () => (clone $analyticsBase)->distinct('b.id')->count('b.id'));
        $avgOrderValue = $analyticsCompleted > 0 ? $earnedAmount / $analyticsCompleted : 0;

        try {
            $monthlyRows = DB::table('tbl_bookings as b')
                ->leftJoin('tbl_booking_items as bi', 'bi.booking_id', '=', 'b.id')
                ->selectRaw('MONTH(b.updated_at) as month_no, COALESCE(SUM(bi.total_amount),0) as total_amount')
                ->where('b.status', 'completed')
                ->whereYear('b.updated_at', $selectedYear)
                ->groupBy(DB::raw('MONTH(b.updated_at)'))
                ->pluck('total_amount', 'month_no');
        } catch (\Throwable $e) { $monthlyRows = collect(); }
        $monthlyEarned = collect(range(1, 12))->map(fn($m) => [
            'month' => Carbon::create()->month($m)->format('M'),
            'value' => (float) ($monthlyRows[$m] ?? 0),
        ]);
        $maxMonthlyEarned = max(1, (float) $monthlyEarned->max('value'));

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
    ?>

    <div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;">
        <div>
            <div class="page-title">Good <?php echo e($now->hour < 12 ? 'morning' : ($now->hour < 18 ? 'afternoon' : 'evening')); ?>, <?php echo e($firstName); ?> 👋</div>
            <div class="page-subtitle"><?php echo e(auth()->user()->role?->name ?? 'User'); ?> · STAR-DO System · <span id="live-clock" data-now="<?php echo e($now->toIso8601String()); ?>"><?php echo e($now->format('M d, Y h:i:s A')); ?></span></div>
        </div>
        <a href="<?php echo e(route('dashboard')); ?>" class="btn btn-outline" style="font-size:12px;text-decoration:none;">⟳ Refresh</a>
    </div>

    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('view-aging')): ?>
    <div class="card mb-4">
        <div class="card-header">
            <div><div class="card-title">💰 Accounts Receivable Aging</div><div style="font-size:11px;color:var(--gray-400);">CMCU — current outstanding balances by bucket</div></div>
            <a href="<?php echo e(route('aging.index')); ?>" class="btn btn-outline" style="font-size:12px;text-decoration:none;">View Aging →</a>
        </div>
        <div style="padding:14px;display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;">
            <?php
                $agingSummary = \Illuminate\Support\Facades\DB::table('v_aging_summary')->get();
            ?>
            <?php $__currentLoopData = \App\Models\Aging::BUCKETS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $bucket): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div style="border:1px solid var(--gray-200,#e2e8f0);border-radius:8px;padding:10px;">
                    <div style="font-size:11px;color:#718096;text-transform:uppercase;"><?php echo e($bucket); ?></div>
                    <div style="font-size:16px;font-weight:700;">₱<?php echo e(number_format($agingSummary->where('aging_bucket', $bucket)->sum('total_amount'), 2)); ?></div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="card mb-4 analytics-card">
        <div class="card-header" style="align-items:flex-start;gap:16px;flex-wrap:wrap;">
            <div>
                <div class="card-title">📈 Sales Analytics</div>
                <div style="font-size:11px;color:var(--gray-400);">Completed transaction earnings by selected month or year</div>
            </div>
            <form method="GET" action="<?php echo e(route('dashboard')); ?>" style="display:flex;gap:8px;align-items:end;flex-wrap:wrap;">
                <div>
                    <label class="form-label" style="font-size:10px;margin-bottom:3px;">YEAR</label>
                    <select name="year" class="form-control" style="min-width:105px;" onchange="this.form.submit()">
                        <?php $__currentLoopData = $availableYears; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $year): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($year); ?>" <?php if((int)$year === $selectedYear): echo 'selected'; endif; ?>><?php echo e($year); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div>
                    <label class="form-label" style="font-size:10px;margin-bottom:3px;">MONTH</label>
                    <select name="month" class="form-control" style="min-width:145px;" onchange="this.form.submit()">
                        <option value="">Whole Year</option>
                        <?php for($m = 1; $m <= 12; $m++): ?>
                            <option value="<?php echo e($m); ?>" <?php if($monthNumber === $m): echo 'selected'; endif; ?>><?php echo e(Carbon::create()->month($m)->format('F')); ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </form>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;padding:16px;">
            <div class="dash-card metric-card"><div class="metric-label"><?php echo e($monthNumber ? Carbon::create()->month($monthNumber)->format('F') : 'Year'); ?> Earned</div><div class="metric-value">₱<?php echo e(number_format($earnedAmount, 2)); ?></div><div class="metric-sub">Completed sales value for <?php echo e($selectedYear); ?></div></div>
            <div class="dash-card metric-card"><div class="metric-label">Completed Transactions</div><div class="metric-value"><?php echo e(number_format($analyticsCompleted)); ?></div><div class="metric-sub">Filtered completed bookings</div></div>
            <div class="dash-card metric-card"><div class="metric-label">Average Order Value</div><div class="metric-value">₱<?php echo e(number_format($avgOrderValue, 2)); ?></div><div class="metric-sub">Earned ÷ completed transactions</div></div>
        </div>
        <div style="padding:0 16px 18px;">
            <div class="mini-chart">
                <?php $__currentLoopData = $monthlyEarned; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $point): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="bar-wrap" title="<?php echo e($point['month']); ?>: ₱<?php echo e(number_format($point['value'], 2)); ?>">
                        <div class="bar" style="height:<?php echo e(max(6, ($point['value'] / $maxMonthlyEarned) * 100)); ?>%;"></div>
                        <span><?php echo e($point['month']); ?></span>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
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
            <?php $__currentLoopData = $workflowCards; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $card): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="dash-card" style="border-left:4px solid <?php echo e($card['color']); ?>;">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;">
                    <div>
                        <div style="font-size:12px;color:var(--gray-500);font-weight:700;"><?php echo e($card['label']); ?></div>
                        <div style="font-size:28px;font-weight:900;color:<?php echo e($card['color']); ?>;line-height:1.1;"><?php echo e(number_format($card['value'])); ?></div>
                    </div>
                    <div style="font-size:22px;"><?php echo e($card['icon']); ?></div>
                </div>
                <div style="font-size:11px;color:var(--gray-400);margin-top:6px;"><?php echo e($card['sub']); ?></div>
            </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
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
            <?php $__currentLoopData = $masterCards; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $card): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="dash-card">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <div style="font-size:12px;font-weight:800;color:var(--gray-600);"><?php echo e($card['label']); ?></div>
                    <div style="font-size:20px;"><?php echo e($card['icon']); ?></div>
                </div>
                <div style="font-size:25px;font-weight:900;color:<?php echo e($card['color']); ?>;line-height:1.15;"><?php echo e(number_format($card['value'])); ?></div>
                <div style="font-size:11px;color:var(--gray-400);margin-top:4px;"><?php echo e($card['sub']); ?></div>
            </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><div class="card-title">⚡ Quick Actions</div></div>
        <div class="grid-3">
            <a href="<?php echo e(route('history.index')); ?>" class="quick-action"><div class="qa-icon" style="background:#F1F5F9;">🕘</div><div><div class="qa-title">History</div><div class="qa-sub">View completed, deleted, and audit records</div></div></a>
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create-bookings')): ?>
            <a href="<?php echo e(route('bookings.upload')); ?>" class="quick-action"><div class="qa-icon" style="background:#EFF6FF;">📤</div><div><div class="qa-title">Upload SAP Scrap</div><div class="qa-sub">Import and validate source data</div></div></a>
            <a href="<?php echo e(route('bookings.create')); ?>" class="quick-action"><div class="qa-icon" style="background:#EFF6FF;">➕</div><div><div class="qa-title">Create Booking</div><div class="qa-sub">Create STAR sales order booking</div></div></a>
            <?php endif; ?>
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create-picklists')): ?>
            <a href="<?php echo e(route('picklists.create')); ?>" class="quick-action"><div class="qa-icon" style="background:#F5F3FF;">📋</div><div><div class="qa-title">Create Picklist</div><div class="qa-sub">Generate DPC picklist</div></div></a>
            <?php endif; ?>
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('generate-documents')): ?>
            <a href="<?php echo e(route('documents.index')); ?>" class="quick-action"><div class="qa-icon" style="background:#FEF2F2;">📄</div><div><div class="qa-title">Generate Documents</div><div class="qa-sub">Prepare delivery documents</div></div></a>
            <?php endif; ?>
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('manage-maintenance')): ?>
            <a href="<?php echo e(route('maintenance.products')); ?>" class="quick-action"><div class="qa-icon" style="background:#EFF6FF;">📦</div><div><div class="qa-title">Products</div><div class="qa-sub">Material master data</div></div></a>
            <a href="<?php echo e(route('maintenance.prices')); ?>" class="quick-action"><div class="qa-icon" style="background:#EFF6FF;">💰</div><div><div class="qa-title">List Prices</div><div class="qa-sub">ZSLP prices per pillar</div></div></a>
            <a href="<?php echo e(route('maintenance.discounts')); ?>" class="quick-action"><div class="qa-icon" style="background:#FFFBEB;">🏷️</div><div><div class="qa-title">Discounts</div><div class="qa-sub">Discount rules and validity</div></div></a>
            <a href="<?php echo e(route('maintenance.customers')); ?>" class="quick-action"><div class="qa-icon" style="background:#F5F3FF;">👥</div><div><div class="qa-title">Customers</div><div class="qa-sub">Customer master data</div></div></a>
            <?php endif; ?>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:minmax(0,1.2fr) minmax(320px,.8fr);gap:16px;">
        <div class="card">
            <div class="card-header">
                <div><div class="card-title">📋 Recent Bookings</div><div style="font-size:11px;color:var(--gray-400);">Latest booking activity</div></div>
            </div>
            <div style="padding:0 20px 20px;overflow-x:auto;">
                <?php if($recentBookings->count() > 0): ?>
                <table class="table" style="font-size:13px;">
                    <thead><tr><th>SO Number</th><th>Customer</th><th>Pillar</th><th>Status</th><th>Created</th></tr></thead>
                    <tbody>
                        <?php $__currentLoopData = $recentBookings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $booking): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td><strong><?php echo e($booking->so_number ?? 'N/A'); ?></strong></td>
                            <td><?php echo e($booking->sold_to_name ?? $booking->sold_to ?? 'N/A'); ?></td>
                            <td><span class="badge badge-secondary"><?php echo e($booking->pillar ?? 'N/A'); ?></span></td>
                            <td><span class="badge badge-<?php echo e($booking->status === 'completed' ? 'success' : ($booking->status === 'cancelled' ? 'danger' : ($booking->status === 'pending' ? 'warning' : 'info'))); ?>"><?php echo e(ucfirst($booking->status ?? 'Unknown')); ?></span></td>
                            <td><?php echo e(!empty($booking->created_at) ? Carbon::parse($booking->created_at)->format('M d, Y') : '—'); ?></td>
                        </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div style="padding:28px;text-align:center;color:var(--gray-400);font-size:13px;">No recent bookings yet.</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div><div class="card-title">🏷️ Discounts by Pillar</div><div style="font-size:11px;color:var(--gray-400);">Active rules and maximum discount limits</div></div>
            </div>
            <div style="padding:0 20px 20px;overflow-x:auto;">
                <?php if($discountSummary->count() > 0): ?>
                <table class="table" style="font-size:13px;">
                    <thead><tr><th>Pillar</th><th>Active</th><th style="text-align:right;">Avg</th><th style="text-align:right;">Max</th></tr></thead>
                    <tbody>
                        <?php $__currentLoopData = $discountSummary; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $summary): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td><strong><?php echo e($summary->pillar_number ?? $summary->pillar_id); ?></strong><div style="font-size:11px;color:var(--gray-400);"><?php echo e($summary->pillar_name ?? '—'); ?></div></td>
                            <td><span class="badge <?php echo e(($summary->active_records ?? 0) > 0 ? 'badge-success' : 'badge-secondary'); ?>"><?php echo e(number_format($summary->active_records ?? 0)); ?></span><div style="font-size:10px;color:var(--gray-400);"><?php echo e(number_format($summary->total_records ?? 0)); ?> total</div></td>
                            <td style="text-align:right;"><?php echo e(number_format((float) ($summary->avg_max_discount_pct ?? 0) * 100, 1)); ?>%</td>
                            <td style="text-align:right;font-weight:800;color:#D97706;"><?php echo e(number_format((float) ($summary->max_discount_pct ?? 0) * 100, 1)); ?>%</td>
                        </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div style="padding:28px;text-align:center;color:var(--gray-400);font-size:13px;">No discount summary available.</div>
                <?php endif; ?>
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
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\Users\joshua.rolloque\Downloads\STAR_SYSTEM_updated_delivery\resources\views/dashboard.blade.php ENDPATH**/ ?>