<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>POA <?php echo e($poaRecord->poa_number); ?></title>
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body { background: #e5e7eb; color: #000; font-family: Arial, Helvetica, sans-serif; font-size: 10px; }
        .print-toolbar { display: flex; align-items: center; gap: 10px; padding: 10px 18px; background: #172033; color: #fff; }
        .print-toolbar button { border: 0; border-radius: 4px; padding: 7px 15px; font: 700 12px Arial, sans-serif; cursor: pointer; }
        .print-button { background: #f59e0b; color: #111; }
        .close-button { background: #334155; color: #fff; }
        .sheet { position: relative; width: 210mm; min-height: 297mm; margin: 0 auto 8mm; padding: 7mm 6.5mm 8mm; background: #fff; }
        .page-two { break-before: page; page-break-before: always; }
        .document-header { text-align: center; line-height: 1.03; margin-bottom: 5mm; }
        .company-name { font-family: "Times New Roman", Times, serif; font-size: 18px; font-weight: 700; }
        .company-address, .company-phone { font-size: 10px; font-weight: 700; }
        .document-title { margin-top: 2px; font-size: 14px; font-weight: 700; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 3mm; table-layout: fixed; }
        .meta td { height: 15px; padding: 0 2px; vertical-align: bottom; font-size: 10px; }
        .meta .meta-label { width: 17%; padding-left: 0; font-weight: 700; white-space: nowrap; }
        .meta .meta-value { border-bottom: 1px solid #000; font-weight: 700; text-transform: uppercase; }
        .meta .poa-label { width: 10%; border-bottom: 1px solid #000; text-align: right; font-weight: 700; white-space: nowrap; }
        .meta .poa-value { width: 20%; border-bottom: 1px solid #000; font-weight: 700; }
        .items { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .items th { padding: 2px 3px; border: 1px solid #000; font-size: 9px; font-weight: 700; text-align: center; white-space: nowrap; }
        .items td { padding: 3px; border: 0; font-size: 9px; font-weight: 700; vertical-align: top; }
        .items .number { text-align: center; }
        .items .amount { text-align: right; }
        .items .description { text-align: center; }
        .reason-row td { padding-top: 0; padding-bottom: 1px; }
        .reason-label { display: inline-block; min-width: 73px; text-align: right; margin-right: 6px; }
        .total-row td { border-top: 1px solid #000; padding-top: 2px; font-size: 10px; }
        .total-label { text-align: right; }
        .note { margin-top: 1mm; font-size: 9px; font-weight: 700; line-height: 1.08; }
        .authorization { margin-top: 2.5mm; font-size: 10px; font-weight: 700; }
        .personnel-grid, .trucker-grid { display: grid; grid-template-columns: 1fr 1fr; column-gap: 16px; margin-top: 2mm; }
        .personnel-column, .trucker-column { display: grid; gap: 1px; }
        .authorized-row { display: grid; grid-template-columns: minmax(0, 1fr) 50px; align-items: end; gap: 6px; min-height: 14px; font-size: 9px; font-weight: 700; }
        .signature-mark { display: block; height: 10px; border-bottom: 1px solid #000; }
        .trucker-section { margin-top: 3mm; }
        .page-two .document-header { margin-bottom: 4mm; }
        .page-two .meta { margin-bottom: 3mm; }
        .approval-grid { display: grid; grid-template-columns: 1.15fr 1fr 1fr; column-gap: 32px; row-gap: 12px; margin-top: 2mm; font-size: 9px; font-weight: 700; }
        .approval { min-height: 43px; }
        .approval-title { margin-bottom: 20px; }
        .approval-name { min-height: 11px; }
        .approval-role { min-height: 11px; }
        .approval.checked { grid-column: 2 / 4; }
        .page-number { position: absolute; right: 7mm; bottom: 5mm; font-size: 8px; font-weight: 700; }
        @page { size: A4 portrait; margin: 0; }
        @media print {
            body { background: #fff; }
            .print-toolbar { display: none !important; }
            .sheet { width: 210mm; height: 297mm; min-height: 297mm; margin: 0; overflow: hidden; }
            .page-two { break-before: page; page-break-before: always; }
        }
    </style>
</head>
<body>
    <div class="print-toolbar">
        <button class="print-button" onclick="window.print()">Print</button>
        <button class="close-button" onclick="window.close()">Close</button>
        <span>POA: <?php echo e($poaRecord->poa_number); ?></span>
    </div>

    <?php
        $date = $poaRecord->created_at
            ? \Illuminate\Support\Carbon::parse($poaRecord->created_at)->format('m.d.Y')
            : now()->format('m.d.Y');
        $consignee = strtoupper($poaRecord->ship_to_name ?: $poaRecord->sold_to_name ?: 'N/A');
        $branch = strtoupper($poaRecord->sold_to_name ?: $consignee);
        $reason = strtoupper($poaRecord->pull_out_reason_description ?: $poaRecord->pull_out_reason_code ?: '');
        $totalQty = $items->sum('quantity');
        $totalAmount = $items->sum(fn ($item) => (float) ($item->total_amount ?? ((float) $item->quantity * (float) ($item->unit_price ?? 0))));
        $personnelLeft = [
            'AUSTRIA, CRISANTO P.', 'BENJIE LANSANG', 'BURGOS, ALEJANDRO R.', 'CALDITO, WALTER R.',
            'CASTRO, QUERUBE M.', 'CHRISTOPHER MALUNES', 'DE LEON, PAOLO', 'ESMENIO, SULPECIO V.',
            'IDAGO SHERWIN', 'JIMENEZ, MARK KHEN', 'LAZARO ALDRIN', 'LOPEZ, EDWIN B.', 'MAPA, AUGUST',
            'PATRICIO, RUEL', 'RYAN REYNALDO', 'SEPTIMO BERNYL', 'TAGUINIS, REY', 'CADAVA, AGAR',
            'GARCIA, RYAN CHRISTOPHER', 'MUTUC, JOVIT GLENN R.'
        ];
        $personnelRight = [
            'BABON, ROGELIO', 'BULOSAN, JUN', 'CAHILIG, DARWIN L.', 'CALIXTRO MANUEL JR',
            'CELESTIAL, FERDINAND', 'CORDOVA, REY', 'ELVIN HIPOLITO', 'FERNANDEZ, JAYVEE E.',
            'JAYSON CRUZ', 'JONATHAN U. TORRES', 'LLOREN, HUBERT G.', 'MAGCAYAN MARK BRYAN',
            'PANCHO, DAVID JORGE', 'RAMONCITO S ORA', 'SANTOS, RENATO O.', 'SERNADILLA, ERWIN F.',
            'BANTOG ARIEL', 'FACUNDO, ROBERTO', 'JOSE ELACION', 'VILLADOLID, DERRICK'
        ];
        $truckersLeft = ['100 POINTS FREIGHT CORP', 'ENZORON TRUCKING SERVICES', 'MJ & DAN CARGO DELIVERY SERVICES'];
        $truckersRight = ['AGCAOILI LOGISTICS AND FREIGHT SERVICES', 'G12 FORWARDING SERVICES', '--'];
    ?>

    <?php
        $renderHeader = function () {
            echo '<div class="document-header">';
            echo '<div class="company-name">CO BAN KIAT HARDWARE, INC.</div>';
            echo '<div class="company-address">555 Quintin Avenue, Tambo<br>Philippines</div>';
            echo '<div class="company-phone">Tel. Nos: 2432730 TO 33</div>';
            echo '<div class="document-title">PULLOUT AUTHORIZATION</div>';
            echo '</div>';
        };
    ?>

    <section class="sheet page-one">
        <?php echo $renderHeader(); ?>


        <table class="meta">
            <tr><td class="meta-label">Date :</td><td class="meta-value" colspan="3"><?php echo e($date); ?></td></tr>
            <tr><td class="meta-label">Consignee :</td><td class="meta-value" colspan="3"><?php echo e($consignee); ?></td></tr>
            <tr><td class="meta-label">Branch :</td><td class="meta-value" colspan="3"><?php echo e($branch); ?></td></tr>
            <tr>
                <td class="meta-label">Tel No. / Fax No. :</td><td class="meta-value"></td>
                <td class="poa-label">POA No. :</td><td class="poa-value"><?php echo e($poaRecord->poa_number); ?></td>
            </tr>
            <tr><td class="meta-label">Order Reason :</td><td class="meta-value" colspan="3"><?php echo e($reason); ?></td></tr>
        </table>

        <table class="items">
            <colgroup>
                <col style="width:5%"><col style="width:11%"><col style="width:14%"><col style="width:25%">
                <col style="width:11%"><col style="width:7%"><col style="width:7%"><col style="width:10%"><col style="width:10%">
            </colgroup>
            <thead>
                <tr>
                    <th>No.</th><th>SKU No.</th><th>Item Code</th><th>Item Description</th><th>Dep/SubCl/</th>
                    <th>UoM</th><th>Qty</th><th>Unit Price</th><th>Total Price</th>
                </tr>
            </thead>
            <tbody>
                <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $unitPrice = (float) ($item->unit_price ?? 0);
                        $lineTotal = (float) ($item->total_amount ?? ((float) $item->quantity * $unitPrice));
                    ?>
                    <tr>
                        <td class="number"><?php echo e($index + 1); ?></td>
                        <td></td>
                        <td class="number"><?php echo e($item->material_code); ?></td>
                        <td class="description"><?php echo e(strtoupper($item->material_description)); ?></td>
                        <td class="number"><?php echo e(strtoupper($item->category ?? 'N/A')); ?></td>
                        <td class="number"><?php echo e(strtoupper($item->unit_of_measure)); ?></td>
                        <td class="number"><?php echo e(number_format($item->quantity, 0)); ?></td>
                        <td class="amount"><?php echo e(number_format($unitPrice, 2, '.', '')); ?></td>
                        <td class="amount"><?php echo e(number_format($lineTotal, 2, '.', '')); ?></td>
                    </tr>
                    <tr class="reason-row"><td colspan="9"><span class="reason-label">Initial Reason :</span><?php echo e($reason); ?></td></tr>
                    <tr class="reason-row"><td colspan="9"><span class="reason-label">Actual Reason :</span><?php echo e($reason); ?></td></tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <tr class="total-row">
                    <td colspan="6" class="total-label">TOTAL</td>
                    <td class="number"><?php echo e(number_format($totalQty, 0)); ?></td><td></td>
                    <td class="amount"><?php echo e(number_format($totalAmount, 2, '.', '')); ?></td>
                </tr>
            </tbody>
        </table>

        <div class="note">Note: Checking of items (actual vs. POA) shall be the responsibility of the Store Consignor Demo Personnel and store's<br>RDU personnel-in-charge.</div>

        <div class="authorization">The following personnel are authorized to pull-out the above item(s):</div>
        <div class="personnel-grid">
            <div class="personnel-column">
                <?php $__currentLoopData = $personnelLeft; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $name): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div class="authorized-row"><span><?php echo e($name); ?></span><span class="signature-mark"></span></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
            <div class="personnel-column">
                <?php $__currentLoopData = $personnelRight; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $name): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div class="authorized-row"><span><?php echo e($name); ?></span><span class="signature-mark"></span></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>

        <div class="authorization trucker-section">The following trucker are authorized to pull-out the above item(s):</div>
        <div class="trucker-grid">
            <div class="trucker-column">
                <?php $__currentLoopData = $truckersLeft; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $name): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div class="authorized-row"><span><?php echo e($name); ?></span><span class="signature-mark"></span></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
            <div class="trucker-column">
                <?php $__currentLoopData = $truckersRight; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $name): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div class="authorized-row"><span><?php echo e($name); ?></span><span class="signature-mark"></span></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>

        <div class="page-number">Page 1 of 2</div>
    </section>

    <section class="sheet page-two">
        <?php echo $renderHeader(); ?>


        <table class="meta">
            <tr><td class="meta-label">Date :</td><td class="meta-value" colspan="3"><?php echo e($date); ?></td></tr>
            <tr><td class="meta-label">Consignee :</td><td class="meta-value" colspan="3"><?php echo e($consignee); ?></td></tr>
            <tr><td class="meta-label">Branch :</td><td class="meta-value" colspan="3"><?php echo e($branch); ?></td></tr>
            <tr>
                <td class="meta-label">Tel No. / Fax No. :</td><td class="meta-value"></td>
                <td class="poa-label">POA No. :</td><td class="poa-value"><?php echo e($poaRecord->poa_number); ?></td>
            </tr>
            <tr><td class="meta-label">Order Reason :</td><td class="meta-value" colspan="3"><?php echo e($reason); ?></td></tr>
        </table>

        <table class="items">
            <colgroup>
                <col style="width:5%"><col style="width:11%"><col style="width:14%"><col style="width:25%">
                <col style="width:11%"><col style="width:7%"><col style="width:7%"><col style="width:10%"><col style="width:10%">
            </colgroup>
            <thead>
                <tr>
                    <th>No.</th><th>SKU No.</th><th>Item Code</th><th>Item Description</th><th>Dep/SubCl/</th>
                    <th>UoM</th><th>Qty</th><th>Unit Price</th><th>Total Price</th>
                </tr>
            </thead>
        </table>

        <div class="approval-grid">
            <div class="approval">
                <div class="approval-title">Requested by:</div>
                <div class="approval-name">Lizel G. Abraham</div>
                <div class="approval-role">Store Consignor</div>
            </div>
            <div class="approval">
                <div class="approval-title">Endorsed by:</div>
                <div class="approval-name"></div>
                <div class="approval-role">Store Manager</div>
            </div>
            <div class="approval">
                <div class="approval-title">Received by:</div>
                <div class="approval-name"></div>
                <div class="approval-role">SC Representative</div>
            </div>
            <div class="approval">
                <div class="approval-title">Noted by:</div>
                <div class="approval-name"></div>
                <div class="approval-role">Department Manager</div>
            </div>
            <div class="approval checked">
                <div class="approval-title">Checked by:</div>
                <div class="approval-name"></div>
                <div class="approval-role">Consignor WHSE Supervisor/RDU Supervisor</div>
            </div>
        </div>

        <div class="page-number">Page 2 of 2</div>
    </section>
</body>
</html>
<?php /**PATH C:\xampp8.2\htdocs\star_dr\CBK-STAR\resources\views\poa\print.blade.php ENDPATH**/ ?>