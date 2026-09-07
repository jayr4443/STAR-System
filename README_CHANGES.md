# STAR System — CSS/JS de-dup & load-speed patch

## How to apply
Drop these files into your project at the same paths (they overwrite the
originals), then run:

```bash
npm install        # laravel-vite-plugin/vite already in package.json, no new deps needed
npm run build       # or `npm run dev` while developing
php artisan view:clear
php artisan config:cache
php artisan route:cache
```

## What changed and why

### 1. All CSS moved out of inline `<style>` tags into real, cached assets
Previously ~600 lines of global CSS lived inline inside
`resources/views/layouts/app.blade.php`. Inline CSS is re-sent as HTML text
and re-parsed on **every single page load** and can never be cached
separately by the browser.

It's now `resources/css/app.css`, compiled by Vite (already configured in
your `vite.config.js`) and loaded once via `@vite(...)` in the layout's
`<head>`. Vite fingerprints the filename (e.g. `app-BLEyzopl.css`), so the
browser downloads it once and reuses the cached copy on every subsequent
page and Livewire navigation. `vite build` also minifies it.

### 2. The real killer: CSS inside Livewire component views
`aging-list.blade.php` and `booking-show.blade.php` are full-page Livewire
route components (registered directly in `routes/web.php`). Livewire
re-renders these on every `wire:click` / `wire:model` update (search, sort,
pagination, edit, save...) by sending the component's **entire rendered
HTML** back over AJAX. Any `<style>` block sitting inside those component
templates was being re-transmitted over the wire on every single
interaction — not just the first load.

That CSS is now in `resources/css/pages/aging-list.css` and
`resources/css/pages/booking-show.css`, loaded once via:
```blade
@once
@push('styles')
    @vite('resources/css/pages/aging-list.css')
@endpush
@endonce
```
`@push`/`@stack('styles')` (added to the layout's `<head>`) only renders on
the initial full-page load — Livewire's AJAX-only re-renders never touch
`<head>` again, so this CSS is fetched once and never resent.

### 3. Eliminated the duplicated blocks you flagged
- The identical 155-line "UX polish" `<style>` block that was copy-pasted
  byte-for-byte into `customer-list.blade.php`, `pillar-list.blade.php`,
  `product-list.blade.php`, `price-list.blade.php`, and
  `discount-list.blade.php` now lives once, in `resources/css/app.css`
  (Section 2).
- A second near-duplicate block in those same 5 files (`.required`, spin
  keyframes, `.animate-spin`, `.sortable:hover`, responsive `.page-header`)
  is consolidated in `resources/css/app.css` (Section 3).
- `aging-list.blade.php` redeclared the bare `.form-control` / `.form-group`
  / `.form-label` / `.form-error` / `.btn` / `.btn-primary` / `.btn-outline`
  classes that already exist globally. Since this page intentionally wants
  a more compact 36px control (not identical to the global default), I
  scoped those overrides under `.aging-page` (its own root wrapper) instead
  of silently redeclaring the shared class names. Same visual result, but
  it's now an explicit, page-scoped override instead of a hidden duplicate.

### 4. Moved the layout's inline `<script>` into `resources/js/app.js`
The sidebar toggle + Livewire loading-bar script that lived inline at the
bottom of `app.blade.php` is now bundled through Vite in `app.js` too —
same caching/minification benefit as the CSS.

## One thing worth knowing
Several *other* views in the app follow the same "CSS baked into the
Livewire component template" pattern (e.g. `booking-list.blade.php`,
`create-booking.blade.php`, `create-sales-document.blade.php`,
`picklist-list.blade.php`, `history-list.blade.php`, `document-list.blade.php`,
the AI assistant views). They weren't in your original list, so I left them
untouched, but they'd benefit from the exact same treatment if load speed
is still an issue after this patch.

## Also worth doing (not code changes, just ops)
```bash
composer install --optimize-autoloader --no-dev
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
And confirm `QUEUE_CONNECTION` isn't set to `sync` in production, and that
sessions/cache use `redis` or `database`, not `file`, under real load.
