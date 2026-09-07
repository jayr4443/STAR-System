# STAR-DO System — Change Log

## What Was Fixed

### 1. Customer Maintenance (NEW)
**File:** `app/Http/Livewire/Maintenance/CustomerList.php`  
**View:** `resources/views/livewire/maintenance/customer-list.blade.php`  
**Migration:** `database/migrations/2024_01_01_000013_create_customers_table.php`  
**Route:** `/maintenance/customers`

Fields match the **Customer sheet** exactly:
`Acct Group | Company | Pillar | Pillar Name | BP CODE | Title | Name | Address | Postal Code | TAX ID | Payment Terms | Payment Method | Acct at customer | Region | Province | City/Municipality | Sales Agent | Sales Agent name | Contact Person | Mobile Number | Tel. Number | Email Address`

---

### 2. Discount Maintenance (NEW)
**File:** `app/Http/Livewire/Maintenance/DiscountList.php`  
**View:** `resources/views/livewire/maintenance/discount-list.blade.php`  
**Migration:** `database/migrations/2024_01_01_000014_create_discounts_table.php`  
**Route:** `/maintenance/discounts`

Fields match the **Discount sheet** exactly:
`Pillar | Pillar Name | Material | Brand | Max Value% | ZSLP | Valid From | Valid To`

---

### 3. List Price Maintenance (UPDATED)
**File:** `app/Http/Livewire/Maintenance/PriceList.php`  
**View:** `resources/views/livewire/maintenance/price-list.blade.php`

Fields now match the **List Price sheet** exactly:
`Pillar | Pillar Name | Material | UoM (Bun) | Amount (ZSLP) | Valid From | Valid To`

Pillar is now entered as a number (10/20/70) with name auto-filled. Discount limits (ZDS1/ZDS2/ZDS3) are retained but moved to a collapsible "Advanced" section.

---

### 4. Material Maintenance (UPDATED)
**View:** `resources/views/livewire/maintenance/product-list.blade.php`

Table headers now match the **Material sheet** columns:
`Material Number | Material Description | Bun (UoM) | Brand | Category | Storage | Prices | Status`

---

### 5. Create Sales Document (NEW) — matches Image 1 & 2
**File:** `app/Http/Livewire/Booking/CreateSalesDocument.php`  
**View:** `resources/views/livewire/booking/create-sales-document.blade.php`  
**Route:** `/bookings/sales-document`

**Step 1 — Header (Image 1):**
- Order Type selector: `XFRO` (Full Rebate Orders), `VA01` (Standard), `ZCON` (Consignment)
- Organizational Data: Sales Organization (1XXX), Pillar (20 = Gentrade), Division (00 = Common), Sales Office, Sales Group
- Customer autocomplete from Customer master data
- Ship-to, Customer Reference, Reference Date, Storage Location

**Step 2 — Item Data + Conditions (Image 2):**
- Material autocomplete with ZSLP auto-lookup
- Conditions tab showing: `ZSLP CBK List Price → ZDS1 Customer Discount → Final Amount`
- Discount auto-applied from Discount master (Max Value %, ZSLP from Discount sheet)
- "Apply Disc" button on each line item to apply/reapply discount from master
- Grand total calculation

---

### 6. Confirm Booking (UPDATED) — applies discount before booking
**View:** `resources/views/livewire/booking/create-booking.blade.php`

- Renamed "Create Booking" → "Confirm Booking" (booking already created in Step 5)
- New columns: **Order Type** and **Discount?** (shows badge if discount was applied)
- Shows `sold_to_name` (customer full name) + BP code
- "Create Sales Document" button in the header
- Bug fix: missing closing parenthesis in `getPendingBookings()` query

---

### 7. Picklist Print — matches Image 3 (D.O. format)
**View:** `resources/views/picklist/print.blade.php`

Completely redesigned to match the SAP D.O. print format:
- Header shows `D.O. No. XXXXXXXXXX` (right-aligned)
- `TCOD` label
- `Page 1 of 1` and date
- Customer name and address (uppercase, from Customer master if linked)
- Items in compact table: `Qty | UoM | Material Code | Brand | Description | Unit Price | Line Total`
- Total line with quantity sum and grand total
- **Remarks** section with notes, customer PO reference
- **Signatory name** at bottom (preparer)
- No SAP chrome — clean print-ready format

---

### 8. New Migrations
- `000013` — `tbl_customers` table
- `000014` — `tbl_discounts` table
- `000015` — Add `order_type`, `division`, `sales_office`, `sales_group`, `customer_id` to `tbl_bookings`
- `000016` — Add `pillar_number`, `pillar_name`, `unit_of_measure` to `tbl_product_prices`
- `000017` — Add `sold_to_name`, `ship_to_name` to `tbl_bookings`

---

### 9. Navigation (UPDATED)
Sidebar now includes:
- **Booking:** Upload SAP Scrap → **Create Sales Document** → Confirm Booking → All Bookings
- **Maintenance:** Customers → Discounts → Products → List Prices

---

### 10. Data Seeder (NEW)
**File:** `database/seeders/StarTransactionMasterSeeder.php`

Seeds Customer, Material, List Price, and Discount tables from `Star_Transaction_Master.xlsx`.

```bash
# Place Star_Transaction_Master.xlsx in storage/app/ then run:
php artisan migrate
php artisan db:seed --class=StarTransactionMasterSeeder
```

---

## Running Migrations

```bash
php artisan migrate
```

If running on existing database (migrations already partially run):

```bash
php artisan migrate --step
```
