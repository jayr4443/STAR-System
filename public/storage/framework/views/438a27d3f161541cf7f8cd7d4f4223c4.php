<button
    type="button"
    wire:click="toggleActive(<?php echo e($pillar->id); ?>)"
    wire:loading.attr="disabled"
    wire:target="toggleActive(<?php echo e($pillar->id); ?>)"
    class="inline-flex min-w-[68px] items-center justify-center rounded-full px-2.5 py-1 text-xs font-semibold transition disabled:cursor-wait disabled:opacity-60 <?php echo e($pillar->is_active ? 'bg-green-100 text-green-800 hover:bg-green-200' : 'bg-red-100 text-red-800 hover:bg-red-200'); ?>"
    title="Click to <?php echo e($pillar->is_active ? 'deactivate' : 'activate'); ?> this pillar"
>
    <span wire:loading.remove wire:target="toggleActive(<?php echo e($pillar->id); ?>)">
        <?php echo e($pillar->is_active ? 'Active' : 'Inactive'); ?>

    </span>
    <span wire:loading wire:target="toggleActive(<?php echo e($pillar->id); ?>)">Updating…</span>
</button>
<?php /**PATH C:\xampp8.2\htdocs\star_dr\CBK-STAR\resources\views/livewire/maintenance/pillar-table-status.blade.php ENDPATH**/ ?>