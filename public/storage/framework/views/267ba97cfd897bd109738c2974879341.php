<div class="ai-note-gen" x-data>

<style>
    @keyframes ai-note-spin { to { transform: rotate(360deg); } }
    @keyframes ai-note-dot { 0%,100% { transform:translateY(0); opacity:.4; } 50% { transform:translateY(-3px); opacity:1; } }
    .ai-note-trigger:hover { background:#eff6ff !important; border-color:#93c5fd !important; color:#1d4ed8 !important; }
    .ai-note-msg-user { background:#f1f5f9; color:#1e293b; border-radius:10px 10px 2px 10px; }
    .ai-note-msg-bot { background:#eff6ff; color:#1e3a8a; border-radius:10px 10px 10px 2px; border:1px solid #bfdbfe; }
</style>


<button
    type="button"
    wire:click="toggleOpen"
    class="ai-note-trigger"
    style="display:inline-flex;align-items:center;gap:5px;font-size:11px;font-weight:500;color:#2563EB;background:#f8fafc;border:1px solid #e2e8f0;border-radius:7px;padding:4px 10px;cursor:pointer;transition:all .15s;">
    <svg width="12" height="12" viewBox="0 0 24 24" fill="none">
        <path d="M9 3L10.5 7.5L15 9L10.5 10.5L9 15L7.5 10.5L3 9L7.5 7.5L9 3Z" fill="#2563EB"/>
    </svg>
    Generate with AI
</button>

<?php if($open): ?>
<div style="margin-top:8px;border:1px solid #e2e8f0;border-radius:12px;background:#fff;box-shadow:0 4px 20px rgba(0,0,0,.06);overflow:hidden;">

    
    <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 12px;background:linear-gradient(135deg,#1B3A6B,#2563EB);">
        <span style="color:#fff;font-size:11px;font-weight:600;">STAR AI · Note Generator</span>
        <div style="display:flex;gap:6px;">
            <?php if(!empty($messages)): ?>
            <button wire:click="clearChat" type="button" style="background:rgba(255,255,255,.15);border:none;border-radius:5px;padding:3px 8px;color:#fff;font-size:10px;cursor:pointer;">Clear</button>
            <?php endif; ?>
            <button wire:click="toggleOpen" type="button" style="background:rgba(255,255,255,.15);border:none;border-radius:5px;padding:3px 8px;color:#fff;font-size:10px;cursor:pointer;">Close</button>
        </div>
    </div>

    <div style="padding:10px 12px;">

        <?php if(empty($messages)): ?>
        <div style="font-size:11px;color:#64748b;margin-bottom:8px;line-height:1.5;">
            I'll draft a concise, professional note for this <?php echo e($type); ?> using the record's live data<?php echo e($visionAvailable ? ' — attach a photo below if it should factor in.' : '.'); ?>

        </div>
        <button wire:click="generate" type="button" style="width:100%;padding:7px;background:#2563EB;color:#fff;border:none;border-radius:7px;font-size:11.5px;font-weight:500;cursor:pointer;">
            ✨ Generate Note
        </button>
        <?php endif; ?>

        
        <?php if(!empty($messages)): ?>
        <div style="max-height:220px;overflow-y:auto;display:flex;flex-direction:column;gap:6px;margin-bottom:8px;">
            <?php $__currentLoopData = $messages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $msg): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div style="display:flex;flex-direction:column;align-items:<?php echo e($msg['role'] === 'user' ? 'flex-end' : 'flex-start'); ?>;">
                <div class="<?php echo e($msg['role'] === 'user' ? 'ai-note-msg-user' : 'ai-note-msg-bot'); ?>" style="max-width:90%;padding:7px 10px;font-size:11.5px;line-height:1.5;white-space:pre-wrap;word-break:break-word;"><?php echo e($msg['content']); ?></div>
            </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

            <?php if($loading): ?>
            <div class="ai-note-msg-bot" style="padding:8px 10px;width:fit-content;">
                <span style="width:5px;height:5px;border-radius:50%;background:#60a5fa;display:inline-block;animation:ai-note-dot .9s ease-in-out infinite;"></span>
                <span style="width:5px;height:5px;border-radius:50%;background:#60a5fa;display:inline-block;animation:ai-note-dot .9s ease-in-out .15s infinite;margin-left:3px;"></span>
                <span style="width:5px;height:5px;border-radius:50%;background:#60a5fa;display:inline-block;animation:ai-note-dot .9s ease-in-out .3s infinite;margin-left:3px;"></span>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if($error): ?>
        <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:7px;padding:6px 9px;font-size:10.5px;color:#b91c1c;margin-bottom:8px;"><?php echo e($error); ?></div>
        <?php endif; ?>

        
        <?php if($visionAvailable): ?>
        <div style="display:flex;align-items:center;gap:6px;margin-bottom:8px;flex-wrap:wrap;">
            <label style="font-size:10px;padding:4px 9px;background:#f8fafc;border:1px dashed #cbd5e1;border-radius:6px;color:#475569;cursor:pointer;">
                📷 <?php echo e($photo ? 'Change photo' : 'Attach photo'); ?>

                <input type="file" wire:model="photo" accept="image/*" style="display:none;">
            </label>
            <?php if($photo): ?>
            <img src="<?php echo e($photo->temporaryUrl()); ?>" style="width:28px;height:28px;border-radius:5px;object-fit:cover;border:1px solid #e2e8f0;">
            <button type="button" wire:click="removePhoto" style="background:none;border:none;color:#94a3b8;font-size:10px;cursor:pointer;">Remove</button>
            <?php endif; ?>
            <span wire:loading wire:target="photo" style="font-size:10px;color:#94a3b8;">Uploading…</span>
        </div>
        <?php endif; ?>

        
        <?php if(collect($messages)->where('role', 'assistant')->isNotEmpty()): ?>
        <div style="display:flex;gap:6px;margin-bottom:8px;">
            <button wire:click="useLatestNote" type="button" style="flex:1;padding:6px;background:#16A34A;color:#fff;border:none;border-radius:7px;font-size:11px;font-weight:500;cursor:pointer;">
                ✓ Use this note
            </button>
            <button wire:click="generate" type="button" style="padding:6px 10px;background:#f1f5f9;color:#475569;border:none;border-radius:7px;font-size:11px;cursor:pointer;">
                Regenerate
            </button>
        </div>
        <?php endif; ?>

        
        <div style="display:flex;gap:6px;">
            <input
                type="text"
                wire:model.defer="input"
                wire:keydown.enter="sendMessage"
                placeholder="Or ask/refine, e.g. 'make it shorter'"
                style="flex:1;border:1px solid #e2e8f0;border-radius:7px;padding:6px 9px;font-size:11px;">
            <button wire:click="sendMessage" <?php echo e($loading ? 'disabled' : ''); ?> type="button"
                style="padding:6px 12px;background:<?php echo e($loading ? '#e2e8f0' : '#1B3A6B'); ?>;color:#fff;border:none;border-radius:7px;font-size:11px;cursor:<?php echo e($loading ? 'not-allowed' : 'pointer'); ?>;">
                Send
            </button>
        </div>
    </div>
</div>
<?php endif; ?>
</div>
<?php /**PATH C:\Users\joshua.rolloque\Downloads\STAR_SYSTEM_updated_delivery\resources\views/livewire/ai/ai-note-generator.blade.php ENDPATH**/ ?>