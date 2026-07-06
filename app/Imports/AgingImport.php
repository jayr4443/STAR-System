<?php

namespace App\Imports;

use App\Models\Aging;
use App\Models\Customer;
use App\Models\Pillar;
use App\Models\UploadBatch;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;

/**
 * Imports the CMCU "aging_1XX_as_of_*.xlsx" report (RAW DATA sheet).
 *
 * Expected columns (row 1 is blank, row 2 is the header):
 * CUSTOMER CODE | CUSTOMER NAME | SPECIAL GL | INVOICE / DR NO. | INVOICE / DR DATE |
 * TERMS IN DAYS | AGE | DAYS OVER | NOT YET DUE | FROM 1 TO 15 | FROM 16 TO 30 |
 * FROM 31 TO 45 | FROM 46 TO 60 | FROM 61 | PILLAR | PROFIT CENTER |
 * PROFIT CENTER DESC. | SALESMAN | NAME | TEAM | ASSIGNMENT FIELD | COMPANY CODE |
 * ORIGINAL INVOICE | ORIG. INV. DATE | DELIVERY ORDER NO. | REMAINING AMOUNT |
 * ORIGINAL INVOICE AMOUNT | PILLAR NAME | TEXT | REFERENCE | ENTRY | AGING BUCKET
 */
class AgingImport implements ToCollection
{
    public int $validRows = 0;
    public int $skippedRows = 0;
    public array $errors = [];

    public function __construct(
        protected UploadBatch $batch,
        protected ?int $uploadedBy = null
    ) {}

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $rowNum = $index + 1;
            $values = $row->values()->toArray();

            $bpCode = $values[0] ?? null;

            // Skip the blank spacer row and the header row itself.
            if (!is_numeric($bpCode)) {
                continue;
            }

            $invoiceNo = trim((string) ($values[3] ?? ''));
            if ($invoiceNo === '') {
                $this->skippedRows++;
                $this->errors[] = "Row {$rowNum}: missing invoice/DR number.";
                continue;
            }

            $pillarId = null;
            if (!empty($values[27])) {
                $pillarId = Pillar::where('pillar_name', trim($values[27]))->value('id');
            }

            $customerId = Customer::where('bp_code', (int) $bpCode)
                ->where('acct_group', 'Sold-to Party')
                ->value('id');

            try {
                Aging::upsertViaProcedure([
                    'bp_code'                 => (int) $bpCode,
                    'customer_id'             => $customerId,
                    'customer_name'           => $values[1] ?? null,
                    'invoice_no'              => $invoiceNo,
                    'invoice_date'            => $this->parseDate($values[4] ?? null),
                    'terms_days'              => (int) ($values[5] ?? 30),
                    'remaining_amount'        => (float) ($values[25] ?? 0),
                    'original_invoice_amount' => (float) ($values[26] ?? 0),
                    'pillar_id'               => $pillarId,
                    'salesman_name'           => $values[18] ?? ($values[17] ?? null),
                ], $this->batch->id, $this->uploadedBy, Aging::SOURCE_IMPORT);

                $this->validRows++;
            } catch (\Throwable $e) {
                $this->skippedRows++;
                $this->errors[] = "Row {$rowNum}: {$e->getMessage()}";
            }
        }
    }

    private function parseDate($value): ?string
    {
        if (empty($value)) {
            return null;
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        try {
            return \Carbon\Carbon::parse($value)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }
}
