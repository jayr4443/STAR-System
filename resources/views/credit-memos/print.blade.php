<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Credit Memo {{ $memo->credit_memo_number }}</title>
    <style>
        @page{size:A4 portrait;margin:12mm}*{box-sizing:border-box}body{margin:0;color:#111;font:12px Arial,sans-serif}.toolbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;padding:10px 12px;border:1px solid #d1d5db;border-radius:8px;background:#f8fafc}.toolbar strong{color:#1b3a6b}.toolbar button{padding:8px 14px;border:0;border-radius:6px;background:#1b3a6b;color:#fff;font-weight:700}.document{min-height:270mm;border:1px solid #111;padding:18px 20px}.company{text-align:center}.company h1{margin:0;font:700 21px Georgia,serif}.company p{margin:2px 0;font-size:10px}.title{margin:21px 0 18px;text-align:center;font-size:17px;font-weight:800;letter-spacing:.06em}.meta{display:grid;grid-template-columns:1fr 1fr;gap:4px 28px;margin-bottom:16px}.field{display:grid;grid-template-columns:125px 1fr;gap:6px}.field span{font-weight:700}.field strong{border-bottom:1px solid #555;padding-bottom:2px}.items{width:100%;border-collapse:collapse}.items th{padding:6px;border:1px solid #555;background:#f3f4f6;font-size:10px}.items td{padding:7px 6px;border-bottom:1px solid #bbb;font-size:10px}.items .num{text-align:right}.total{display:flex;justify-content:flex-end;margin-top:8px}.total div{display:grid;grid-template-columns:140px 130px;border-top:2px solid #111;padding-top:7px;font-size:13px}.total strong:last-child{text-align:right}.notes{min-height:58px;margin-top:22px;padding:8px;border:1px solid #777}.notes strong{display:block;margin-bottom:5px}.signatures{display:grid;grid-template-columns:1fr 1fr;gap:80px;margin-top:75px;text-align:center}.signatures div{border-top:1px solid #111;padding-top:5px}.footer{margin-top:38px;text-align:center;font-size:9px}.exception{margin:12px 0;padding:8px;border:1px solid #d97706;background:#fff7ed;color:#9a3412;font-size:10px}@media print{.toolbar{display:none}.document{border:0;padding:0}}
    </style>
</head>
<body>
    <div class="toolbar"><strong>Credit Memo Preview</strong><button type="button" onclick="window.print()">Print Credit Memo</button></div>
    <main class="document">
        <header class="company"><h1>CO BAN KIAT HARDWARE, INC.</h1><p>231 Juan Luna St. Binondo, Manila, Philippines</p><p>Tel. Nos: 2432730 TO 33</p></header>
        <div class="title">CREDIT MEMO</div>
        <section class="meta">
            <div class="field"><span>Credit Memo No.:</span><strong>{{ $memo->credit_memo_number }}</strong></div>
            <div class="field"><span>Date:</span><strong>{{ \Illuminate\Support\Carbon::parse($memo->memo_date)->format('m/d/Y') }}</strong></div>
            <div class="field"><span>SAP Reference:</span><strong>{{ $memo->sap_reference_number }}</strong></div>
            <div class="field"><span>Customer:</span><strong>{{ strtoupper($memo->customer_name ?: 'N/A') }}</strong></div>
            <div class="field"><span>BP Code:</span><strong>{{ $memo->bp_code ? str_pad((string)$memo->bp_code,10,'0',STR_PAD_LEFT) : 'N/A' }}</strong></div>
            <div class="field"><span>Source {{ $memo->reference_type }}:</span><strong>{{ $memo->reference_number }}</strong></div>
            <div class="field"><span>ZRET:</span><strong>{{ $memo->zret_number }}</strong></div>
            <div class="field"><span>GRS:</span><strong>{{ $memo->grs_number }}</strong></div>
        </section>
        <table class="items"><thead><tr><th>No.</th><th>Material Code</th><th>Description</th><th>UoM</th><th>Credit Qty</th><th>Unit Value</th><th>Amount</th></tr></thead><tbody>
            @foreach($items as $index => $item)<tr><td>{{ $index + 1 }}</td><td>{{ $item->material_code }}</td><td>{{ $item->material_description }}</td><td>{{ $item->unit_of_measure }}</td><td class="num">{{ number_format((float)$item->credit_quantity,3) }}</td><td class="num">{{ number_format((float)$item->unit_value,2) }}</td><td class="num">{{ number_format((float)$item->amount,2) }}</td></tr>@endforeach
        </tbody></table>
        <div class="total"><div><strong>TOTAL CREDIT</strong><strong>₱{{ number_format((float)$memo->total_amount,2) }}</strong></div></div>
        @if($memo->notes)<div class="notes"><strong>NOTES:</strong>{{ $memo->notes }}</div>@endif
        <section class="signatures"><div>Prepared By: {{ $memo->created_by_name ?: '________________' }}</div><div>Completed By: {{ $memo->completed_by_name ?: '________________' }}</div></section>
        <div class="footer">Generated from {{ $memo->zret_number }} · Page 1 of 1</div>
    </main>
</body>
</html>
