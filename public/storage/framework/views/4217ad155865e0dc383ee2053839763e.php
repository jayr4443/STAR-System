
<?php
    $chartW = 1600; $chartH = 260;
    $left = 8; $right = 8; $top = 10; $bottom = 26;
    $plotW = $chartW - $left - $right;
    $plotH = $chartH - $top - $bottom;
    $n = max(1, $months->count());
    $slot = $plotW / $n;
    $barWidth = $slot * 0.82;
    $radius = 6;

    $unitsVals = $months->pluck('units');
    $unitsMax = max(1, (float) $unitsVals->max());
    $stubH = $plotH * 0.06; // minimum visible height for 0/near-0 months

    $bars = [];
    foreach ($months->values() as $i => $m) {
        $rawH = ($m['units'] / $unitsMax) * $plotH;
        $barH = max($stubH, $rawH);
        $x = round($left + $i * $slot + ($slot - $barWidth) / 2, 1);
        $y = round($top + $plotH - $barH, 1);
        $w = round($barWidth, 1);
        $h = round($barH, 1);
        $r = min($radius, $w / 2, $h);

        // Path with rounded top corners only, square bottom — a plain
        // rect(rx=...) rounds all four corners, which isn't what we want.
        $path = "M {$x},".($y + $h)." "
              . "L {$x},".($y + $r)." "
              . "Q {$x},{$y} ".($x + $r).",{$y} "
              . "L ".($x + $w - $r).",{$y} "
              . "Q ".($x + $w).",{$y} ".($x + $w).",".($y + $r)." "
              . "L ".($x + $w).",".($y + $h)." "
              . "Z";

        $bars[] = [
            'path' => $path,
            'cx' => round($x + $w / 2, 1),
            'label' => $m['label'],
            'units' => $m['units'],
            'is_stub' => $rawH < $stubH,
        ];
    }
?>
<div style="position:relative;">
    <svg viewBox="0 0 <?php echo e($chartW); ?> <?php echo e($chartH); ?>" style="width:100%;height:auto;max-height:280px;" preserveAspectRatio="none">
        <defs>
            <linearGradient id="unitsBarGrad" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="#3B82F6"/>
                <stop offset="100%" stop-color="#1B3A8A"/>
            </linearGradient>
            <linearGradient id="unitsBarStubGrad" x1="0" y1="0" x2="1" y2="0">
                <stop offset="0%" stop-color="#1B3A8A"/>
                <stop offset="100%" stop-color="#2451C4"/>
            </linearGradient>
        </defs>

        <?php $__currentLoopData = $bars; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <path d="<?php echo e($b['path']); ?>" fill="<?php echo e($b['is_stub'] ? 'url(#unitsBarStubGrad)' : 'url(#unitsBarGrad)'); ?>">
                <title><?php echo e($b['label']); ?>: <?php echo e(number_format($b['units'])); ?> units ordered</title>
            </path>
            <text x="<?php echo e($b['cx']); ?>" y="<?php echo e($top + $plotH + 18); ?>" text-anchor="middle" font-size="13" fill="#64748B"><?php echo e($b['label']); ?></text>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </svg>
</div><?php /**PATH C:\xampp\htdocs\STAR_SYSTEM_updated_delivery\resources\views/partials/combo-chart.blade.php ENDPATH**/ ?>