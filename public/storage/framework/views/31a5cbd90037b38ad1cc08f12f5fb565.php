
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag; ?>
<?php foreach($attributes->onlyProps([
    'close' => null,
    'maxWidth' => null,
    'large' => false,
]) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
} ?>
<?php $attributes = $attributes->exceptProps([
    'close' => null,
    'maxWidth' => null,
    'large' => false,
]); ?>
<?php foreach (array_filter(([
    'close' => null,
    'maxWidth' => null,
    'large' => false,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
} ?>
<?php $__defined_vars = get_defined_vars(); ?>
<?php foreach ($attributes as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
} ?>
<?php unset($__defined_vars); ?>
<div class="modal-backdrop" <?php if($close): ?> wire:click.self="<?php echo e($close); ?>" <?php endif; ?>>
    <div <?php echo e($attributes->class(['modal-box', 'modal-box-large' => $large])->merge($maxWidth ? ['style' => "max-width:{$maxWidth};"] : [])); ?>>
        <?php if(isset($header)): ?>
            <div class="modal-header">
                <?php echo e($header); ?>

            </div>
        <?php endif; ?>
        <?php echo e($slot); ?>

    </div>
</div>
<?php /**PATH C:\Users\joshua.rolloque\Downloads\CBK-STAR-main\resources\views/components/modal.blade.php ENDPATH**/ ?>