<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>D.O. <?php echo e($picklist->do_number ?? $picklist->picklist_number); ?></title>
    <style>
        * { 
            box-sizing: border-box; 
            margin: 0; 
            padding: 0; 
        }
        
        body { 
            font-family: 'Courier New', Courier, monospace;
            font-size: 11px; 
            color: #000; 
            background: #fff; 
            padding: 15px 20px; 
        }

        /* Print toolbar */
        .no-print { 
            margin-bottom: 15px; 
            text-align: center;
        }
        
        .no-print button { 
            padding: 8px 16px; 
            border: none; 
            border-radius: 5px; 
            font-weight: 700; 
            cursor: pointer; 
            font-size: 12px; 
            margin: 0 5px;
        }

        /* Company Header */
        .company-header {
            text-align: center;
            margin-bottom: 15px;
            font-weight: bold;
        }
        
        .company-name {
            font-size: 14px;
            font-weight: 800;
            letter-spacing: 1px;
        }
        
        .company-address {
            font-size: 9px;
            margin: 3px 0;
        }
        
        .company-tel {
            font-size: 9px;
        }
        
        .company-tin {
            font-size: 9px;
            margin-top: 3px;
        }
        
        .doc-title {
            font-size: 16px;
            font-weight: 800;
            text-align: center;
            margin: 10px 0;
            letter-spacing: 2px;
        }

        /* Document Info */
        .doc-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding: 5px 0;
            border-bottom: 1px solid #000;
        }
        
        .doc-number-section {
            font-weight: bold;
        }
        
        .doc-date-section {
            font-weight: bold;
        }

        /* Customer Section */
        .customer-section {
            margin-bottom: 15px;
            padding: 5px 0;
        }
        
        .customer-name {
            font-weight: bold;
            margin-bottom: 3px;
        }
        
        .customer-address {
            margin-bottom: 3px;
        }
        
        .ref-inv {
            margin-top: 5px;
        }

        /* Items Table */
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin: 10px 0;
        }
        
        th {
            padding: 6px 4px;
            text-align: center;
            font-weight: 800;
            font-size: 10px;
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
        }
        
        td { 
            padding: 5px 4px; 
            vertical-align: top; 
            font-size: 10px; 
            border-bottom: 1px solid #ccc;
        }
        
        .col-qty { 
            width: 60px; 
            text-align: center;
        }
        
        .col-uom { 
            width: 50px; 
            text-align: center;
        }
        
        .col-code { 
            width: 100px; 
            text-align: left;
        }
        
        .col-sku { 
            min-width: 180px;
            text-align: left;
        }
        
        .col-price { 
            width: 100px; 
            text-align: right;
            padding-right: 8px;
        }
        
        .col-total { 
            width: 110px; 
            text-align: right;
            font-weight: 700;
            padding-right: 8px;
        }

        /* Total Amount */
        .total-amount-section {
            text-align: right;
            margin-top: 10px;
            padding-top: 5px;
            border-top: 1px solid #000;
        }
        
        .total-amount {
            font-size: 13px;
            font-weight: 800;
        }

        /* Remarks */
        .remarks-section {
            margin-top: 15px;
            padding: 5px 0;
        }
        
        .remarks-title {
            font-weight: 800;
        }

        /* Signature Section */
        .signature-section {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
            gap: 15px;
        }
        
        .signature-item {
            text-align: center;
            flex: 1;
        }
        
        .signature-line {
            margin-top: 25px;
            padding-top: 3px;
            border-top: 1px solid #000;
        }
        
        .signature-label {
            font-size: 9px;
            margin-top: 3px;
        }

        /* Copy Distribution */
        .copy-distribution {
            margin-top: 30px;
            font-size: 8px;
            text-align: center;
            border-top: 1px solid #000;
            padding-top: 8px;
        }
        
        .copy-item {
            display: inline-block;
            margin: 0 10px;
        }

        @media print {
            body { 
                padding: 0; 
                margin: 0;
            }
            .no-print { 
                display: none !important; 
            }
            th, td {
                border-color: #000 !important;
            }
        }
        
        @page {
            size: A4;
            margin: 1cm;
        }
        
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-bold { font-weight: 800; }
        
        .discounted-price {
            color: #dc2626;
        }
        
        .original-price {
            text-decoration: line-through;
            font-size: 9px;
            color: #999;
            display: block;
        }
        
        .grand-total-row td {
            border-top: 1px solid #000;
            padding-top: 8px;
            font-weight: 800;
        }
    </style>
