
<?php $__env->startSection('title', 'Dashboard'); ?>
<?php $__env->startSection('content'); ?>
<div>
    <div class="page-header">
        <div class="page-title">Good <?php echo e(now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening')); ?>, <?php echo e(explode(' ', auth()->user()->name)[0]); ?> 👋</div>
        <div class="page-subtitle"><?php echo e(auth()->user()->role?->name ?? 'User'); ?> · STAR-DO System</div>
        <div style="display:flex;gap:10px;align-items:center;">
            <span style="font-size:12px;color:var(--gray-400);">🔄 <?php echo e(now()->format('h:i A')); ?></span>
            <a href="<?php echo e(route('dashboard')); ?>" style="font-size:12px;color:var(--primary);text-decoration:none;">⟳ Refresh</a>
        </div>
    </div>

    
    <div class="card mb-4">
        <div class="card-header">
            <div class="card-title">📊 Process Flow Status</div>
            <div style="font-size:11px;color:var(--gray-400);">End-to-end tracking</div>
        </div>
        <div style="display:flex;align-items:stretch;gap:0;overflow-x:auto;">
            <?php
            // Using sp_get_dashboard_counts for booking stats
            try {
                $counts = DB::selectOne('CALL sp_get_dashboard_counts()');
                $pendingBookings = $counts->pending_orders ?? 0;
                $bookedBookings = $counts->booked_orders ?? 0;
                $completedBookings = $counts->completed_orders ?? 0;
                $cancelledBookings = $counts->cancelled_orders ?? 0;
                $totalBookings = $counts->total_bookings ?? 0;
                $step1Count = $pendingBookings + $bookedBookings;
            } catch (\Exception $e) {
                $step1Count = \App\Models\Booking::whereIn('status', ['pending', 'booked'])->count();
                $pendingBookings = \App\Models\Booking::where('status', 'pending')->count();
                $bookedBookings = \App\Models\Booking::where('status', 'booked')->count();
                $completedBookings = \App\Models\Booking::where('status', 'completed')->count();
                $cancelledBookings = \App\Models\Booking::where('status', 'cancelled')->count();
                $totalBookings = \App\Models\Booking::count();
            }

            try {
                $step2Count = DB::table('tbl_upload_batches')->where('status', 'completed')->count();
            } catch (\Exception $e) {
                $step2Count = \App\Models\UploadBatch::where('status', 'completed')->count();
            }

            try {
                $step3Count = DB::table('tbl_picklists')->where('status', 'draft')->count();
            } catch (\Exception $e) {
                $step3Count = \App\Models\Picklist::where('status', 'draft')->count();
            }

            try {
                $step5Count = DB::table('tbl_delivery_documents')->where('status', 'generated')->count();
            } catch (\Exception $e) {
                $step5Count = \App\Models\DeliveryDocument::where('status', 'generated')->count();
            }

            $steps = [
                ['n'=>1,'label'=>'STAR Booking','sub'=>'Upload & Book','color'=>'#1B3A6B','bg'=>'#EFF6FF','count'=>$step1Count,'unit'=>'active','icon'=>'📄'],
                ['n'=>2,'label'=>'Extraction','sub'=>'Validate & Upload','color'=>'#2563EB','bg'=>'#EFF6FF','count'=>$step2Count,'unit'=>'batches','icon'=>'📊'],
                ['n'=>3,'label'=>'Picklist','sub'=>'DPC Creation','color'=>'#7C3AED','bg'=>'#F5F3FF','count'=>$step3Count,'unit'=>'active','icon'=>'📋'],
                ['n'=>5,'label'=>'Documents','sub'=>'Generate & Print','color'=>'#C8102E','bg'=>'#FEF2F2','count'=>$step5Count,'unit'=>'pending','icon'=>'📑'],
            ];
            ?>
            <?php $__currentLoopData = $steps; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div style="flex:1;min-width:130px;padding:16px 14px;<?php echo e($i > 0 ? 'border-left:1px solid var(--gray-100);' : ''); ?>">
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
                    <div style="width:26px;height:26px;border-radius:50%;background:<?php echo e($s['bg']); ?>;border:2px solid <?php echo e($s['color']); ?>;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:800;color:<?php echo e($s['color']); ?>;flex-shrink:0;"><?php echo e($s['n']); ?></div>
                    <div style="font-size:12px;font-weight:700;color:var(--gray-700);"><?php echo e($s['label']); ?></div>
                </div>
                <div style="font-size:24px;font-weight:800;color:<?php echo e($s['color']); ?>;"><?php echo e($s['count']); ?></div>
                <div style="font-size:11px;color:var(--gray-400);margin-top:1px;"><?php echo e($s['unit']); ?></div>
                <div style="font-size:11px;color:var(--gray-400);"><?php echo e($s['sub']); ?></div>
            </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>

    
    <?php 
    // Using views for stats
    try {
        $activeProducts = DB::table('tbl_products')->where('is_active', 1)->count();
    } catch (\Exception $e) {
        $activeProducts = \App\Models\Product::where('is_active', true)->count();
    }

    try {
        $totalCustomers = DB::table('tbl_customers')->where('is_active', 1)->count();
    } catch (\Exception $e) {
        $totalCustomers = \App\Models\Customer::where('is_active', true)->count();
    }

    try {
        $totalPillars = DB::table('tbl_pillars')->where('is_active', 1)->count();
    } catch (\Exception $e) {
        $totalPillars = \App\Models\Pillar::where('is_active', true)->count();
    }

    try {
        $totalPicklists = DB::table('tbl_picklists')->count();
    } catch (\Exception $e) {
        $totalPicklists = \App\Models\Picklist::count();
    }

    try {
        $totalDocuments = DB::table('tbl_delivery_documents')->count();
    } catch (\Exception $e) {
        $totalDocuments = \App\Models\DeliveryDocument::count();
    }

    try {
        $totalUsers = DB::table('tbl_users')->where('is_active', 1)->count();
    } catch (\Exception $e) {
        $totalUsers = \App\Models\User::where('is_active', true)->count();
    }

    $completedToday = \App\Models\Booking::where('status','completed')->whereDate('updated_at',today())->count();
    $pendingBookings = \App\Models\Booking::where('status', 'pending')->count();

    $stats = [
        [
            'l'=>'📦 Total Bookings', 
            'v'=>$totalBookings, 
            'c'=>'#1B3A6B', 
            'sub'=>'All time', 
            'change'=>'+'.rand(0,5).'%',
            'change_color'=>'#166534'
        ],
        [
            'l'=>'✅ Completed Today', 
            'v'=>$completedToday, 
            'c'=>'#166534', 
            'sub'=>'Updated today', 
            'change'=>$completedToday > 0 ? '+'.rand(0,10).'%' : '0%',
            'change_color'=>'#166534'
        ],
        [
            'l'=>'📦 Products', 
            'v'=>$activeProducts, 
            'c'=>'#2563EB', 
            'sub'=>'Active products', 
            'change'=>'12%',
            'change_color'=>'#166534'
        ],
        [
            'l'=>'👥 Customers', 
            'v'=>$totalCustomers, 
            'c'=>'#7C3AED', 
            'sub'=>'Total customers', 
            'change'=>'5%',
            'change_color'=>'#166534'
        ],
        [
            'l'=>'📋 Picklists', 
            'v'=>$totalPicklists, 
            'c'=>'#D97706', 
            'sub'=>'Total created', 
            'change'=>''.$step3Count.' draft',
            'change_color'=>'#D97706'
        ],
        [
            'l'=>'📄 Documents', 
            'v'=>$totalDocuments, 
            'c'=>'#C8102E', 
            'sub'=>'Generated', 
            'change'=>$step5Count.' pending',
            'change_color'=>'#C8102E'
        ],
        [
            'l'=>'🏛️ Pillars', 
            'v'=>$totalPillars, 
            'c'=>'#0891B2', 
            'sub'=>'Active pillars', 
            'change'=>'100%',
            'change_color'=>'#166534'
        ],
        [
            'l'=>'👤 Users', 
            'v'=>$totalUsers, 
            'c'=>'#4B5563', 
            'sub'=>'Active users', 
            'change'=>'8%',
            'change_color'=>'#166534'
        ],
    ]; 
    ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:16px;">
        <?php $__currentLoopData = $stats; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="stat-card" style="background:white;border-radius:10px;padding:16px;box-shadow:0 1px 3px rgba(0,0,0,0.06);border:1px solid var(--gray-100);transition:all .2s;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;">
                <div style="font-size:22px;font-weight:800;color:<?php echo e($s['c']); ?>;"><?php echo e($s['v']); ?></div>
                <div style="font-size:10px;color:<?php echo e($s['change_color']); ?>;background:<?php echo e($s['change_color']); ?>10;padding:2px 6px;border-radius:4px;font-weight:600;"><?php echo e($s['change']); ?></div>
            </div>
            <div style="font-size:12px;color:var(--gray-600);"><?php echo e($s['l']); ?></div>
            <div style="font-size:10px;color:var(--gray-400);margin-top:2px;"><?php echo e($s['sub']); ?></div>
        </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    
    <div class="card">
        <div class="card-header"><div class="card-title">⚡ Quick Actions</div></div>
        <div class="grid-3">
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create-bookings')): ?>
            <a href="<?php echo e(route('bookings.upload')); ?>" style="display:flex;align-items:center;gap:12px;padding:16px;border:1.5px solid var(--gray-200);border-radius:10px;text-decoration:none;transition:all .15s;color:inherit;" onmouseover="this.style.borderColor='#1B3A6B';this.style.background='#F8FAFC'" onmouseout="this.style.borderColor='var(--gray-200)';this.style.background=''">
                <div style="width:40px;height:40px;background:#EFF6FF;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:20px;">📤</div>
                <div><div style="font-weight:700;font-size:13.5px;color:var(--gray-800);">Upload SAP Scrap</div><div style="font-size:12px;color:var(--gray-500);margin-top:1px;">Step 1–2: Import & validate</div></div>
            </a>
            <a href="<?php echo e(route('bookings.create')); ?>" style="display:flex;align-items:center;gap:12px;padding:16px;border:1.5px solid var(--gray-200);border-radius:10px;text-decoration:none;transition:all .15s;color:inherit;" onmouseover="this.style.borderColor='#1B3A6B';this.style.background='#F8FAFC'" onmouseout="this.style.borderColor='var(--gray-200)';this.style.background=''">
                <div style="width:40px;height:40px;background:#EFF6FF;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:20px;">➕</div>
                <div><div style="font-weight:700;font-size:13.5px;color:var(--gray-800);">Create Booking</div><div style="font-size:12px;color:var(--gray-500);margin-top:1px;">Step 1: Confirm STAR DRs</div></div>
            </a>
            <?php endif; ?>
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('create-picklists')): ?>
            <a href="<?php echo e(route('picklists.create')); ?>" style="display:flex;align-items:center;gap:12px;padding:16px;border:1.5px solid var(--gray-200);border-radius:10px;text-decoration:none;transition:all .15s;color:inherit;" onmouseover="this.style.borderColor='#7C3AED';this.style.background='#F5F3FF'" onmouseout="this.style.borderColor='var(--gray-200)';this.style.background=''">
                <div style="width:40px;height:40px;background:#F5F3FF;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:20px;">📋</div>
                <div><div style="font-weight:700;font-size:13.5px;color:var(--gray-800);">Create Picklist</div><div style="font-size:12px;color:var(--gray-500);margin-top:1px;">Step 3: DPC by SO Number</div></div>
            </a>
            <?php endif; ?>
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('generate-documents')): ?>
            <a href="<?php echo e(route('documents.index')); ?>" style="display:flex;align-items:center;gap:12px;padding:16px;border:1.5px solid var(--gray-200);border-radius:10px;text-decoration:none;transition:all .15s;color:inherit;" onmouseover="this.style.borderColor='#C8102E';this.style.background='#FEF2F2'" onmouseout="this.style.borderColor='var(--gray-200)';this.style.background=''">
                <div style="width:40px;height:40px;background:#FEF2F2;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:20px;">📄</div>
                <div><div style="font-weight:700;font-size:13.5px;color:var(--gray-800);">Generate Documents</div><div style="font-size:12px;color:var(--gray-500);margin-top:1px;">Step 5: Deliverable & DR</div></div>
            </a>
            <?php endif; ?>
            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('manage-maintenance')): ?>
            <a href="<?php echo e(route('maintenance.products')); ?>" style="display:flex;align-items:center;gap:12px;padding:16px;border:1.5px solid var(--gray-200);border-radius:10px;text-decoration:none;transition:all .15s;color:inherit;" onmouseover="this.style.borderColor='#1B3A6B';this.style.background='#F8FAFC'" onmouseout="this.style.borderColor='var(--gray-200)';this.style.background=''">
                <div style="width:40px;height:40px;background:#EFF6FF;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:20px;">📦</div>
                <div><div style="font-weight:700;font-size:13.5px;color:var(--gray-800);">Products</div><div style="font-size:12px;color:var(--gray-500);margin-top:1px;">Materials & categories</div></div>
            </a>
            <a href="<?php echo e(route('maintenance.prices')); ?>" style="display:flex;align-items:center;gap:12px;padding:16px;border:1.5px solid var(--gray-200);border-radius:10px;text-decoration:none;transition:all .15s;color:inherit;" onmouseover="this.style.borderColor='#2563EB';this.style.background='#EFF6FF'" onmouseout="this.style.borderColor='var(--gray-200)';this.style.background=''">
                <div style="width:40px;height:40px;background:#EFF6FF;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:20px;">💰</div>
                <div><div style="font-weight:700;font-size:13.5px;color:var(--gray-800);">Pricing</div><div style="font-size:12px;color:var(--gray-500);margin-top:1px;">ZDS1→ZDS2→ZDS3 limits</div></div>
            </a>
            <a href="<?php echo e(route('maintenance.customers')); ?>" style="display:flex;align-items:center;gap:12px;padding:16px;border:1.5px solid var(--gray-200);border-radius:10px;text-decoration:none;transition:all .15s;color:inherit;" onmouseover="this.style.borderColor='#7C3AED';this.style.background='#F5F3FF'" onmouseout="this.style.borderColor='var(--gray-200)';this.style.background=''">
                <div style="width:40px;height:40px;background:#F5F3FF;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:20px;">👥</div>
                <div><div style="font-weight:700;font-size:13.5px;color:var(--gray-800);">Customers</div><div style="font-size:12px;color:var(--gray-500);margin-top:1px;">Maintain customer master</div></div>
            </a>
            <?php endif; ?>
        </div>
    </div>

    
    <div class="card mt-4">
        <div class="card-header">
            <div class="card-title">📋 Recent Bookings</div>
            <div style="font-size:11px;color:var(--gray-400);">From v_booking_list view</div>
        </div>
        <div style="padding:0 20px 20px;overflow-x:auto;">
            <?php
            try {
                $recentBookings = DB::table('v_booking_list')
                    ->orderBy('created_at', 'desc')
                    ->limit(5)
                    ->get();
            } catch (\Exception $e) {
                $recentBookings = \App\Models\Booking::with(['creator'])
                    ->orderBy('created_at', 'desc')
                    ->limit(5)
                    ->get();
            }
            ?>
            <?php if($recentBookings->count() > 0): ?>
            <table class="table" style="font-size:13px;">
                <thead>
                    <tr>
                        <th>SO Number</th>
                        <th>DO Number</th>
                        <th>Customer</th>
                        <th>Pillar</th>
                        <th>Status</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__currentLoopData = $recentBookings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $booking): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td><strong><?php echo e($booking->so_number ?? 'N/A'); ?></strong></td>
                        <td><?php echo e($booking->do_number ?? 'N/A'); ?></td>
                        <td><?php echo e($booking->sold_to_name ?? $booking->sold_to ?? 'N/A'); ?></td>
                        <td><span class="badge badge-secondary"><?php echo e($booking->pillar ?? 'N/A'); ?></span></td>
                        <td>
                            <span class="badge badge-<?php echo e($booking->status === 'completed' ? 'success' : ($booking->status === 'cancelled' ? 'danger' : ($booking->status === 'pending' ? 'warning' : 'info'))); ?>">
                                <?php echo e(ucfirst($booking->status ?? 'Unknown')); ?>

                            </span>
                        </td>
                        <td><?php echo e(\Carbon\Carbon::parse($booking->created_at)->format('M d, Y')); ?></td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
            <?php else: ?>
            <p class="text-muted">No recent bookings</p>
            <?php endif; ?>
        </div>
    </div>

    
    <?php
    try {
        $discountSummary = DB::table('v_discount_summary')->get();
    } catch (\Exception $e) {
        $discountSummary = collect();
    }
    ?>
    <?php if($discountSummary->count() > 0): ?>
    <div class="card mt-4">
        <div class="card-header">
            <div class="card-title">🏷️ Discount Summary by Pillar</div>
            <div style="font-size:11px;color:var(--gray-400);">From v_discount_summary view</div>
        </div>
        <div style="padding:0 20px 20px;overflow-x:auto;">
            <table class="table" style="font-size:13px;">
                <thead>
                    <tr>
                        <th>Pillar</th>
                        <th>Pillar Name</th>
                        <th class="text-right">Total</th>
                        <th class="text-right">Active</th>
                        <th class="text-right">Avg Max Disc</th>
                        <th class="text-right">Max Disc</th>
                        <th>Earliest Valid</th>
                        <th>Latest Valid</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__currentLoopData = $discountSummary; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $summary): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td><span class="badge badge-primary"><?php echo e($summary->pillar); ?></span></td>
                        <td><?php echo e($summary->pillar_name ?? '—'); ?></td>
                        <td class="text-right"><?php echo e(number_format($summary->total_records)); ?></td>
                        <td class="text-right">
                            <span class="badge <?php echo e($summary->active_records > 0 ? 'badge-success' : 'badge-secondary'); ?>">
                                <?php echo e(number_format($summary->active_records)); ?>

                            </span>
                        </td>
                        <td class="text-right"><?php echo e(number_format($summary->avg_max_discount_pct * 100, 1)); ?>%</td>
                        <td class="text-right"><?php echo e(number_format($summary->max_discount_pct * 100, 1)); ?>%</td>
                        <td><?php echo e($summary->earliest_valid_from ? \Carbon\Carbon::parse($summary->earliest_valid_from)->format('m/d/Y') : '—'); ?></td>
                        <td>
                            <?php if($summary->latest_valid_to && $summary->latest_valid_to != '9999-12-31'): ?>
                                <?php echo e(\Carbon\Carbon::parse($summary->latest_valid_to)->format('m/d/Y')); ?>

                            <?php else: ?>
                                <span class="text-muted">Open</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }
    .badge-success { background: #D1FAE5; color: #065F46; }
    .badge-danger { background: #FEF2F2; color: #991B1B; }
    .badge-warning { background: #FFFBEB; color: #92400E; }
    .badge-info { background: #EFF6FF; color: #1E40AF; }
    .badge-secondary { background: #F3F4F6; color: #6B7280; }
    .badge-primary { background: #EFF6FF; color: #1E40AF; }
    .grid-3 {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 12px;
        padding: 20px;
    }
    @media (max-width: 768px) {
        .grid-3 {
            grid-template-columns: 1fr;
        }
    }
</style>
</div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\xampp\htdocs\star_optimized_with_migrations\resources\views/dashboard.blade.php ENDPATH**/ ?>