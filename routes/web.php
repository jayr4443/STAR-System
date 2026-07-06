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

    // EXCEL GENERATE BY AI
    Route::get('/ai/reports/bookings.xlsx', [AiBookingReportController::class, 'bookingsExcel'])
    ->name('ai.reports.bookings.excel');
    Route::get('/ai/reports/sales-analytics.xlsx', [\App\Http\Controllers\AI\AiBookingReportController::class, 'salesAnalyticsExcel'])
    ->name('ai.reports.sales-analytics.excel');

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

    /*── History: completed/deleted transactions + audit logs ───────*/
    Route::get('/history', \App\Http\Livewire\History\HistoryList::class)->name('history.index');

    /*── Step 5: Document Generation ─────────────────────────────────*/
    Route::middleware('can:generate-documents')->group(function () {
        Route::get('/documents', \App\Http\Livewire\Document\DocumentList::class)->name('documents.index');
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
