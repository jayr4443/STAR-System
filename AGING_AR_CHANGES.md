# Aging AR — Booking-Driven Update (2026-07-04)

## What changed, in plain terms

1. **Aging now comes from completed bookings automatically.**
   The moment a booking is marked *Completed* in the DPC screen, it shows up
   in **Aging AR** immediately — no manual step. The invoice date used for
   aging is the booking's completion date; the number of days before it
   counts as overdue comes from the customer's payment terms (parsed from
   `tbl_customers.payment_terms`, e.g. "C030 (Payable in 30 days)" → 30).

2. **Real-time counting, like the dashboard clock.**
   Every row's "Days Over" ticks forward live in the browser (same pattern
   as the "Jul 04, 2026, 08:50:24 AM" clock on the dashboard), and the
   server-side buckets refresh hourly (Laravel schedule + a MySQL `EVENT`)
   so the numbers never go stale.

3. **Manual entries still work — for invoices that aren't bookings.**
   The "Add Manual Record" button and the Excel import are still there,
   for AR items that don't exist as a booking in this system. Those rows
   are tagged *Manual* / *Import* and stay editable. Booking-reflected rows
   are tagged *Booking* and are read-only (edit the booking instead — the
   aging row updates itself).

4. **Export to Excel**, in the same column layout as your
   `aging_1XX_as_of_*.xlsx`, plus Source/SO Number/Booking Status columns.

5. **View Details**, same pattern as Bookings/History — click "View" to see
   the full breakdown, and for booking-sourced rows, a direct link back to
   that booking.

## Database objects added/changed

- `tbl_bookings.completed_at` — stamped once, the first time a booking
  becomes completed. Backfilled from `updated_at` for bookings already
  completed.
- `tbl_aging.booking_id`, `tbl_aging.source` (`booking` / `manual` / `import`).
- `fn_parse_payment_terms_days(text)` — parses payment terms into days.
- `sp_sync_booking_aging(booking_id)` — the one place a booking becomes (or
  stops being) an aging row.
- `sp_complete_booking(...)` — re-created to stamp `completed_at` and call
  the sync above, in the same call the DPC screen already uses.
- `trg_bookings_aging_sync_insert` / `_update` — safety net for any other
  path that changes a booking's status.
- `sp_backfill_completed_bookings_aging()` — re-runnable bulk sync ("Sync
  from Bookings" button), also run once during migration for existing data.
- `ev_aging_recalculate` — hourly MySQL `EVENT` calling `sp_recalculate_aging()`.
- `v_aging_detail` / `v_aging_summary` — re-created with booking linkage.

## Two pre-existing bugs fixed along the way

While testing this against a real MySQL/MariaDB instance (not just PHP
syntax-checking), two bugs already in the aging feature turned up and are
fixed in the same migration:

- **`fn_aging_bucket` collation bug** — it returned `utf8mb4_general_ci`
  strings while every `tbl_aging` text column is `utf8mb4_unicode_ci`, so
  the very first time `sp_recalculate_aging()` or `sp_upsert_aging_row()`
  ran against a real row it would throw *"Illegal mix of collations"* and
  roll back. This is almost certainly why buckets/day-counts never updated.
- **`sp_recalculate_aging` integer underflow** — it subtracted the
  `terms_days` column (`SMALLINT UNSIGNED`) directly, which MySQL promotes
  to unsigned arithmetic; for any invoice that isn't yet overdue this
  underflows and throws *"BIGINT UNSIGNED value is out of range"* under
  strict mode. Fixed by casting `terms_days` to `SIGNED` first.

Also: **`aging:recalculate` was never scheduled** (`app/Console/Kernel.php`)
— it existed as a command but nothing ever called it. Now runs hourly.

## How to deploy

```bash
php artisan migrate --force
```

That's it — the migration also runs the booking backfill once automatically,
so any bookings already completed before this update will show up in Aging
AR right away.

If your DB host doesn't allow creating TRIGGERs/EVENTs (some managed hosts
restrict this), the migration catches that and logs a warning instead of
failing — the feature still works correctly via `sp_complete_booking` +
the hourly `aging:recalculate` schedule; you only lose the extra safety net
for status changes made completely outside that procedure.

## Files touched

- `database/migrations/2026_07_04_000001_add_booking_driven_aging_columns.php` (new)
- `database/migrations/2026_07_04_000002_add_booking_driven_aging_sp_fn_views.php` (new)
- `app/Models/Booking.php`
- `app/Models/Aging.php`
- `app/Imports/AgingImport.php`
- `app/Console/Kernel.php`
- `app/Http/Livewire/Aging/AgingList.php`
- `resources/views/livewire/aging/aging-list.blade.php`
