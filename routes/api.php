<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DiscountController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\PicklistController;
use App\Http\Controllers\Api\PriceController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\UploadController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| STAR-DO REST API Routes
|--------------------------------------------------------------------------
|
| Base URL : /api
| Auth     : Bearer token via Laravel Sanctum (except login)
|
| Role matrix:
|   admin        → all routes
|   sales_admin  → bookings, upload, sales-document
|   warehouse    → bookings (read, confirm)
|   dpc          → picklists
|   finance      → documents
|
*/

/* ── Public: Auth ──────────────────────────────────────────────────────── */
Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
});

/* ── Protected: requires valid Sanctum token ───────────────────────────── */
Route::middleware('auth:sanctum')->group(function () {

    /*-- Auth --*/
    Route::prefix('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me',      [AuthController::class, 'me']);
    });

    /*-- Bookings --*/
    Route::prefix('bookings')->group(function () {
        Route::get('/',                        [BookingController::class, 'index']);
        Route::get('/{id}',                    [BookingController::class, 'show']);
        Route::get('/{id}/items',              [BookingController::class, 'items']);
        Route::post('/sales-document',         [BookingController::class, 'createSalesDocument']);
        Route::post('/confirm',                [BookingController::class, 'confirm']);
        Route::post('/manual-entry',           [BookingController::class, 'manualEntry']);
        Route::delete('/{id}',                 [BookingController::class, 'cancel']);
    });

    /*-- Upload --*/
    Route::prefix('upload')->group(function () {
        Route::post('/scrap',                  [UploadController::class, 'uploadScrap']);
        Route::get('/batches',                 [UploadController::class, 'batches']);
        Route::get('/template',                [UploadController::class, 'downloadTemplate']);
    });

    /*-- Picklists --*/
    Route::prefix('picklists')->group(function () {
        Route::get('/',                        [PicklistController::class, 'index']);
        Route::get('/search-booking',          [PicklistController::class, 'searchBooking']);
        Route::post('/',                       [PicklistController::class, 'store']);
        Route::get('/{id}',                    [PicklistController::class, 'show']);
        Route::patch('/{id}/print',            [PicklistController::class, 'markPrinted']);
        Route::get('/{id}/print-data',         [PicklistController::class, 'printData']);
    });

    /*-- Documents --*/
    Route::prefix('documents')->group(function () {
        Route::get('/',                        [DocumentController::class, 'index']);
        Route::get('/ready-bookings',          [DocumentController::class, 'readyBookings']);
        Route::post('/generate/{bookingId}',   [DocumentController::class, 'generate']);
        Route::get('/{id}',                    [DocumentController::class, 'show']);
        Route::patch('/{id}/print',            [DocumentController::class, 'markPrinted']);
        Route::patch('/{id}/export',           [DocumentController::class, 'markExported']);
        Route::get('/{id}/print-data',         [DocumentController::class, 'printData']);
    });

    /*-- Maintenance: Customers --*/
    Route::prefix('customers')->group(function () {
        Route::get('/search',                  [CustomerController::class, 'search']);
        Route::get('/template',                [CustomerController::class, 'template']);
        Route::post('/upload',                 [CustomerController::class, 'upload']);
        Route::get('/',                        [CustomerController::class, 'index']);
        Route::post('/',                       [CustomerController::class, 'store']);
        Route::get('/{id}',                    [CustomerController::class, 'show']);
        Route::put('/{id}',                    [CustomerController::class, 'update']);
        Route::delete('/{id}',                 [CustomerController::class, 'destroy']);
    });

    /*-- Maintenance: Products --*/
    Route::prefix('products')->group(function () {
        Route::get('/search',                  [ProductController::class, 'search']);
        Route::get('/',                        [ProductController::class, 'index']);
        Route::post('/',                       [ProductController::class, 'store']);
        Route::get('/{id}',                    [ProductController::class, 'show']);
        Route::put('/{id}',                    [ProductController::class, 'update']);
        Route::delete('/{id}',                 [ProductController::class, 'destroy']);
    });

    /*-- Maintenance: Prices --*/
    Route::prefix('prices')->group(function () {
        Route::get('/template',                [PriceController::class, 'template']);
        Route::post('/upload',                 [PriceController::class, 'upload']);
        Route::get('/',                        [PriceController::class, 'index']);
        Route::post('/',                       [PriceController::class, 'store']);
        Route::get('/{id}',                    [PriceController::class, 'show']);
        Route::put('/{id}',                    [PriceController::class, 'update']);
        Route::delete('/{id}',                 [PriceController::class, 'destroy']);
    });

    /*-- Maintenance: Discounts --*/
    Route::prefix('discounts')->group(function () {
        Route::get('/lookup',                  [DiscountController::class, 'lookup']);
        Route::get('/template',                [DiscountController::class, 'template']);
        Route::post('/upload',                 [DiscountController::class, 'upload']);
        Route::get('/',                        [DiscountController::class, 'index']);
        Route::post('/',                       [DiscountController::class, 'store']);
        Route::get('/{id}',                    [DiscountController::class, 'show']);
        Route::put('/{id}',                    [DiscountController::class, 'update']);
        Route::delete('/{id}',                 [DiscountController::class, 'destroy']);
    });
});
