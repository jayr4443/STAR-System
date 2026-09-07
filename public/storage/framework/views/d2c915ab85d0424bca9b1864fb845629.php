<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GRS <?php echo e($grsRecord->grs_number); ?></title>
    <style>
        @page { size: Letter landscape; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; font-weight: 600; }
        body { background: #e5e7eb; color: #000; }
        .print-toolbar { display: flex; align-items: center; gap: 10px; padding: 10px 18px; background: #172033; color: #fff; }
        .print-toolbar button { border: 0; border-radius: 4px; padding: 7px 15px; font: 700 12px Arial, sans-serif; cursor: pointer; }
        .print-button { background: #f59e0b; color: #111; }
        .close-button { background: #334155; color: #fff; }
        .toolbar-reference { margin-left: 2px; color: #cbd5e1; font-size: 12px; font-weight: 600; }
        .sheet { width: 279.4mm; min-height: 215.9mm; margin: 0 auto 8mm; padding: 11mm 12mm 7mm; border: 1px solid #000; background: #fff; display: flex; flex-direction: column; }
        .company { text-align: center; line-height: 1; }
        .company-name { font: 700 21px/1 "Times New Roman", Times, serif; }
        .company-address, .company-country, .company-phone { font-size: 12px; line-height: 1.05; }
        .document-title { margin: 22px 0 20px; text-align: center; font-size: 17px; font-weight: 800; }
        .info { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 12px; }
        .info td { padding: 1px 0; vertical-align: bottom; }
        .info .label-left { width: 22%; padding-right: 6px; }
        .info .value-left { width: 44%; padding-right: 6px; border-bottom: 1px solid #000; }
        .info .label-right { width: 12%; padding-left: 2px; }
        .info .value-right { width: 22%; border-bottom: 1px solid #000; }
        .items { width: 100%; margin-top: 11px; border-collapse: collapse; table-layout: fixed; }
        .items thead th { padding: 3px 4px; border: 1px solid #000; font-size: 11px; text-align: center; }
        .items tbody td { padding: 7px 5px 2px; border: 0; font-size: 11px; vertical-align: top; }
        .items .number { width: 6%; text-align: center; }
        .items .quantity { width: 9%; text-align: center; }
        .items .unit { width: 9%; text-align: center; }
        .items .code { width: 18%; }
        .items .description { width: 38%; }
        .items .remarks { width: 20%; }
        .body-space { flex: 1 1 auto; min-height: 68mm; }
        .remarks-box { min-height: 23px; padding: 3px 4px; border: 1px solid #000; font-size: 10px; }
        .remarks-box strong { margin-right: 8px; }
        .signatures { display: grid; grid-template-columns: 1fr 1fr; column-gap: 30%; margin-top: 3px; }
        .signature-title { min-height: 35px; font-size: 12px; font-weight: 700; }
        .signature-title.received { font-style: italic; line-height: 1.05; }
        .signature-line { width: 78%; margin: 10px auto 0; border-top: 1px solid #000; text-align: center; }
        .signature-name { min-height: 12px; margin-top: -15px; text-align: center; font-size: 10px; text-transform: uppercase; }
        .signature-label { padding-top: 2px; font-size: 10px; }
        .signature-date { width: 68%; margin: 1px auto 0; font-size: 10px; }
        .signature-date span { display: inline-block; width: 68%; border-bottom: 1px solid #000; }
        .page-number { margin-top: 5px; text-align: center; font-size: 10px; }
        @media screen and (max-width: 1100px) {
            .sheet { width: calc(100% - 24px); min-height: auto; }
        }
        @media print {
            body { background: #fff; }
            .print-toolbar { display: none !important; }
            .sheet { width: 279.4mm; height: 215.9mm; min-height: 215.9mm; margin: 0; overflow: hidden; border: 1px solid #000; }
        }
    </style>
</head>
<body>
    <div class="print-toolbar">
        <button type="button" class="print-button" onclick="window.print()">Print</button>
        <button type="button" class="close-button" onclick="window.close()">Close</button>
        <span class="toolbar-reference">GRS: <?php echo e($grsRecord->grs_number); ?></span>
    </div>

    <main class="sheet">
        <header class="company">
            <div class="company-name">CO BAN KIAT HARDWARE, INC.</div>
            <div class="company-address">231 Juan Luna St. Binondo</div>
            <div class="company-country">Manila, Philippines</div>
            <div class="company-phone">Tel. Nos:</div>
        </header>

        <div class="document-title">GOODS RETURNED SLIP</div>

        <table class="info">
            <tr>
                <td class="label-left">Returned from :</td>
                <td class="value-left"><?php echo e($grsRecord->returned_from); ?></td>
                <td class="label-right">GRS No. :</td>
                <td class="value-right"><?php echo e($grsRecord->grs_number); ?></td>
            </tr>
            <tr>
                <td class="label-left">Address :</td>
                <td class="value-left"><?php echo e(strtoupper($grsRecord->customer_address ?: '')); ?></td>
                <td class="label-right">Date :</td>
                <td class="value-right"><?php echo e($grsRecord->formatted_received_date); ?></td>
            </tr>
            <tr>
                <td class="label-left">Reference Invoice No. :</td>
                <td class="value-left"><?php echo e($grsRecord->reference_invoice_number); ?></td>
                <td class="label-right">Encoded by :</td>
                <td class="value-right"><?php echo e(strtoupper($grsRecord->encoded_by_name ?: '')); ?></td>
            </tr>
            <tr>
                <td class="label-left">Reference Invoice Date :</td>
                <td class="value-left"><?php echo e($grsRecord->reference_invoice_date); ?></td>
                <td class="label-right">Salesman :</td>
                <td class="value-right"><?php echo e(strtoupper($grsRecord->sales_agent_name ?: '')); ?></td>
            </tr>
        </table>

        <table class="items">
            <thead>
                <tr>
                    <th class="number">No.</th>
                    <th class="quantity">Quantity</th>
                    <th class="unit">Unit</th>
                    <th class="code">Item Code</th>
                    <th class="description">Description</th>
                    <th class="remarks">Remarks</th>
                </tr>
            </thead>
            <tbody>
                <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td class="number"><?php echo e($loop->iteration); ?></td>
                        <td class="quantity"><?php echo e(rtrim(rtrim(number_format((float) $item->received_quantity, 3, '.', ''), '0'), '.')); ?></td>
                        <td class="unit"><?php echo e(strtoupper($item->unit_of_measure ?: 'PC')); ?></td>
                        <td class="code"><?php echo e(strtoupper($item->material_code)); ?></td>
                        <td class="description"><?php echo e(strtoupper($item->material_description)); ?></td>
                        <td class="remarks"><?php echo e(strtoupper($item->remarks ?: $item->poa_item_remarks ?: $grsRecord->return_reason ?: $grsRecord->pull_out_reason_code ?: '')); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>

        <div class="body-space"></div>

        <div class="remarks-box"><strong>REMARKS :</strong><?php echo e(strtoupper($grsRecord->remarks ?: '')); ?></div>

        <div class="signatures">
            <section>
                <div class="signature-title">Approved by:</div>
                <div class="signature-name"><?php echo e(strtoupper($grsRecord->approved_by_name ?: '')); ?></div>
                <div class="signature-line"><div class="signature-label">Signature Over Printed Name</div></div>
            </section>
            <section>
                <div class="signature-title received">Received the above articles in good order<br>and condition by:</div>
                <div class="signature-name"><?php echo e(strtoupper($grsRecord->received_by ?: '')); ?></div>
                <div class="signature-line"><div class="signature-label">Signature Over Printed Name</div></div>
                <div class="signature-date">Date: <span><?php echo e($grsRecord->formatted_received_date); ?></span></div>
            </section>
        </div>

        <div class="page-number">Page 1 of 1</div>
    </main>
</body>
</html>
<?php /**PATH C:\xampp8.2\htdocs\star_dr\CBK-STAR\resources\views/grs/print.blade.php ENDPATH**/ ?>