<button
    type="button"
    wire:click="$emitUp('editPillar', <?php echo e($pillar->id); ?>)"
    wire:loading.attr="disabled"
    class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 shadow-sm transition hover:bg-gray-50 focus:border-indigo-300 focus:outline-none focus:ring focus:ring-indigo-200 focus:ring-opacity-50 disabled:cursor-wait disabled:opacity-60"
>
    Edit
</button>
<?php /**PATH C:\xampp8.2\htdocs\star_dr\CBK-STAR\resources\views/livewire/maintenance/pillar-table-actions.blade.php ENDPATH**/ ?>