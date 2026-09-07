# Aging AR — Delivery Tagging & Full Manual Entry (2026-07-06)

## What changed, in plain terms

1. **Delivery tagging, with a restart-the-clock rule.**
   Every Aging row now has a **"Tag Delivered"** button (table row, and inside
   View Details). The first time you tag a row, `delivered_at` is stamped to
   right now and it becomes the new baseline for Age / Days Over / bucket —
   the live counter (same ticking clock as before) starts from zero. If a
   row is **already** tagged and you tag it again ("Re-tag"), the clock
   **restarts again** from the new timestamp. Untagged rows are unaffected
   and keep using the invoice date as before.

2. **"Add Manual Record" now works like Create Picklist — but Completed only.**
   Instead of free-typing BP Code / Customer / Pillar / Salesman, you search
   (same as the Picklist DO/SO search box) for either:
   - a **completed** booking (by SO number, DO number, BP code, or customer
     name) — picking one locks those four fields from the booking/customer
     master **and** pulls the **Original Price** straight from that
     booking's items, or
   - a **customer** directly (BP code / name) for AR lines that were never a
     booking in this system at all.

   Once picked, **BP Code, Customer Name, Pillar, and Salesman are locked
   (read-only)** in both Add and Edit — they can never be typed by hand,
   only resolved this way. Every other column from your
   `aging_1XX_as_of_*.xlsx` report layout is a plain manual input in the
   same form: Special GL, Profit Center / Desc., Salesman Code, Team,
   Assignment Field, Company Code, Original Invoice / Date, Delivery Order
   No., Reference, Entry, Text/Remarks — these didn't have inputs before
   and now do, for both Add and Edit.

3. **Original Price is now front-and-center.**
   The table has a dedicated **Original Price** column, and View Details
   labels it *"Original Price (per completed booking)"* whenever the row is
   linked to one — same figure either way (`original_invoice_amount`), just
   surfaced clearly instead of being buried.

4. **Export to Excel** now includes every one of the columns above, plus the
   delivery tag (Yes/No + timestamp), matching your source report layout.

## Database objects added/changed

- `tbl_aging.is_delivered`, `tbl_aging.delivered_at`, `tbl_aging.delivered_by`
  (new columns).
- `sp_tag_aging_delivered(aging_id, user_id)` — stamps/re-stamps the tag and
  immediately zeroes Age/Days Over/bucket for that row (new).
- `sp_recalculate_aging()` — re-created so the hourly job (and the live
  ticking baseline) use `delivered_at` instead of `invoice_date` once a row
  is tagged.
- `v_aging_detail` — re-created to expose `special_gl`, `profit_center*`,
  `salesman_code`, `team`, `assignment_field`, `original_invoice*`,
  `text_remarks`, `reference`, `entry`, `is_delivered`, `delivered_at`,
  `delivered_by_name`.

`sp_sync_booking_aging` (booking → aging automation) is untouched — it never
writes to the delivery-tag columns, so a delivery tag survives booking
re-syncs.

## Files touched

- `database/migrations/2026_07_06_000001_add_delivery_tagging_to_aging.php` (new)
- `app/Models/Aging.php`
- `app/Http/Livewire/Aging/AgingList.php`
- `resources/views/livewire/aging/aging-list.blade.php`

## How to deploy

```bash
php artisan migrate --force
```

## Note on the DB_POS.sql you sent

I reviewed it only for the aging-related objects (`tbl_aging`,
`fn_aging_bucket`, `sp_recalculate_aging`, `sp_sync_aging_from_completed_booking`,
`sp_upsert_aging_row`, the aging views/event) to confirm column names match —
I did not touch anything outside Aging in that dump.

## One thing I couldn't do

You mentioned removing something "in the image," but no image was attached
to this conversation — only the zip, `DB_POS.sql`, and the aging Excel file.
Please re-send the image (or describe what to remove) and I'll take care of
it.
