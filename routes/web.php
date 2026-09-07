<?php
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AI\AiBookingReportController;


/*-- Guest --*/
Route::middleware('guest')->group(function () {
    Route::get('/',      \App\Http\Livewire\Auth\Login::class);
    Route::get('/login', \App\Http\Livewire\Auth\Login::class)->name('login');
});

/*-- Authenticated --*/
Route::middleware(['auth'])->group(function () {

    Route::get('/dashboard', fn() => view('dashboard'))->name('dashboard');

    Route::get('/ai/reports/bookings.xlsx', [AiBookingReportController::class, 'bookingsExcel'])
        ->name('ai.reports.bookings.excel');

    Route::get('/ai/reports/sales-analytics.xlsx', [AiBookingReportController::class, 'salesAnalyticsExcel'])
        ->name('ai.reports.sales-analytics.excel');

    Route::get('/ai/reports/picklists.xlsx', [AiBookingReportController::class, 'picklistsExcel'])
        ->name('ai.reports.picklists.excel');

    Route::get('/ai/reports/documents.xlsx', [AiBookingReportController::class, 'documentsExcel'])
        ->name('ai.reports.documents.excel');

    Route::get('/ai/reports/products.xlsx', [AiBookingReportController::class, 'maintenanceProductsExcel'])
        ->name('ai.reports.products.excel');

    Route::get('/ai/reports/prices.xlsx', [AiBookingReportController::class, 'maintenancePricesExcel'])
        ->name('ai.reports.prices.excel');

    Route::get('/ai/reports/customers.xlsx', [AiBookingReportController::class, 'maintenanceCustomersExcel'])
        ->name('ai.reports.customers.excel');

    Route::get('/ai/reports/pillars.xlsx', [AiBookingReportController::class, 'maintenancePillarsExcel'])
        ->name('ai.reports.pillars.excel');

    Route::get('/ai/reports/discounts.xlsx', [AiBookingReportController::class, 'maintenanceDiscountsExcel'])
        ->name('ai.reports.discounts.excel');

    // Route::get('/ai/chat/{conversation?}', \App\Http\Livewire\AI\ChatPage::class)->name('ai.chat');

    Route::post('/logout', function () {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
        return redirect()->route('login');
    })->name('logout');

    /*── Step 1 + 2: Sales Admin — Upload & Booking ──────────────────*/
    Route::middleware('can:create-bookings')->group(function () {
        // IMPORTANT: static segments MUST come before {id} wildcard
        Route::get('/bookings/upload',          \App\Http\Livewire\Booking\UploadScrap::class)->name('bookings.upload');
        Route::get('/bookings/create',          \App\Http\Livewire\Booking\CreateBooking::class)->name('bookings.create');
        Route::get('/bookings/sales-document',  \App\Http\Livewire\Booking\CreateSalesDocument::class)->name('bookings.sales-document');
        Route::get('/bookings',                 \App\Http\Livewire\Booking\BookingList::class)->name('bookings.index');
        // Wildcard LAST — never before static routes in the same group
        Route::get('/bookings/{id}',            \App\Http\Livewire\Booking\BookingShow::class)->name('bookings.show');
    });

    /*── Step 3: Warehouse queue ──────────────────────────────────────*/
    Route::get('/warehouse/queue', \App\Http\Livewire\Booking\BookingList::class)->name('warehouse.queue');

    /*── Step 3: DPC Picklist ─────────────────────────────────────────*/
    Route::middleware('can:create-picklists')->group(function () {
        Route::get('/picklists',        \App\Http\Livewire\Picklist\PicklistList::class)->name('picklists.index');
        Route::get('/picklists/create', \App\Http\Livewire\Picklist\CreatePicklist::class)->name('picklists.create');
        Route::get('/picklists/{id}',   \App\Http\Livewire\Picklist\PicklistShow::class)->name('picklists.show');
    });

    /*── Print routes ─────────────────────────────────────────────────*/
    Route::get('/bookings/{booking}/print-dr', function (\App\Models\Booking $booking) {
        $booking->load(['items', 'customer', 'creator']);
        \App\Services\AuditLog::booking(
            bookingId: $booking->id,
            action: 'print_so',
            description: "SO {$booking->so_number} printed."
        );
        return view('booking.print-dr', compact('booking'));
    })->name('picklists.print.booking');

    Route::get('/picklists/{picklist}/print', function (\App\Models\Picklist $picklist) {
        $picklist->load([
            'booking.items',
            'booking.customer',
            'creator',
        ]);
        if ($picklist->status !== \App\Models\Picklist::STATUS_COMPLETED) {
            $picklist->update(['status' => \App\Models\Picklist::STATUS_PRINTED, 'printed_at' => now()]);
        }
        \App\Services\AuditLog::picklist(
            picklistId: $picklist->id,
            bookingId: $picklist->booking_id,
            action: 'print_dr',
            description: "DR {$picklist->do_number} printed."
        );
        return view('picklist-dr.print', compact('picklist'));
    })->name('picklists.print');

    /*── CMCU: Accounts Receivable Aging ───────────────────────────────*/
    Route::middleware('can:view-aging')->group(function () {
        Route::get('/aging', \App\Http\Livewire\Aging\AgingList::class)->name('aging.index');
    });

    Route::middleware('can:manage-zret')->group(function () {
        Route::get('/zret-returns/new', \App\Http\Livewire\Dpc\ZretReturnList::class)->name('zret.create');
        Route::get('/zret-returns', \App\Http\Livewire\Dpc\ZretReturnList::class)->name('zret.index');
        Route::get('/zret-returns/{zretReturn}', \App\Http\Livewire\Dpc\ZretReturnShow::class)->name('zret.show');
        Route::get('/credit-memos', \App\Http\Livewire\Dpc\CreditMemoList::class)->name('credit-memos.index');
        Route::get('/credit-memos/{creditMemo}/print', [\App\Http\Controllers\CreditMemoController::class, 'print'])->name('credit-memos.print');
    });

    Route::middleware('can:manage-replacements')->group(function () {
        Route::get('/replacements/new', \App\Http\Livewire\Replacement\CreateReplacement::class)->name('replacements.create');
        Route::get('/replacements', \App\Http\Livewire\Replacement\ReplacementList::class)->name('replacements.index');
    });

    /*── History: completed/deleted transactions + audit logs ───────*/
    Route::get('/history', \App\Http\Livewire\History\HistoryList::class)->name('history.index');

    /*── Step 5: Document Generation ─────────────────────────────────*/
    Route::middleware('can:generate-documents')->group(function () {
        Route::get('/documents', \App\Http\Livewire\Document\DocumentList::class)->name('documents.index');
    });
    Route::middleware('can:manage-grs')->group(function () {
        Route::get('/goods-return-slips', \App\Http\Livewire\Document\GoodsReturnSlipList::class)->name('grs.index');
        Route::get('/goods-return-slips/{goodsReturnSlip}/print', [\App\Http\Controllers\GoodsReturnSlipController::class, 'print'])->name('grs.print');
    });
    Route::get('/documents/{document}/print', function (\App\Models\DeliveryDocument $document) {
        $document->load(['booking.items', 'picklist', 'generator']);
        if ($document->status === \App\Models\DeliveryDocument::STATUS_GENERATED) {
            $document->update(['status' => \App\Models\DeliveryDocument::STATUS_PRINTED, 'printed_at' => now()]);
        }
        \App\Services\AuditLog::write(
            module: 'document',
            bookingId: $document->booking_id,
            picklistId: $document->picklist_id,
            action: $document->type === \App\Models\DeliveryDocument::TYPE_DELIVERABLE ? 'print_so' : 'print_dr',
            description: "Document {$document->document_number} printed.",
            loggableType: 'App\\Models\\DeliveryDocument',
            loggableId: $document->id
        );
        return view('document.print', compact('document'));
    })->name('documents.print');

    Route::get('/poa/{poa}/print', function (int $poa) {
        $poaRecord = \Illuminate\Support\Facades\DB::table('tbl_poa as p')
            ->leftJoin('tbl_replacements as r', 'r.id', '=', 'p.replacement_id')
            ->leftJoin('tbl_zret_returns as zret', 'zret.id', '=', 'p.zret_return_id')
            ->leftJoin('tbl_charging_department as cd', 'cd.id', '=', 'r.charging_department_id')
            ->leftJoin('tbl_pull_out_reasons as por', 'por.id', '=', 'p.pull_out_reason_id')
            ->leftJoin('tbl_bookings as original_booking', function ($join) {
                $join->on('original_booking.id', '=', \Illuminate\Support\Facades\DB::raw('COALESCE(zret.booking_id, r.booking_id)'));
            })
            ->leftJoin('tbl_bookings as replacement_booking', 'replacement_booking.so_number', '=', 'r.so_number')
            ->leftJoin('tbl_customers as sold', function ($join) {
                $join->on('sold.id', '=', \Illuminate\Support\Facades\DB::raw('COALESCE(replacement_booking.customer_id, original_booking.customer_id)'));
            })
            ->leftJoin('tbl_customers as ship', function ($join) {
                $join->on('ship.id', '=', \Illuminate\Support\Facades\DB::raw('COALESCE(replacement_booking.ship_to_customer_id, original_booking.ship_to_customer_id, replacement_booking.customer_id, original_booking.customer_id)'));
            })
            ->where('p.id', $poa)
            ->select([
                'p.*',
                \Illuminate\Support\Facades\DB::raw('COALESCE(r.replacement_number, zret.zret_number) as replacement_number'),
                \Illuminate\Support\Facades\DB::raw('COALESCE(r.so_number, original_booking.so_number) as replacement_so_number'),
                \Illuminate\Support\Facades\DB::raw('COALESCE(r.do_number, original_booking.do_number) as replacement_do_number'),
                \Illuminate\Support\Facades\DB::raw('COALESCE(r.notes, zret.customer_notes) as replacement_notes'),
                \Illuminate\Support\Facades\DB::raw("COALESCE(cd.charging_department, 'DPC') as charging_department"),
                'zret.zret_number',
                'por.pull_out_reason_code',
                'por.description as pull_out_reason_description',
                'original_booking.so_number as original_so_number',
                'original_booking.do_number as original_do_number',
                \Illuminate\Support\Facades\DB::raw('COALESCE(replacement_booking.id, original_booking.id) as replacement_booking_id'),
                \Illuminate\Support\Facades\DB::raw('COALESCE(replacement_booking.customer_reference, original_booking.customer_reference) as customer_reference'),
                \Illuminate\Support\Facades\DB::raw('COALESCE(replacement_booking.created_at, original_booking.created_at) as replacement_created_at'),
                'sold.name as sold_to_name',
                'sold.address as sold_to_address',
                'ship.name as ship_to_name',
                'ship.address as ship_to_address',
            ])
            ->first();

        abort_if(!$poaRecord, 404);

        $items = \Illuminate\Support\Facades\DB::table('tbl_poa_items as pi')
            ->join('tbl_products as product', 'product.id', '=', 'pi.product_id')
            ->leftJoin('tbl_booking_items as bi', function ($join) use ($poaRecord) {
                $join->on('bi.product_id', '=', 'pi.product_id')
                    ->where('bi.booking_id', '=', $poaRecord->replacement_booking_id);
            })
            ->where('pi.poa_id', $poaRecord->id)
            ->orderBy('pi.id')
            ->select([
                'pi.*',
                'product.material_code',
                'product.material_description',
                'product.category',
                'product.unit_of_measure',
                'bi.unit_price',
                'bi.total_amount',
            ])
            ->get();

        \App\Services\AuditLog::write(
            module: 'poa',
            bookingId: null,
            picklistId: null,
            action: 'print_poa',
            description: "POA {$poaRecord->poa_number} printed."
        );

        return view('poa.print', compact('poaRecord', 'items'));
    })->name('poa.print');

    /*── Maintenance: Products & Pricing (Admin only) ────────────────*/
    Route::middleware(['can:manage-maintenance', 'can:manage-users'])->group(function () {
        Route::get('/maintenance/products',  \App\Http\Livewire\Maintenance\ProductList::class)->name('maintenance.products');
        Route::get('/maintenance/prices',    \App\Http\Livewire\Maintenance\PriceList::class)->name('maintenance.prices');
        Route::get('/maintenance/customers', \App\Http\Livewire\Maintenance\CustomerList::class)->name('maintenance.customers');
        Route::get('/maintenance/discounts', \App\Http\Livewire\Maintenance\DiscountList::class)->name('maintenance.discounts');
        Route::get('/maintenance/pillars',   \App\Http\Livewire\Maintenance\PillarList::class)->name('maintenance.pillars');
    });

    /*── User Management (Admin only) ────────────────────────────*/
    Route::middleware('can:manage-users')->group(function () {
        Route::get('/admin/users', \App\Http\Livewire\Admin\UserManagement::class)->name('admin.users');
    });

});
