<?php
namespace App\Imports;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\Pillar;
use App\Models\Customer;
use App\Models\UploadBatch;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SapScrapImport implements ToCollection, WithHeadingRow
{
    public UploadBatch $batch;
    public array $errors   = [];
    public int $validRows  = 0;
    public int $skippedRows = 0;

    // Mandatory fields per process flow (Sold-To, Ship-To, Customer Ref, Customer Ref Date)
    private array $mandatoryFields = [
        'so_number',
        'sales_organization',
        'sold_to',
        'ship_to',
        'customer_reference',
        'customer_reference_date',
        'material_code',
        'quantity',
        'total_amount',
        'storage_location',
        'item_number',
    ];

    public function __construct(UploadBatch $batch)
    {
        $this->batch = $batch;
    }

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $rowNum = $index + 2;
            $row    = $row->toArray();

            // ── 1. Mandatory field check ─────────────────────────────
            $missing = [];
            foreach ($this->mandatoryFields as $field) {
                if (empty($row[$field])) {
                    $missing[] = $field;
                }
            }
            if (!empty($missing)) {
                $this->recordError($rowNum, 'Missing mandatory fields: ' . implode(', ', $missing), $row);
                continue;
            }

            // ── 2. STAR DR detection (Sales Org must start with 1) ───
            if (!str_starts_with((string)$row['sales_organization'], '1')) {
                $this->recordError($rowNum, 'Not a STAR DR — Sales Org must be 1XX / 1XXX.', $row);
                continue;
            }

            // ── 3. Duplicate check ───────────────────────────────────
            $product = Product::where('material_code', strtoupper(trim($row['material_code'])))->first();
            if (!$product) {
                $this->recordError($rowNum, 'Product not found: ' . $row['material_code'], $row);
                continue;
            }
            $isDuplicate = BookingItem::whereHas('booking', fn($q) =>
                    $q->where('so_number', $row['so_number']))
                ->where('product_id',       $product->id)
                ->where('storage_location', $row['storage_location'])
                ->where('item_number',      $row['item_number'])
                ->exists();

            if ($isDuplicate) {
                $this->recordError($rowNum, "Duplicate: DR#{$row['so_number']} Item#{$row['item_number']} already exists.", $row, 'duplicate');
                continue;
            }

            // ── 4. STAR validates: sequential discounts & margin ──────
            $validationErrors = [];
            $zds1 = (float)($row['discount_zds1'] ?? 0);
            $zds2 = (float)($row['discount_zds2'] ?? 0);
            $zds3 = (float)($row['discount_zds3'] ?? 0);
            $pillar = $row['pillar'] ?? 'gentrade_20';

            $pillarModel = Pillar::where('pillar_key', $pillar)->orWhere('pillar_number', (string)$pillar)->first();
            $price = $pillarModel ? ProductPrice::where('product_id', $product->id)
                ->where('pillar_id', $pillarModel->id)
                ->where('is_active', true)
                ->first() : null;

            if ($price) {
                $discountErrors = $price->validateDiscounts($zds1, $zds2, $zds3);
                $validationErrors = array_merge($validationErrors, $discountErrors);
            }

            $validationStatus = empty($validationErrors) ? 'passed' : 'failed';

            // ── 5. Upsert Booking header ─────────────────────────────
            $booking = Booking::firstOrCreate(
                ['so_number' => $row['so_number']],
                [
                    'do_number'               => $row['do_number']          ?? null,
                    'sales_organization'      => $row['sales_organization'],
                    'pillar_id'               => $pillarModel?->id,
                    'transaction_code'        => $row['transaction_code']    ?? 'XFRO',
                    'customer_id'             => Customer::where('bp_code', $row['sold_to'])->value('id'),
                    'ship_to_customer_id'     => Customer::where('bp_code', $row['ship_to'] ?? $row['sold_to'])->value('id'),
                    'customer_reference'      => $row['customer_reference'],
                    'customer_reference_date' => $row['customer_reference_date'] ?? null,
                    'storage_location'        => $row['storage_location'],
                    'status'                  => Booking::STATUS_PENDING,
                    'validation_status'       => $validationStatus,
                    'validation_errors'       => $validationErrors ?: null,
                    'upload_batch_id'         => $this->batch->id,
                    'created_by'              => Auth::id(),
                ]
            );

            // ── 6. Create line item ──────────────────────────────────
            BookingItem::create([
                'booking_id'           => $booking->id,
                'item_number'          => $row['item_number'],
                'product_id'           => $product->id,
                'quantity'             => $row['quantity'],
                'unit_price'           => $row['unit_price']           ?? 0,
                'discount_zds1'        => $zds1,
                'discount_zds2'        => $zds2,
                'discount_zds3'        => $zds3,
                'net_price'            => $row['net_price']            ?? 0,
                'tax_amount'           => $row['tax_amount']           ?? 0,
                'total_amount'         => $row['total_amount'],
                'storage_location'     => $row['storage_location'],
                'batch_number'         => $row['batch_number']         ?? null,
            ]);

            if (!empty($validationErrors)) {
                $this->recordError($rowNum, 'Validation warnings: ' . implode('; ', $validationErrors), $row, 'warning');
            }

            $this->validRows++;
        }
    }

    private function recordError(int $row, string $error, array $data, string $type = 'error'): void
    {
        $this->errors[] = compact('row', 'error', 'data', 'type');
        if ($type !== 'warning') {
            $this->skippedRows++;
        }
    }
}
