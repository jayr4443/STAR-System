<div class="login-wrapper">
    <div class="login-card">

        
        <div class="logo-block">
            <div class="logo-icon">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
            </div>
            <div class="logo-title">STAR System</div>
            <div class="logo-sub">Co Ban Kiat Hardware, Inc.</div>
        </div>

        
        <?php if($errorMessage): ?>
        <div class="alert-error" role="alert">
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
            </svg>
            <?php echo e($errorMessage); ?>

        </div>
        <?php endif; ?>

        <form wire:submit.prevent="login" novalidate>
            <div class="field-group">
                <label class="field-label" for="username">Username</label>
                <input wire:model.defer="username"
                       id="username"
                       type="text"
                       autocomplete="username"
                       placeholder="e.g. juan.perez"
                       class="field-input <?php $__errorArgs = ['username'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> field-input--error <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                <?php $__errorArgs = ['username'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                    <span class="field-error"><?php echo e($message); ?></span>
                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>

            <div class="field-group">
                <label class="field-label" for="password">Password</label>
                <input wire:model.defer="password"
                       id="password"
                       type="password"
                       autocomplete="current-password"
                       placeholder="••••••••"
                       class="field-input <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> field-input--error <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>">
                <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                    <span class="field-error"><?php echo e($message); ?></span>
                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>

            <div class="remember-row">
                <input wire:model="remember" type="checkbox" id="rem" class="remember-check">
                <label for="rem" class="remember-label">Keep me signed in</label>
            </div>

            <button type="submit"
                    class="btn-submit"
                    wire:loading.attr="disabled"
                    wire:loading.class="btn-submit--loading">
                <span wire:loading.remove class="btn-text">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                    Sign in
                </span>
                <span wire:loading class="btn-text">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="spin">
                        <path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/>
                    </svg>
                    <!-- Authenticating… -->
                </span>
            </button>
        </form>

        <p class="login-hint">Use your Active Directory credentials</p>
    </div>
</div>

<style>
/* ── Layout ─────────────────────────────────────────────────────── */
.login-wrapper {
    width: 100%;
    display: flex;
    justify-content: center;
    align-items: flex-start;
    padding: 16px;
    box-sizing: border-box;
}

.login-card {
    background: #fff;
    border-radius: 16px;
    box-shadow: 0 4px 24px rgba(27,58,107,0.10);
    border: 1px solid #E2E8F0;
    padding: 36px 32px;
    width: 100%;
    max-width: 420px;
    box-sizing: border-box;
}

/* ── Logo ───────────────────────────────────────────────────────── */
.logo-block   { text-align: center; margin-bottom: 28px; }
.logo-icon    {
    display: inline-flex; align-items: center; justify-content: center;
    width: 56px; height: 56px;
    background: #1B3A6B; border-radius: 14px; margin-bottom: 14px;
}
.logo-title   { font-size: 22px; font-weight: 800; color: #1B3A6B; letter-spacing: -0.5px; }
.logo-sub     { font-size: 12px; color: #94A3B8; margin-top: 3px; font-weight: 500; }

/* ── Error ──────────────────────────────────────────────────────── */
.alert-error {
    background: #FEF2F2; border: 1px solid #FECACA; color: #B91C1C;
    padding: 10px 14px; border-radius: 8px; font-size: 13px;
    margin-bottom: 18px;
    display: flex; align-items: center; gap: 8px;
    box-sizing: border-box;
}

/* ── Fields ─────────────────────────────────────────────────────── */
.field-group  { margin-bottom: 16px; }
.field-label  {
    display: block; font-size: 12px; font-weight: 600; color: #475569;
    margin-bottom: 6px; text-transform: uppercase; letter-spacing: .5px;
}
.field-input  {
    display: block;
    width: 100%;
    padding: 10px 14px;
    border: 1.5px solid #E2E8F0;
    border-radius: 8px;
    font-size: 14px;
    font-family: inherit;
    color: #1E293B;
    background: #fff;
    outline: none;
    transition: border-color .15s, box-shadow .15s;
    box-sizing: border-box;
}
.field-input:focus {
    border-color: #2563EB;
    box-shadow: 0 0 0 3px rgba(37,99,235,0.12);
}
.field-input--error { border-color: #C8102E !important; }
.field-error  { display: block; color: #C8102E; font-size: 12px; margin-top: 4px; }

/* ── Remember ───────────────────────────────────────────────────── */
.remember-row   { display: flex; align-items: center; gap: 8px; margin-bottom: 22px; }
.remember-check { width: 15px; height: 15px; accent-color: #1B3A6B; cursor: pointer; flex-shrink: 0; }
.remember-label { font-size: 13px; color: #64748B; cursor: pointer; }

/* ── Submit Button ──────────────────────────────────────────────── */
.btn-submit {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    padding: 12px 16px;
    background: #1B3A6B;
    color: #fff;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    font-family: inherit;
    transition: background .15s, opacity .15s;
    box-sizing: border-box;
    white-space: nowrap;
}
.btn-submit:hover:not(:disabled)   { background: #152d54; }
.btn-submit:active:not(:disabled)  { background: #0f2240; }
.btn-submit:disabled,
.btn-submit--loading               { opacity: .75; cursor: not-allowed; }

.btn-text {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

/* ── Spinner ────────────────────────────────────────────────────── */
@keyframes spin { to { transform: rotate(360deg); } }
.spin { animation: spin 1s linear infinite; flex-shrink: 0; }

/* ── Hint ───────────────────────────────────────────────────────── */
.login-hint { margin-top: 18px; text-align: center; font-size: 12px; color: #94A3B8; }

/* ── Mobile ─────────────────────────────────────────────────────── */
@media (max-width: 480px) {
    .login-wrapper { padding: 12px; align-items: flex-start; padding-top: 24px; }
    .login-card    { padding: 28px 20px; border-radius: 12px; }
    .logo-title    { font-size: 20px; }
    .btn-submit    { font-size: 15px; padding: 13px 16px; }
}

@media (max-width: 360px) {
    .login-card { padding: 24px 16px; }
}
</style>
<?php /**PATH C:\Users\joshua.rolloque\Downloads\STAR_SYSTEM_updated_delivery\resources\views/livewire/auth/login.blade.php ENDPATH**/ ?>