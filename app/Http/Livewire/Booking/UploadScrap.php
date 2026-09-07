<?php

namespace App\Http\Livewire\Booking;

use App\Imports\SapScrapImport;
use App\Models\UploadBatch;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;

class UploadScrap extends Component
{
    use WithFileUploads;

    public $file;
    public bool   $uploading    = false;
    public bool   $uploaded     = false;
    public array  $uploadErrors = [];
    public int    $validRows    = 0;
    public int    $skippedRows  = 0;
    public int    $totalRows    = 0;
    public ?int   $batchId      = null;
    public string $flashError   = '';
    public bool   $showTemplate = false;

    // Column definitions with descriptions — shown in UI
    public array $templateColumns = [
        ['col' => 'so_number',          'required' => true,  'example' => 'SO-2024-00001',    'desc' => 'Sales Order (SO) number'],
        ['col' => 'do_number',               'required' => false, 'example' => 'DO-2024-00001',    'desc' => 'Delivery Order (DO) number'],
        ['col' => 'sales_organization',      'required' => true,  'example' => '1000',             'desc' => 'Must start with 1 (STAR DR)'],
        ['col' => 'pillar',                  'required' => false, 'example' => 'gentrade_20',      'desc' => 'gentrade_20 or new_market_70'],
        ['col' => 'transaction_code',        'required' => false, 'example' => 'XFRO',             'desc' => 'XFRO, VA01, or 1XX'],
        ['col' => 'sold_to',                 'required' => true,  'example' => 'CUST-001',         'desc' => 'Customer sold-to code'],
        ['col' => 'ship_to',                 'required' => true,  'example' => 'CUST-001',         'desc' => 'Ship-to party code'],
        ['col' => 'customer_reference',      'required' => true,  'example' => 'PO-2024-001',      'desc' => 'Customer PO reference'],
        ['col' => 'customer_reference_date', 'required' => true,  'example' => '2024-01-15',       'desc' => 'Date format: YYYY-MM-DD'],
        ['col' => 'storage_location',        'required' => true,  'example' => 'WH-A',             'desc' => 'Warehouse storage location'],
        ['col' => 'item_number',             'required' => true,  'example' => '10',               'desc' => 'Line item number'],
        ['col' => 'material_code',           'required' => true,  'example' => 'MAT-001',          'desc' => 'SAP material code'],
        ['col' => 'material_description',    'required' => false, 'example' => 'Hammer 16oz',      'desc' => 'Material name/description'],
        ['col' => 'quantity',                'required' => true,  'example' => '10.000',           'desc' => 'Quantity (3 decimal places)'],
        ['col' => 'unit_of_measure',         'required' => false, 'example' => 'PC',               'desc' => 'PC, BOX, SET, KG, LTR'],
        ['col' => 'unit_price',              'required' => false, 'example' => '100.00',           'desc' => 'Unit price before discounts'],
        ['col' => 'discount_zds1',           'required' => false, 'example' => '5.00',             'desc' => 'First sequential discount %'],
        ['col' => 'discount_zds2',           'required' => false, 'example' => '0.00',             'desc' => 'Second sequential discount %'],
        ['col' => 'discount_zds3',           'required' => false, 'example' => '0.00',             'desc' => 'Third sequential discount %'],
        ['col' => 'net_price',               'required' => false, 'example' => '95.00',            'desc' => 'Price after discounts'],
        ['col' => 'tax_amount',              'required' => false, 'example' => '11.40',            'desc' => 'VAT / tax amount'],
        ['col' => 'total_amount',            'required' => true,  'example' => '950.00',           'desc' => 'Total line amount incl. tax'],
        ['col' => 'batch_number',            'required' => false, 'example' => 'BATCH-001',        'desc' => 'Batch/lot number (optional)'],
    ];

    protected function rules(): array
    {
        return ['file' => 'required|max:10240'];
    }

