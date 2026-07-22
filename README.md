# STAR System

**STAR DR Booking & Picklist System** for **Co Ban Kiat Hardware, Inc.**

A Laravel 10 + Livewire 2 application that manages the complete Sales Document workflow—from SAP Scrap upload to Booking, Warehouse Picklist, Document Generation, Aging Monitoring, Analytics, Notifications, REST API, and AI-powered productivity tools.

--------------

## Features

### Core Modules

- SAP Scrap CSV/XLSX Import
- Booking Management
- Warehouse Queue
- Picklist Generation
- Delivery & DR Document Generation
- Dashboard & Analytics
- Customer, Product, Price & Discount Maintenance
- History & Audit Logs
- LDAP Authentication
- Role-Based Access Control
- REST API (Laravel Sanctum)

### Additional Modules

- **CMCU Aging Management**
    - Aging dashboard
    - Excel import
    - Automatic aging recalculation
    - Aging summaries and reports

- **Notification Center**
    - Real-time notification bell
    - Booking, Picklist, Document and Aging notifications

- **Analytics**
    - Sales dashboard
    - Monthly/yearly statistics
    - Excel exports
    - Date range filters

- **AI Hub**
    - AI Assistant
    - Booking Risk Analyzer
    - AI Note Generator
    - History Summarizer
    - AI Insights & Reports
    - Supports Anthropic Claude and Hugging Face providers

---

## Workflow

```text
SAP Scrap Upload
        │
        ▼
Create Booking
        │
        ▼
Warehouse Queue
        │
        ▼
Create Picklist
        │
        ▼
Generate Documents
        │
        ▼
Print / Export
        │
        ▼
Completed History
```

---

## User Roles

- Admin
- Sales Admin
- Warehouse
- DPC
- Finance
- CMCU

---

## Technology Stack

- Laravel 10
- Livewire 2
- PHP 8+
- MySQL 8
- LDAP (Active Directory / OpenLDAP)
- Laravel Sanctum
- Laravel Excel

Optional:

- Anthropic Claude API
- Hugging Face Inference API

---

## Installation

```bash
git clone <repository>

composer install

cp .env.example .env

php artisan key:generate

php artisan migrate

php artisan db:seed --class=RoleSeeder

php artisan storage:link

php artisan optimize
```

Configure your database and LDAP credentials in `.env`.

---

## AI Configuration

Choose one provider.

### Anthropic

```env
ANTHROPIC_API_KEY=your_key
```

### Hugging Face

```env
HUGGINGFACE_API_KEY=your_key
```

No additional Composer packages are required.

---

## REST API

Includes authenticated REST endpoints for:

- Authentication
- Bookings
- Picklists
- Documents
- Uploads
- Customers
- Products
- Prices
- Discounts

Authentication uses Laravel Sanctum Bearer Tokens.

---

## Security

- LDAP Authentication
- Role-Based Authorization
- Laravel Sanctum
- CSRF Protection
- Login Rate Limiting
- Audit Logging
- Database Sessions
- Booking Lock After Confirmation

---

## Performance Optimizations

- Optimized Livewire queries
- Eager loading
- Database indexes
- Reduced SQL function calls
- Faster History page
- PHP-side calculations
- Configurable cache/session drivers
- Optimized application boot process

---

## Analytics

- Dashboard KPIs
- Revenue summaries
- Monthly analytics
- Transaction counts
- Average order values
- Excel exports
- Advanced filters
- Live dashboard clock

---

## Notifications

Database notifications for:

- Booking Created
- Picklist Created
- Document Generated
- Document Exported
- Aging Overdue Alerts

---

## Database Objects

Includes:

- Stored Procedures
- Database Functions
- SQL Views

Unused legacy database objects have been removed for improved maintainability.

---

## Deployment

```bash
composer install --no-dev --optimize-autoloader

php artisan migrate --force

php artisan optimize:clear

php artisan config:cache

php artisan route:cache

php artisan view:cache
```

---

## Documentation

Additional documentation included with the project:

- `README.md`
- `SETUP_README.md`
- `AI_INTEGRATION_GUIDE.md`
- `API_DOCUMENTATION.md`
- `PERFORMANCE_PATCH_NOTES.md`
- `OPTIMIZATION_NOTES.md`
- `DATABASE_OBJECT_AUDIT.md`
- `ANALYTICS_FILTER_EXPORT_PATCH_NOTES.md`

---

## License

Internal software developed for **Co Ban Kiat Hardware, Inc.**

## npm install
## npm run build
