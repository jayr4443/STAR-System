<?php foreach ((['component']) as $__key => $__value) {
    $__consumeVariable = is_string($__key) ? $__key : $__value;
    $$__consumeVariable = is_string($__key) ? $__env->getConsumableComponentData($__key, $__value) : $__env->getConsumableComponentData($__value);
} ?>
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag; ?>
<?php foreach($attributes->onlyProps(['rows']) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
} ?>
<?php $attributes = $attributes->exceptProps(['rows']); ?>
<?php foreach (array_filter((['rows']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
} ?>
<?php $__defined_vars = get_defined_vars(); ?>
<?php foreach ($attributes as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
} ?>
<?php unset($__defined_vars); ?>

<?php if($component->paginationVisibilityIsEnabled()): ?>
    <div class="mt-4 px-4 pb-4 sm:flex sm:items-center sm:justify-between sm:space-y-0">
        <p class="text-sm leading-5 text-gray-700">
            <span>Showing</span>
            <span class="font-medium"><?php echo e($rows->count() ? $rows->firstItem() : 0); ?></span>
            <span>to</span>
            <span class="font-medium"><?php echo e($rows->count() ? $rows->lastItem() : 0); ?></span>
            <span>of</span>
            <span class="font-medium"><span x-text="paginationTotalItemCount"><?php echo e($rows->total()); ?></span></span>
            <span>results</span>
        </p>

        <div class="mt-3 sm:mt-0">
            <?php if($rows->lastPage() > 1): ?>
                <?php echo e($rows->onEachSide(1)->links('livewire-tables::specific.tailwind.pagination')); ?>

            <?php else: ?>
                <nav aria-label="Pagination">
                    <span class="relative z-0 inline-flex rounded-md shadow-sm">
                        <span class="relative inline-flex cursor-default items-center rounded-l-md border border-gray-300 bg-white px-2 py-2 text-sm font-medium leading-5 text-gray-300" aria-disabled="true" aria-label="Previous page">
                            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" /></svg>
                        </span>
                        <span class="relative z-10 inline-flex cursor-default items-center border border-indigo-500 bg-indigo-50 px-4 py-2 text-sm font-medium leading-5 text-indigo-600" aria-current="page">1</span>
                        <span class="relative -ml-px inline-flex cursor-default items-center rounded-r-md border border-gray-300 bg-white px-2 py-2 text-sm font-medium leading-5 text-gray-300" aria-disabled="true" aria-label="Next page">
                            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" /></svg>
                        </span>
                    </span>
                </nav>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
<?php /**PATH C:\xampp8.2\htdocs\star_dr\CBK-STAR\resources\views/vendor/livewire-tables/components/pagination.blade.php ENDPATH**/ ?>