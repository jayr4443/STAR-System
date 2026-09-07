<?php $__env->startComponent($view, $params); ?>
    <?php $__env->slot($slotOrSection); ?>
        <?php echo $manager->initialDehydrate()->toInitialResponse()->effects['html']; ?>

    <?php $__env->endSlot(); ?>
<?php echo $__env->renderComponent(); ?>
<?php /**PATH C:\xampp8.2\htdocs\star_dr\CBK-STAR\vendor\livewire\livewire\src/Macros/livewire-view-component.blade.php ENDPATH**/ ?>