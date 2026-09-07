<?php $__env->startSection('title', 'Credit Memos'); ?>

<?php $__env->startPush('styles'); ?>
<style>
    .credit-memo-page { display: grid; gap: 18px; }
    .credit-memo-header h1 { margin: 0; color: var(--gray-800); font-size: 22px; font-weight: 800; }
    .credit-memo-header p { margin: 6px 0 0; color: var(--gray-500); font-size: 13px; }
    .credit-memo-card { overflow: hidden; }
    .credit-memo-card-header {
        display: flex; align-items: center; justify-content: space-between; gap: 14px;
        padding: 16px 18px; border-bottom: 1px solid var(--gray-200);
    }
    .credit-memo-card-header h2 { margin: 0; color: var(--gray-800); font-size: 15px; font-weight: 800; }
    .credit-memo-badge {
        display: inline-flex; align-items: center; padding: 5px 9px; border-radius: 999px;
        background: #fff7ed; color: #c2410c; font-size: 11px; font-weight: 800;
    }
    .credit-memo-empty { padding: 58px 20px; text-align: center; }
    .credit-memo-empty-icon {
        display: grid; width: 52px; height: 52px; margin: 0 auto 14px; place-items: center;
        border-radius: 14px; background: #fff7ed; color: #ea580c;
    }
    .credit-memo-empty-icon svg { width: 25px; height: 25px; }
    .credit-memo-empty h3 { margin: 0; color: var(--gray-800); font-size: 15px; font-weight: 800; }
    .credit-memo-empty p { max-width: 510px; margin: 7px auto 0; color: var(--gray-500); font-size: 13px; line-height: 1.6; }
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<div class="credit-memo-page">
    <div class="credit-memo-header">
        <h1>Credit Memos</h1>
        <p>DPC reviews completed ZRET returns and prepares customer credit memo documents.</p>
    </div>

    <div class="card credit-memo-card">
        <div class="credit-memo-card-header">
            <h2>Credit Memo Queue</h2>
            <span class="credit-memo-badge">Module setup</span>
        </div>

        <div class="credit-memo-empty">
            <div class="credit-memo-empty-icon">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 7h6m-6 4h6m-6 4h3m5-12v4m2-2h-4M5 3h10a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z"/>
                </svg>
            </div>
            <h3>Completed ZRET returns will appear here</h3>
            <p>The ZRET-to-GRS workflow is connected. The next development step is the credit memo approval and final document-generation logic.</p>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\xampp8.2\htdocs\star_dr\CBK-STAR\resources\views/credit-memos/index.blade.php ENDPATH**/ ?>