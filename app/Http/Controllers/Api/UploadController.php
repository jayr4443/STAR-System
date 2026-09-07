<?php

namespace App\Http\Controllers\Api;

use App\Imports\SapScrapImport;
use App\Models\UploadBatch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UploadController extends ApiController
{
    /* =====================================================================
       POST /api/upload/scrap
       Multipart: file (csv/xlsx/xls)
    ===================================================================== */
    public function uploadScrap(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,xlsx,xls|max:10240',
        ]);

        $file = $request->file('file');
        $ext  = strtolower($file->getClientOriginalExtension());

        if (!in_array($ext, ['csv', 'xlsx', 'xls'])) {
            return $this->error('Only CSV, XLSX, or XLS files are allowed.', 422);
        }

        try {
            $originalName = $file->getClientOriginalName();
            $storedName   = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);
            $storedPath   = $file->storeAs('sap-scraps', $storedName, 'local');

            if (!$storedPath) {
                return $this->error('Failed to store file. Check storage/app permissions.', 500);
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

            return $this->success([
                'batch_id'    => $batch->id,
                'filename'    => $originalName,
                'total_rows'  => $total,
                'valid_rows'  => $import->validRows,
                'skipped_rows'=> $import->skippedRows,
                'errors'      => $import->errors,
            ], 'File uploaded and processed successfully.');

        } catch (\Throwable $e) {
            if (isset($batch)) {
                $batch->update(['status' => 'failed', 'error_log' => [['row' => 0, 'error' => $e->getMessage(), 'type' => 'error']]]);
            }
            return $this->error('Upload failed: ' . $e->getMessage(), 500);
        }
    }

    /* =====================================================================
       GET /api/upload/batches
       List upload batches
    ===================================================================== */
    public function batches(Request $request): JsonResponse
    {
        $batches = UploadBatch::with('uploader')
            ->orderByDesc('created_at')
            ->paginate((int)($request->per_page ?? 20));

        return $this->paginated($batches->through(fn($b) => [
            'id'                => $b->id,
            'original_filename' => $b->original_filename,
            'status'            => $b->status,
            'total_rows'        => $b->total_rows,
            'valid_rows'        => $b->valid_rows,
            'skipped_rows'      => $b->skipped_rows,
            'failed_rows'       => $b->failed_rows,
            'error_log'         => $b->error_log,
            'processed_at'      => $b->processed_at?->toIso8601String(),
            'uploaded_by'       => $b->uploader ? ['id' => $b->uploader->id, 'name' => $b->uploader->name] : null,
            'created_at'        => $b->created_at?->toIso8601String(),
        ]));
    }

    /* =====================================================================
       GET /api/upload/template
       Download CSV template
    ===================================================================== */
    public function downloadTemplate(): StreamedResponse
    {
        $cols = [
            'so_number','do_number','sales_organization','pillar','transaction_code',
            'sold_to','ship_to','customer_reference','customer_reference_date','storage_location',
            'item_number','material_code','material_description','quantity','unit_of_measure',
            'unit_price','discount_zds1','discount_zds2','discount_zds3','net_price',
            'tax_amount','total_amount','batch_number',
        ];
        $row1 = [
            'DR-2024-00001','SO-2024-00001','1000','gentrade_20','XFRO',
            'CUST-001','CUST-001','PO-2024-001','2024-01-15','WH-A',
            '10','MAT-001','Hammer 16oz','10.000','PC',
            '100.00','5.00','0.00','0.00','95.00',
            '11.40','950.00','',
        ];
        $row2 = [
            'DR-2024-00002','DO-2024-00002','1000','new_market_70','VA01',
            'CUST-002','CUST-002','PO-2024-002','2024-01-16','WH-B',
            '10','MAT-002','Screwdriver Set','5.000','SET',
            '250.00','10.00','0.00','0.00','225.00',
            '27.00','1125.00','',
        ];

        return response()->streamDownload(function () use ($cols, $row1, $row2) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, $cols);
            fputcsv($out, $row1);
            fputcsv($out, $row2);
            fclose($out);
        }, 'sap_scrap_template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
