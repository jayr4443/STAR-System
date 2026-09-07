
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag; ?>
<?php foreach($attributes->onlyProps([
    'close' => null,
    'title' => '',
    'subtitle' => '',
    'titleColor' => null,
    'iconBg' => '#FEE2E2',
    'maxWidth' => '420px',
]) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
} ?>
<?php $attributes = $attributes->exceptProps([
    'close' => null,
    'title' => '',
    'subtitle' => '',
    'titleColor' => null,
    'iconBg' => '#FEE2E2',
    'maxWidth' => '420px',
]); ?>
<?php foreach (array_filter(([
    'close' => null,
    'title' => '',
    'subtitle' => '',
    'titleColor' => null,
    'iconBg' => '#FEE2E2',
    'maxWidth' => '420px',
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
} ?>
<?php $__defined_vars = get_defined_vars(); ?>
<?php foreach ($attributes as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
} ?>
<?php unset($__defined_vars); ?>

<?php if (isset($component)) { $__componentOriginal9f64f32e90b9102968f2bc548315018c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal9f64f32e90b9102968f2bc548315018c = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.modal','data' => ['close' => $close,'maxWidth' => $maxWidth]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? (array) $attributes->getIterator() : [])); ?>
<?php $component->withName('modal'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag && $constructor = (new ReflectionClass(Illuminate\View\AnonymousComponent::class))->getConstructor()): ?>
<?php $attributes = $attributes->except(collect($constructor->getParameters())->map->getName()->all()); ?>
<?php endif; ?>
<?php $component->withAttributes(['close' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($close),'max-width' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($maxWidth)]); ?>
    <div class="modal-icon-row">
        <div class="modal-icon" style="background:<?php echo e($iconBg); ?>;">
            <?php echo e($icon); ?>

        </div>
        <div>
            <div class="modal-title" <?php if($titleColor): ?> style="color:<?php echo e($titleColor); ?>;" <?php endif; ?>><?php echo e($title); ?></div>
            <?php if($subtitle): ?>
                <div class="modal-subtitle"><?php echo $subtitle; ?></div>
            <?php endif; ?>
        </div>
    </div>

    <?php if(isset($info)): ?>
        <div class="modal-info <?php echo e($info->attributes->get('variant') ? 'modal-info--'.$info->attributes->get('variant') : ''); ?>">
            <?php echo e($info); ?>

        </div>
    <?php endif; ?>

    <?php echo e($slot); ?>


    <div class="modal-footer">
        <?php echo e($footer); ?>

    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9f64f32e90b9102968f2bc548315018c)): ?>
<?php $attributes = $__attributesOriginal9f64f32e90b9102968f2bc548315018c; ?>
<?php unset($__attributesOriginal9f64f32e90b9102968f2bc548315018c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9f64f32e90b9102968f2bc548315018c)): ?>
<?php $component = $__componentOriginal9f64f32e90b9102968f2bc548315018c; ?>
<?php unset($__componentOriginal9f64f32e90b9102968f2bc548315018c); ?>
<?php endif; ?>
<?php /**PATH C:\Users\joshua.rolloque\Downloads\CBK-STAR-main\resources\views/components/confirm-modal.blade.php ENDPATH**/ ?>