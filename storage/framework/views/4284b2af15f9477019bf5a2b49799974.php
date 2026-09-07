<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>SO <?php echo e($document->booking?->do_number ?? $document->document_number); ?></title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0;}
        body{font-family:Arial,sans-serif;font-size:11px;color:#111;background:#fff;}
        .no-print{background:#1a2235;color:#fff;padding:10px 18px;display:flex;align-items:center;gap:12px;}
        .no-print button{padding:7px 16px;border:none;border-radius:5px;font-weight:700;cursor:pointer;font-size:12px;font-family:inherit;}
        .page{width:210mm;max-width:100%;margin:0 auto;padding:12mm 16mm;}
        .co-name{font-size:16px;font-weight:900;text-align:center;letter-spacing:.3px;}
        .co-addr{font-size:10px;text-align:center;color:#333;line-height:1.5;}
        hr{border:none;border-top:1px solid #111;margin:5px 0;}
        .meta-grid{display:grid;grid-template-columns:1fr 1fr;gap:2px 20px;margin:10px 0;}
        .meta-grid .row{display:flex;gap:6px;font-size:11px;line-height:1.7;}
        .meta-grid .lbl{color:#444;min-width:130px;}
        .meta-grid .val{font-weight:700;}
        .section-title{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#555;margin:12px 0 4px;}
        table{width:100%;border-collapse:collapse;}
        thead th{font-size:10px;font-weight:700;text-transform:uppercase;border-top:2px solid #111;border-bottom:2px solid #111;padding:4px 6px;text-align:left;letter-spacing:.3px;}
        thead th.right{text-align:right;}
        tbody td{padding:4px 6px;font-size:11px;border-bottom:1px solid #eee;vertical-align:top;}
        tbody td.right{text-align:right;}
        tfoot td{padding:4px 6px;font-size:11px;border-top:2px solid #111;}
        tfoot td.right{text-align:right;font-weight:800;font-size:13px;}
        .grand-total-row{display:flex;justify-content:flex-end;margin-top:4px;}
        .grand-total-box{border-top:2px solid #111;padding-top:4px;font-size:14px;font-weight:900;min-width:140px;text-align:right;}
        .sig-table{width:100%;margin-top:28px;}
        .sig-table td{width:33%;vertical-align:bottom;font-size:10px;padding:0 6px;}
        .sig-name{font-size:12px;font-weight:800;text-transform:uppercase;border-top:1px solid #111;padding-top:3px;margin-top:30px;}
        .sig-label{font-size:10px;color:#555;}
        @media print{body{padding:0;}.no-print{display:none!important;}.page{padding:8mm 12mm;}}
    </style>
</head>
<body>

<div class="no-print">
    <button onclick="window.print()" style="background:#F59E0B;color:#111;">🖨 Print</button>
    <button onclick="window.close()" style="background:rgba(255,255,255,.15);color:#fff;">✕ Close</button>
    <span style="font-size:12px;color:#94A3B8;margin-left:4px;">SO: <?php echo e($document->booking?->do_number ?? '—'); ?></span>
</div>

<?php
    $booking  = $document->booking;
    $items    = $booking?->items ?? collect();
    $totalQty = $items->sum('quantity');
    $grandTotal = $items->sum('total_amount');
    $preparedBy = $document->generator?->name ?? '';
    $custName = $booking?->sold_to_name ?? $booking?->sold_to ?? '—';
    $pillarLabel = $booking?->pillar === 'gentrade_20' ? 'Gentrade' : 'New Market';
    $pillarCode  = $booking?->pillar === 'gentrade_20' ? '20' : '70';
?>

<div class="page">

    
    <div class="co-name">Co Ban Kiat Hardware</div>
    <div class="co-addr">
        231 Juan Luna St. Binondo<br>
        Manila, Philippines<br>
        Tel. Nos.: 8243-1931 TO 33
    </div>

    <hr style="margin:8px 0 6px;">

    
    <div class="meta-grid">
        <div>
            <div class="row"><span class="lbl">Sales Order No.:</span><span class="val"><?php echo e($booking?->do_number ?? '—'); ?></span></div>
            <div class="row"><span class="lbl">Creation Date:</span><span class="val"><?php echo e($document->created_at->format('m/d/Y')); ?></span></div>
            <div class="row"><span class="lbl">Created By:</span><span class="val"><?php echo e(strtoupper($preparedBy)); ?></span></div>
            <div class="row"><span class="lbl">Customer Name:</span><span class="val"><?php echo e(strtoupper($custName)); ?></span></div>
            <div class="row"><span class="lbl">Ship to Name:</span><span class="val"><?php echo e(strtoupper($custName)); ?></span></div>
            <div class="row"><span class="lbl">Order Block/s:</span><span class="val"></span></div>
        </div>
        <div>
            <div class="row"><span class="lbl">Sales Organization:</span><span class="val">Co Ban Kiat Hardware <?php echo e($pillarLabel); ?></span></div>
            <div class="row"><span class="lbl">Pillar:</span><span class="val"></span></div>
            <div class="row"><span class="lbl">Agent:</span><span class="val"><?php echo e(strtoupper($preparedBy)); ?></span></div>
            <div class="row"><span class="lbl">Ship to Address:</span><span class="val"><?php echo e(strtoupper($booking?->ship_to ?? '')); ?></span></div>
            <div class="row"><span class="lbl">Customer Payment Terms:</span><span class="val">Payable in 120 days</span></div>
        </div>
    </div>

    <hr>

    
    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin:8px 0;font-size:11px;">
        <div>
            <div class="row"><span class="lbl">Credit Limit Amount:</span><span class="val">—</span></div>
            <div class="row"><span class="lbl">Credit Exceeded Amount:</span><span class="val">—</span></div>
            <div class="row"><span class="lbl">Invoice Amount Overdue:</span><span class="val">—</span></div>
        </div>
        <div style="text-align:right;">
            <div class="row" style="justify-content:flex-end;"><span class="lbl" style="min-width:0;margin-right:6px;">SO Payment Terms:</span><span class="val">Payable in 120 days</span></div>
            <div class="row" style="justify-content:flex-end;"><span class="lbl" style="min-width:0;margin-right:6px;">Current Outstanding Balance:</span><span class="val">—</span></div>
            <div class="row" style="justify-content:flex-end;"><span class="lbl" style="min-width:0;margin-right:6px;">Days Overdue:</span><span class="val"></span></div>
        </div>
    </div>

    <hr>

    
    <table>
        <thead>
            <tr>
                <th style="width:90px;">SKU No.</th>
                <th>Item Description</th>
                <th style="width:44px;">SLOC</th>
                <th style="width:50px;">QTY</th>
                <th style="width:40px;">UOM</th>
                <th class="right" style="width:80px;">Unit Price</th>
                <th class="right" style="width:60px;">DISC</th>
                <th class="right" style="width:70px;">DISC. Amount</th>
                <th class="right" style="width:70px;">Net Amount</th>
                <th class="right" style="width:80px;">Total Amount</th>
            </tr>
        </thead>
        <tbody>
            <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php
                $discAmt = isset($item->discount_percent) ? ($item->unit_price * $item->quantity * $item->discount_percent / 100) : 0;
                $netAmt  = $item->total_amount ?? ($item->unit_price * $item->quantity - $discAmt);
            ?>
            <tr>
                <td style="font-weight:700;font-size:10px;"><?php echo e($item->material_code); ?></td>
                <td style="font-weight:600;">
                    <?php echo e(strtoupper($item->material_description)); ?><br>
                    <?php if($item->brand ?? ''): ?><span style="font-size:10px;color:#555;"><?php echo e($item->brand); ?></span><?php endif; ?>
                </td>
                <td><?php echo e($booking?->storage_location ?? 'PW01'); ?></td>
                <td><?php echo e(number_format($item->quantity, 3)); ?></td>
                <td><?php echo e(strtoupper($item->unit_of_measure)); ?></td>
                <td class="right"><?php echo e(number_format($item->unit_price, 2)); ?></td>
                <td class="right"><?php echo e(isset($item->discount_percent) ? number_format($item->discount_percent,2).'%' : '—'); ?></td>
                <td class="right"><?php echo e(number_format($discAmt, 2)); ?></td>
                <td class="right"><?php echo e(number_format($item->net_price ?? ($item->unit_price - ($item->unit_price * ($item->discount_percent ?? 0) / 100)), 2)); ?></td>
                <td class="right" style="font-weight:700;"><?php echo e(number_format($netAmt, 2)); ?></td>
            </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="9" style="text-align:right;font-weight:700;border-top:2px solid #111;">Grand Total:</td>
                <td class="right"><?php echo e(number_format($grandTotal, 2)); ?></td>
            </tr>
        </tfoot>
    </table>

</div>

</body>
</html>
<?php /**PATH C:\xampp\htdocs\STAR_SYSTEM_updated_delivery\resources\views\document\print.blade.php ENDPATH**/ ?>