</head>
<body>

    
    <div class="no-print">
        <button onclick="window.print(); return false;" style="background:#F59E0B;color:#111;">
            🖨 Print Delivery Order
        </button>
        <button onclick="window.close();" style="background:#1a2235;color:#fff;">
            Close
        </button>
    </div>

    
    <div class="company-header">
        <div class="company-name">CO BAN KIAT HARDWARE, INC.</div>
        <div class="company-address">ACBK BLDG. 495 QUINTIN PAREDES ST. BARANGAY 289 ZONE 27 1066</div>
        <div class="company-address">BINONDO NCR, CITY OF MANILA, FIRST DISTRICT PHILIPPINES</div>
        <div class="company-tel">Tel. Nos.: 8243-1931 TO 33 Fax No.: 8243-5265</div>
        <div class="company-tin">VAT REG. TIN: 000326-536-00000</div>
    </div>

    <div class="doc-title">DELIVERY ORDER</div>

    
    <?php
        use Illuminate\Support\Facades\DB;
        
        $booking = $picklist->booking;
        
        // LEFT JOIN to get booking items with prices including unit_of_measure
        $itemsWithPrices = DB::table('tbl_picklist_items as pi')
            ->leftJoin('tbl_booking_items as bi', 'pi.booking_item_id', '=', 'bi.id')
            ->where('pi.picklist_id', $picklist->id)
            ->select(
                'pi.id',
                'pi.item_number',
                'pi.material_code',
                'pi.material_description',
                'pi.quantity',
                'bi.unit_of_measure',  // Get UOM from booking_items
                'pi.storage_location',
                'bi.unit_price',
                'bi.net_price',
                'bi.total_amount',
                'bi.discount_zds1',
                'bi.discount_zds2',
                'bi.discount_zds3'
            )
            ->get();
        
        // Calculate grand total from total_amount
        $grandTotal = 0;
        foreach ($itemsWithPrices as $item) {
            $grandTotal += $item->total_amount ?? 0;
        }
    ?>

    <div class="doc-info">
        <div class="doc-number-section">
            D.O. No. <?php echo e($picklist->do_number ?? $picklist->picklist_number); ?><br>
            SO No.: <?php echo e($booking->so_number ?? '—'); ?>

        </div>
        <div class="doc-date-section">
            Page 1 of 1<br>
            Date: <?php echo e($picklist->created_at ? $picklist->created_at->format('m/d/Y') : date('m/d/Y')); ?>

        </div>
    </div>

    
    <div class="customer-section">
        <div class="customer-name"><?php echo e($booking->sold_to_name ?? $booking->sold_to ?? '—'); ?></div>
        <div class="customer-address"><?php echo e($booking->ship_to ?? $booking->customer_address ?? ''); ?></div>
        <div class="ref-inv">Customer PO No.: <?php echo e($booking->customer_reference ?? ''); ?></div>
    </div>

    
    <table>
        <thead>
            <tr>
                <th class="col-qty">QUANTITY</th>
                <th class="col-uom">UOM</th>
                <th class="col-code">ITEM CODE</th>
                <th class="col-sku">SKU / DESCRIPTION</th>
                <th class="col-price">UNIT PRICE</th>
                <th class="col-total">TOTAL AMOUNT</th>
            </tr>
        </thead>
        <tbody>
        <?php $__empty_1 = true; $__currentLoopData = $itemsWithPrices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <?php
                $quantity = $item->quantity;
                $quantityDisplay = number_format($quantity, 0);
                
                // Get UOM from booking_items (will be 'PC')
                $uom = strtoupper($item->unit_of_measure ?? 'PC');
                
                $itemCode = $item->material_code;
                $skuDesc = strtoupper($item->material_description ?? '');
                
                // Get prices
                $unitPrice = $item->unit_price ?? 0;
                $netPrice = $item->net_price ?? $unitPrice;
                $totalAmount = $item->total_amount ?? ($netPrice * $quantity);
                
                // Check for discounts
                $hasDiscount = ($item->discount_zds1 > 0 || $item->discount_zds2 > 0 || $item->discount_zds3 > 0);
                $displayPrice = $hasDiscount ? $netPrice : $unitPrice;
            ?>
            <tr>
                <td class="col-qty"><?php echo e($quantityDisplay); ?></td>
                <td class="col-uom"><?php echo e($uom); ?></td>
                <td class="col-code"><?php echo e($itemCode); ?></td>
                <td class="col-sku">
                    <?php echo e($skuDesc); ?>

                    <?php if($hasDiscount): ?>
                        <span style="font-size: 8px; color: #dc2626;"> (Discounted)</span>
                    <?php endif; ?>
                </td>
                <td class="col-price">
                    <?php if($hasDiscount && $netPrice != $unitPrice && $unitPrice > 0): ?>
                        <span class="original-price">₱<?php echo e(number_format($unitPrice, 2)); ?></span>
                    <?php endif; ?>
                    <span class="<?php if($hasDiscount): ?> discounted-price <?php endif; ?>">₱<?php echo e(number_format($displayPrice, 2)); ?></span>
                </td>
                <td class="col-total">₱<?php echo e(number_format($totalAmount, 2)); ?></td>
            </tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr>
                <td colspan="6" class="text-center">No items found for this picklist.</td>
            </tr>
        <?php endif; ?>
        </tbody>
        <?php if($itemsWithPrices->count() > 0): ?>
        <tfoot>
            <tr class="grand-total-row">
                <td colspan="4" style="padding: 8px 4px; text-align: right; font-weight: 800;">&nbsp;</td>
                <td style="padding: 8px 4px; text-align: right; font-weight: 800;">GRAND TOTAL:</td>
                <td style="padding: 8px 4px; text-align: right; font-weight: 800;">₱<?php echo e(number_format($grandTotal, 2)); ?></td>
            </tr>
        </tfoot>
        <?php endif; ?>
    </table>

    
    <div class="remarks-section">
        <div class="remarks-title">Remarks:</div>
        <div>
            <?php if($booking->notes ?? false): ?>
                * <?php echo e($booking->notes); ?><br>
            <?php endif; ?>
            <?php if($picklist->notes): ?>
                * <?php echo e($picklist->notes); ?><br>
            <?php endif; ?>
            <?php if(!($booking->notes ?? false) && !$picklist->notes): ?>
                &nbsp;
            <?php endif; ?>
        </div>
    </div>

    
    <div class="signature-section">
        <div class="signature-item">
            <div>Prepared by:</div>
            <div class="signature-line"></div>
            <div class="signature-label"><?php echo e(strtoupper($picklist->creator->name ?? '_________________')); ?></div>
        </div>
        <div class="signature-item">
            <div>Released by:</div>
            <div class="signature-line"></div>
            <div class="signature-label">Signature Over Printed Name</div>
        </div>
        <div class="signature-item">
            <div>Received the above articles in good order and condition.</div>
            <div class="signature-line"></div>
            <div class="signature-label">Signature Over Printed Name</div>
            <div class="signature-label">Date: _______________</div>
        </div>
    </div>

    
    <div class="copy-distribution">
        <span class="copy-item">COPY DISTRIBUTION:</span>
        <span class="copy-item">1. CUSTOMER (COD) WHITE</span>
        <span class="copy-item">2. ACCOUNTING - GREEN</span>
        <span class="copy-item">3. CUSTOMER (TERMS) - PINK</span>
        <span class="copy-item">4. RDU - YELLOW</span>
    </div>

    <?php if(request()->has('auto_print')): ?>
    <script>
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500);
        };
    </script>
    <?php endif; ?>
</body>
</html><?php /**PATH C:\xampp\htdocs\star_migrations_with_history_analytics\resources\views/picklist-dr/print.blade.php ENDPATH**/ ?>