    public function updatedFile(): void
    {
        $this->flashError   = '';
        $this->uploadErrors = [];
        $this->uploaded     = false;

        if ($this->file) {
            $ext = strtolower($this->file->getClientOriginalExtension());
            if (!in_array($ext, ['csv', 'xlsx', 'xls'])) {
                $this->flashError = 'Only CSV, XLSX, or XLS files are allowed.';
                $this->file = null;
            }
        }
    }

    public function upload(): void
    {
        if (!$this->file) {
            $this->flashError = 'Please select a file first.';
            return;
        }

        $ext = strtolower($this->file->getClientOriginalExtension());
        if (!in_array($ext, ['csv', 'xlsx', 'xls'])) {
            $this->flashError = 'Only CSV, XLSX, or XLS files are allowed.';
            return;
        }

        $this->uploading  = true;
        $this->flashError = '';

        try {
            $originalName = $this->file->getClientOriginalName();
            $storedName   = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);
            $storedPath   = $this->file->storeAs('sap-scraps', $storedName, 'local');

            if (!$storedPath) {
                throw new \Exception('Failed to store file. Check storage/app permissions (run: php artisan storage:link).');
            }

            $batch = UploadBatch::create([
                'filename'          => $storedPath,
                'original_filename' => $originalName,
                'uploaded_by'       => Auth::id(),
                'status'            => 'processing',
                'total_rows'        => 0,
                'valid_rows'        => 0,
                'skipped_rows'      => 0,
                'failed_rows'       => 0,
            ]);

            $this->batchId = $batch->id;

            $import   = new SapScrapImport($batch);
            $fullPath = Storage::disk('local')->path($storedPath);
            Excel::import($import, $fullPath);

            $total = $import->validRows + $import->skippedRows;

            $batch->update([
                'total_rows'   => $total,
                'valid_rows'   => $import->validRows,
                'skipped_rows' => $import->skippedRows,
                'failed_rows'  => count($import->errors),
                'status'       => 'completed',
                'error_log'    => $import->errors ?: null,
                'processed_at' => now(),
            ]);

            $this->validRows    = $import->validRows;
            $this->skippedRows  = $import->skippedRows;
            $this->totalRows    = $total;
            $this->uploadErrors = $import->errors;
            $this->uploaded     = true;

            $this->emit('uploadCompleted', $batch->id);

        } catch (\Throwable $e) {
            $this->flashError   = 'Upload failed: ' . $e->getMessage();
            $this->uploadErrors = [['row' => 0, 'error' => $e->getMessage(), 'type' => 'error']];

            if (isset($batch)) {
                $batch->update(['status' => 'failed', 'error_log' => $this->uploadErrors]);
            }
        } finally {
            $this->uploading = false;
            $this->file      = null;
        }
    }

    /**
     * Download a working CSV template with headers + 2 sample rows
     */
    public function downloadTemplate(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $cols = array_column($this->templateColumns, 'col');
        $ex   = array_column($this->templateColumns, 'example');

        // Build 2 sample rows so user can see the pattern
        $row2 = $ex; // first sample
        $row3 = [
            'DR-2024-00002','DO-2024-00002','1000','new_market_70',
            'VA01','CUST-002','CUST-002','PO-2024-002',
            '2024-01-16','WH-B','10',
            'MAT-002','Screwdriver Set','5.000','SET',
            '250.00','10.00','0.00','0.00',
            '225.00','27.00','1125.00','',
        ];

        return response()->streamDownload(function () use ($cols, $ex, $row3) {
            $out = fopen('php://output', 'w');
            // BOM for Excel UTF-8 compatibility
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, $cols);
            fputcsv($out, $ex);
            fputcsv($out, $row3);
            fclose($out);
        }, 'sap_scrap_template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function render()
    {
        return view('livewire.booking.upload-scrap')
            ->layout('layouts.app', ['title' => 'Upload SAP Scrap']);
    }
}
