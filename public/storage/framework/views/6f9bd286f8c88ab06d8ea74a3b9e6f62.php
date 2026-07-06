<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>STAR-DO — Co Ban Kiat Hardware</title>
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <?php echo \Livewire\Livewire::styles(); ?>

    <style>
        :root {
            --primary:   #f0f3f7ff;
            --accent:    #C8102E;
            --blue:      #2563EB;
            --white:     #FFFFFF;
            --gray-50:   #F8FAFC;
            --gray-100:  #F1F5F9;
            --gray-200:  #E2E8F0;
            --gray-400:  #94A3B8;
            --gray-600:  #475569;
            --gray-800:  #d8dde6ff;
            --text:      #1E293B;
        }

        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #0F1320;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }

        /* Dot-grid background pattern */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image: radial-gradient(circle, rgba(255,255,255,0.06) 1px, transparent 1px);
            background-size: 28px 28px;
            pointer-events: none;
            z-index: 0;
        }

        /* Top accent bar */
        body::after {
            content: '';
            position: fixed;
            top: 0; left: 0; right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary) 0%, var(--accent) 50%, var(--blue) 100%);
            z-index: 10;
        }

        .page-wrapper {
            position: relative;
            z-index: 1;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
    <?php echo $__env->yieldPushContent('styles'); ?>
</head>
<body>
    <div class="page-wrapper">
        <?php echo e($slot); ?>

    </div>
    <?php echo \Livewire\Livewire::scripts(); ?>

    <?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html><?php /**PATH C:\Users\joshua.rolloque\Downloads\STAR_SYSTEM_updated_delivery\resources\views/layouts/guest.blade.php ENDPATH**/ ?>