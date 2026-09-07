<?php

namespace App\Http\Controllers\Api;

use App\Models\Customer;
use App\Models\Pillar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerController extends ApiController
{
    /* =====================================================================
       GET /api/customers
       Query: search, pillar, page, per_page
    ===================================================================== */
    public function index(Request $request): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403, 'Admin access required.');

        $customers = Customer::when($request->search, fn($q) =>
                $q->where('name',              'like', "%{$request->search}%")
                  ->orWhere('bp_code',          'like', "%{$request->search}%")
                  ->orWhere('tax_id',           'like', "%{$request->search}%")
                  ->orWhere('city_municipality','like', "%{$request->search}%"))
            ->when($request->pillar, fn($q) => $q->where('pillar_id', Pillar::where('pillar_number', (string)$request->pillar)->value('id')))
            ->orderBy('name')
            ->paginate(min((int)($request->per_page ?? 20), 100));

        return $this->paginated($customers);
    }

    /* =====================================================================
       GET /api/customers/search?q=...
       Lightweight search for autocomplete (sales document creation)
    ===================================================================== */
    public function search(Request $request): JsonResponse
    {
        $request->validate(['q' => 'required|string|min:1']);
        $q = trim($request->q);

        $customers = Customer::where('is_active', true)
            ->where(fn($query) =>
                $query->where('name',    'like', "%{$q}%")
                      ->orWhere('bp_code','like', "%{$q}%"))
            ->with('pillar')
            ->limit(10)
            ->get();

        return $this->success($customers);
    }

    /* =====================================================================
       GET /api/customers/{id}
    ===================================================================== */
    public function show(int $id): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $customer = Customer::findOrFail($id);
        return $this->success($customer);
    }

    /* =====================================================================
       POST /api/customers
    ===================================================================== */
    public function store(Request $request): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $data = $this->validatedData($request);
        $customer = Customer::create($data);

        return $this->success($customer, 'Customer created.', 201);
    }

    /* =====================================================================
       PUT /api/customers/{id}
    ===================================================================== */
    public function update(Request $request, int $id): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $customer = Customer::findOrFail($id);
        $data = $this->validatedData($request);
        $customer->update($data);

        return $this->success($customer, 'Customer updated.');
    }

    /* =====================================================================
       DELETE /api/customers/{id}
    ===================================================================== */
    public function destroy(int $id): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $customer = Customer::findOrFail($id);
        $customer->update(['is_active' => false]);

        return $this->success(null, 'Customer deleted.');
    }

    /* =====================================================================
       POST /api/customers/upload
       Multipart: file (xlsx/csv)
    ===================================================================== */
    public function upload(Request $request): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ]);

        $path        = $request->file('file')->getRealPath();
        $spreadsheet = IOFactory::load($path);
        $sheet       = $spreadsheet->getActiveSheet();
        $rows        = $sheet->toArray();
        $headerRow   = array_shift($rows);

        // Map headers
        $columnMap = [];
        $headerMapping = [
            'acct_group'       => ['acct group'],
            'company'          => ['company'],
            'pillar'           => ['pillar'],
            'pillar_name'      => ['pillar name'],
            'bp_code'          => ['bp code'],
            'title'            => ['title'],
            'name'             => ['name'],
            'address'          => ['address'],
            'postal_code'      => ['postal code'],
            'tax_id'           => ['tax id', 'tax_id'],
            'payment_terms'    => ['payment terms'],
            'payment_method'   => ['payment method'],
            'acct_at_customer' => ['acct at customer'],
            'region'           => ['region'],
            'province'         => ['province'],
            'city_municipality'=> ['city', 'municipality'],
            'sales_agent_code' => ['sales agent code'],
            'sales_agent_name' => ['sales agent name'],
            'contact_person'   => ['contact person'],
            'mobile_number'    => ['mobile'],
            'tel_number'       => ['tel'],
            'email_address'    => ['email'],
        ];

        foreach ($headerRow as $index => $header) {
            $hl = strtolower(trim($header ?? ''));
            foreach ($headerMapping as $field => $keywords) {
                foreach ($keywords as $kw) {
                    if (str_contains($hl, $kw)) {
                        $columnMap[$field] = $index;
                        break 2;
                    }
                }
            }
        }

        $pillarNames = [10 => 'New Market - Consign', 20 => 'Gen. Trade', 70 => 'New Market'];
        $created = $updated = $skipped = 0;
        $errors  = [];

        DB::transaction(function () use ($rows, $columnMap, $pillarNames, &$created, &$updated, &$skipped, &$errors) {
            foreach ($rows as $rowIndex => $row) {
                if (empty(array_filter($row))) { $skipped++; continue; }

                $name   = isset($columnMap['name'])   ? trim($row[$columnMap['name']]   ?? '') : '';
                $pillar = isset($columnMap['pillar'])  ? (int)trim($row[$columnMap['pillar']] ?? 20) : 20;

                if (empty($name)) { $skipped++; $errors[] = "Row " . ($rowIndex + 2) . ": Name is required."; continue; }
                if (!in_array($pillar, [10, 20, 70])) { $skipped++; $errors[] = "Row " . ($rowIndex + 2) . ": Invalid pillar."; continue; }

                $customerData = [
                    'acct_group'        => isset($columnMap['acct_group'])        ? trim($row[$columnMap['acct_group']]        ?? 'Sold-to Party') : 'Sold-to Party',
                    'company'           => isset($columnMap['company'])           ? trim($row[$columnMap['company']]           ?? '') : null,
                    'pillar_id'         => Pillar::where('pillar_number', (string)$pillar)->value('id'),
                    'bp_code'           => isset($columnMap['bp_code'])           ? trim($row[$columnMap['bp_code']]           ?? '') : null,
                    'title'             => isset($columnMap['title'])             ? trim($row[$columnMap['title']]             ?? 'Company') : 'Company',
                    'name'              => $name,
                    'address'           => isset($columnMap['address'])           ? trim($row[$columnMap['address']]           ?? '') : null,
                    'postal_code'       => isset($columnMap['postal_code'])       ? trim($row[$columnMap['postal_code']]       ?? '') : null,
                    'tax_id'            => isset($columnMap['tax_id'])            ? trim($row[$columnMap['tax_id']]            ?? '') : null,
                    'payment_terms'     => isset($columnMap['payment_terms'])     ? trim($row[$columnMap['payment_terms']]     ?? '') : null,
                    'payment_method'    => isset($columnMap['payment_method'])    ? trim($row[$columnMap['payment_method']]    ?? '') : null,
                    'acct_at_customer'  => isset($columnMap['acct_at_customer'])  ? trim($row[$columnMap['acct_at_customer']]  ?? '') : null,
                    'region'            => isset($columnMap['region'])            ? trim($row[$columnMap['region']]            ?? '') : null,
                    'province'          => isset($columnMap['province'])          ? trim($row[$columnMap['province']]          ?? '') : null,
                    'city_municipality' => isset($columnMap['city_municipality']) ? trim($row[$columnMap['city_municipality']] ?? '') : null,
                    'sales_agent_code'  => isset($columnMap['sales_agent_code'])  ? trim($row[$columnMap['sales_agent_code']]  ?? '') : null,
                    'sales_agent_name'  => isset($columnMap['sales_agent_name'])  ? trim($row[$columnMap['sales_agent_name']]  ?? '') : null,
                    'contact_person'    => isset($columnMap['contact_person'])    ? trim($row[$columnMap['contact_person']]    ?? '') : null,
                    'mobile_number'     => isset($columnMap['mobile_number'])     ? trim($row[$columnMap['mobile_number']]     ?? '') : null,
                    'tel_number'        => isset($columnMap['tel_number'])        ? trim($row[$columnMap['tel_number']]        ?? '') : null,
                    'email_address'     => isset($columnMap['email_address'])     ? trim($row[$columnMap['email_address']]     ?? '') : null,
                    'is_active'         => true,
                ];

                $existing = Customer::where('name', $name)->first();
                if ($existing) { $existing->update($customerData); $updated++; }
                else           { Customer::create($customerData);  $created++; }
            }
        });

        return $this->success([
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors'  => array_slice($errors, 0, 10),
        ], "Import complete: {$created} created, {$updated} updated, {$skipped} skipped.");
    }

    /* =====================================================================
       GET /api/customers/template
    ===================================================================== */
    public function template(): StreamedResponse
    {
        $headers = [
            'Acct Group','Company','Pillar','Pillar Name','BP Code','Title','Name',
            'Address','Postal Code','Tax ID','Payment Terms','Payment Method',
            'Acct At Customer','Region','Province','City/Municipality',
            'Sales Agent Code','Sales Agent Name','Contact Person',
            'Mobile Number','Tel Number','Email Address',
        ];

        return response()->streamDownload(function () use ($headers) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            fputcsv($out, ['Sold-to Party','','20','Gen. Trade','10001','Company','ABC Corp','123 Main St','1000','123-456-789','30 days','Bank','','NCR','Metro Manila','Makati','SA001','John Sales','Jane Doe','09171234567','02-8765432','abc@example.com']);
            fclose($out);
        }, 'customer_template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate($this->validationRules());
        if (empty($data['pillar_id']) && !empty($data['pillar'])) {
            $data['pillar_id'] = Pillar::where('pillar_number', (string)$data['pillar'])->value('id');
        }
        unset($data['pillar']);
        validator($data, ['pillar_id' => 'required|exists:tbl_pillars,id'])->validate();
        return $data;
    }

    private function validationRules(int $ignoreId = null): array
    {
        return [
            'acct_group'        => 'required|string|max:50',
            'company'           => 'nullable|string|max:20',
            'pillar_id'         => 'nullable|exists:tbl_pillars,id',
            'pillar'            => 'nullable|exists:tbl_pillars,pillar_number',
            'bp_code'           => 'nullable|numeric',
            'title'             => 'nullable|string|max:50',
            'name'              => 'required|string|max:255',
            'address'           => 'nullable|string|max:500',
            'postal_code'       => 'nullable|string|max:20',
            'tax_id'            => 'nullable|string|max:50',
            'payment_terms'     => 'nullable|string|max:100',
            'payment_method'    => 'nullable|string|max:50',
            'acct_at_customer'  => 'nullable|string|max:50',
            'region'            => 'nullable|string|max:100',
            'province'          => 'nullable|string|max:100',
            'city_municipality' => 'nullable|string|max:100',
            'sales_agent_code'  => 'nullable|string|max:20',
            'sales_agent_name'  => 'nullable|string|max:100',
            'contact_person'    => 'nullable|string|max:100',
            'mobile_number'     => 'nullable|string|max:50',
            'tel_number'        => 'nullable|string|max:50',
            'email_address'     => 'nullable|email|max:150',
            'is_active'         => 'boolean',
            'notes'             => 'nullable|string|max:500',
        ];
    }
}
