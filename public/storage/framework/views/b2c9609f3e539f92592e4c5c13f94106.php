<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>D.O. <?php echo e($booking->do_number ?? $booking->so_number); ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; font-size: 11px; color: #111; background: #eee; }

        /* ── Print toolbar ── */
        .no-print { background:#1a2235; color:#fff; padding:10px 18px; display:flex; align-items:center; gap:12px; flex-wrap:wrap; }
        .no-print button { padding:7px 16px; border:none; border-radius:5px; font-weight:700; cursor:pointer; font-size:12px; font-family:inherit; }

        /* ── Page wrapper ── */
        .page {
            width:210mm;
            max-width:100%;
            margin:0 auto;
            padding:14mm 18mm;
            background:#fff;
        }

        /* ── Company header ── */
        .co-name    { font-size:17px; font-weight:900; text-align:center; letter-spacing:.5px; }
        .co-address { font-size:10px; text-align:center; line-height:1.6; color:#333; }
        .co-tin      { font-size:10px; text-align:center; color:#333; }

        .doc-type   { font-size:13px; font-weight:800; }
        .doc-number { font-size:15px; font-weight:900; }
        .doc-tcod   { font-size:13px; font-weight:700; letter-spacing:1px; }

        hr { border:none; border-top:1px solid #111; margin:5px 0; }

        .label   { font-size:10px; color:#555; }
        .val-lg  { font-size:12px; font-weight:700; text-transform:uppercase; }
        .val-sm  { font-size:11px; text-transform:uppercase; }

        /* ── Items table ──
           thead/tfoot with display:table-header-group / table-footer-group
           are what make browsers repeat the header on every printed page
           WITHOUT re-printing a duplicate grand-total block each time. */
        table { width:100%; border-collapse:collapse; table-layout:fixed; }

        thead { display: table-header-group; }
        tbody { display: table-row-group; }

        thead th {
            font-size:10px; font-weight:700; text-transform:uppercase;
            border-top:2px solid #111; border-bottom:2px solid #111;
            padding:4px 6px; text-align:left; letter-spacing:.4px;
            background:#fff;
        }
        thead th.right { text-align:right; }

        tbody td {
            padding:4px 6px; font-size:11px; vertical-align:top;
            border-bottom:1px solid #eee; word-wrap:break-word; overflow-wrap:break-word;
        }
        tbody td.right { text-align:right; white-space:nowrap; }
        tbody tr { page-break-inside: avoid; }

        /* Running subtotal shown once per printed page, not the grand total */
        .page-subtotal-row td {
            border-top:1px solid #999;
            font-size:10px;
            font-style:italic;
            color:#555;
            padding-top:3px;
        }

        /* Grand total appears exactly once, after the very last row */
        .grand-total-row td {
            border-top:2px solid #111;
            padding:6px;
            font-weight:900;
            font-size:13px;
        }

        .remarks { margin-top:16px; font-size:11px; line-height:1.8; }

        .sig-table { width:100%; margin-top:24px; }
        .sig-table td { width:33%; vertical-align:bottom; font-size:10px; padding:0 6px; }
        .sig-name  { font-size:12px; font-weight:800; text-transform:uppercase; border-top:1px solid #111; padding-top:3px; margin-top:30px; }
        .sig-label { font-size:10px; color:#555; }

        .copy-dist { font-size:9px; color:#555; margin-top:10px; }

        /* ── Responsive (screen preview on phones/tablets) ── */
        @media screen and (max-width: 900px) {
            .page { width:100%; padding:6mm 4mm; font-size:10px; }
            .co-name { font-size:15px; }
            .doc-number { font-size:13px; }
            table { table-layout:auto; }
            thead th, tbody td { padding:4px 3px; font-size:9.5px; }
            thead th:nth-child(4), tbody td:nth-child(4) { display:none; } /* hide SKU col on narrow screens */
            .sig-table td { font-size:9px; }
        }

        @media screen and (max-width: 480px) {
            .page { padding:4mm 3mm; }
            thead th:nth-child(2), tbody td:nth-child(2) { display:none; } /* hide UOM col on very narrow screens */
        }

        @media print {
            body { background:#fff; padding:0; }
            .no-print { display:none !important; }
            .page { padding:10mm 14mm; width:auto; }
            thead { display: table-header-group; }
            tfoot { display: table-row-group; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>

    
    <div class="no-print">
        <button onclick="window.print()" style="background:#F59E0B;color:#111;">🖨 Print</button>
        <button onclick="window.close()" style="background:rgba(255,255,255,.15);color:#fff;">✕ Close</button>
        <span style="font-size:12px;color:#94A3B8;margin-left:4px;">
            DR: <?php echo e($booking->so_number); ?>

            &nbsp;|&nbsp; DO: <?php echo e($booking->do_number ?? '—'); ?>

        </span>
        <span style="font-size:11px;color:#6B7280;margin-left:auto;">DO: <?php echo e($booking->do_number ?? '—'); ?></span>
    </div>

    <?php
        $cust       = $booking->customer;
        $custName   = $booking->sold_to_name ?? $booking->sold_to ?? '—';
        $custAddr   = $cust?->address ?? $booking->ship_to ?? '';
        $items      = $booking->items;
        $totalQty   = $items->sum('quantity');
        $grandTotal = $items->sum('total_amount');
        $preparedBy = $booking->creator?->name ?? '';
    ?>

    <div class="page">

        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:4px;flex-wrap:wrap;">
            <div style="flex:1;min-width:220px;">
                <div class="co-name">CO BAN KIAT HARDWARE, INC.</div>
                <div class="co-address">
                    ACBK BLDG. 495 QUINTIN PAREDES ST, BARANGAY 289 ZONE 27 1006<br>
                    BINONDO NCR, CITY OF MANILA, FIRST DISTRICT PHILIPPINES<br>
                    Tel. Nos.: 8243-1931 TO 33 &nbsp; Fax No.: 8243-5265
                </div>
                <div class="co-tin">VAT REG. TIN : 000326-536-00000</div>
            </div>
            <div style="text-align:right;min-width:180px;padding-left:12px;">
                <div class="doc-type">DELIVERY ORDER</div>
                <div class="doc-number">D.O. No. <?php echo e($booking->do_number ?? $booking->so_number); ?></div>
                <div class="doc-tcod">TCOD&nbsp;&nbsp;&nbsp;</div>
            </div>
        </div>

        <hr>

        <div style="display:flex;justify-content:space-between;align-items:flex-end;margin:6px 0 10px;flex-wrap:wrap;gap:8px;">
            <div style="flex:1;min-width:200px;">
                <span class="label">Deliver To: &nbsp;</span>
                <span class="val-lg"><?php echo e($custName); ?></span><br>
                <span class="label">Address: &nbsp;</span>
                <span class="val-sm"><?php echo e(strtoupper($custAddr)); ?></span>
            </div>
            <div style="text-align:right;min-width:160px;">
                <div style="font-size:11px;">Date: &nbsp; <strong><?php echo e($booking->created_at->format('m/d/Y')); ?></strong></div>
                <div style="font-size:11px;margin-top:4px;">Ref. Inv. No.: &nbsp; <?php echo e($booking->customer_reference ?? ''); ?></div>
            </div>
        </div>

        
        <table>
            <thead>
                <tr>
                    <th style="width:9%;">QUANTITY</th>
                    <th style="width:8%;">UOM</th>
                    <th style="width:18%;">ITEM CODE</th>
                    <th style="width:10%;">SKU</th>
                    <th>ITEM DESCRIPTION</th>
                    <th class="right" style="width:13%;">UNIT PRICE</th>
                    <th class="right" style="width:14%;">TOTAL AMOUNT</th>
                </tr>
            </thead>
            <tbody>
                <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td style="font-weight:700;"><?php echo e(number_format($item->quantity, 0)); ?></td>
                    <td><?php echo e(strtoupper($item->unit_of_measure)); ?></td>
                    <td style="font-size:10px;font-weight:700;">
                        <?php echo e($item->material_code); ?><br>
                        <span style="font-weight:400;color:#555;"><?php echo e($item->brand ?? ''); ?></span>
                    </td>
                    <td style="font-size:10px;color:#555;"></td>
                    <td style="font-weight:600;"><?php echo e(strtoupper($item->material_description)); ?></td>
                    <td class="right"><?php echo e(number_format($item->unit_price, 2)); ?></td>
                    <td class="right"><?php echo e(number_format($item->total_amount, 2)); ?></td>
                </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                
                <tr class="grand-total-row">
                    <td><?php echo e(number_format($totalQty, 0)); ?></td>
                    <td colspan="5"></td>
                    <td class="right"><?php echo e(number_format($grandTotal, 2)); ?></td>
                </tr>
            </tbody>
        </table>

        <div class="remarks">
            <strong>Remarks:</strong><br>
            <?php if($booking->notes): ?>
            * <?php echo e($booking->notes); ?>

            <?php endif; ?>
            <?php if($booking->customer_reference): ?>
            * CUST PO: <?php echo e($booking->customer_reference); ?>

            <?php endif; ?>
            <?php if(!$booking->notes && !$booking->customer_reference): ?>
            &nbsp;
            <?php endif; ?>
        </div>

        <table class="sig-table" style="margin-top:28px;">
            <tr>
                <td style="width:28%;">
                    <div class="sig-name"><?php echo e(strtoupper($preparedBy)); ?></div>
                    <div class="sig-label">Signature Over Printed Name</div>
                </td>
                <td style="width:28%;">
                    <div style="margin-top:30px;border-top:1px solid #111;padding-top:3px;">&nbsp;</div>
                    <div class="sig-label">Released by: Signature Over Printed Name</div>
                </td>
                <td style="width:44%;">
                    <div style="font-size:11px;">Received the above articles in good order and condition.</div>
                    <div style="font-size:11px;margin-top:2px;">By:</div>
                    <div style="margin-top:22px;border-top:1px solid #111;padding-top:3px;display:flex;justify-content:space-between;">
                        <span class="sig-label">Signature Over Printed Name</span>
                        <span class="sig-label">Date</span>
                    </div>
                </td>
            </tr>
        </table>

        <div class="copy-dist">
            COPY DISTRIBUTION: &nbsp; 1. CUSTOMER (COD) WHITE &nbsp; 2. ACCOUNTING - GREEN &nbsp; 3. CUSTOMER (TERMS) - PINK &nbsp; 4. RDU - YELLOW
        </div>

    </div>

</body>
</html><?php /**PATH C:\Users\joshua.rolloque\Downloads\STAR_SYSTEM_updated_delivery\resources\views/booking/print-dr.blade.php ENDPATH**/ ?>