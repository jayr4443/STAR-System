<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Aging (Accounts Receivable) module for CMCU — Credit Management &
 * Collections Unit.
 *
 * Columns mirror the customer-provided aging report layout
 * (aging_1XX_as_of_*.xlsx): CUSTOMER CODE, INVOICE/DR NO., INVOICE/DR DATE,
 * TERMS IN DAYS, AGE, DAYS OVER, the five bucket columns, PILLAR, SALESMAN,
 * REMAINING AMOUNT, ORIGINAL INVOICE AMOUNT, AGING BUCKET, etc.
 *
 * bp_code / customer_id: bp_code is the raw code from the source file;
 * customer_id is resolved (nullable) against tbl_customers.id for a
 * proper foreign key + relational lookups.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_aging', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('bp_code');
            $table->foreignId('customer_id')->nullable()
                ->constrained('tbl_customers')->nullOnDelete();
            $table->string('customer_name', 255)->nullable();

            $table->string('special_gl', 20)->nullable();
            $table->string('invoice_no', 50);
            $table->date('invoice_date')->nullable();
            $table->unsignedSmallInteger('terms_days')->default(30);

            $table->integer('age')->default(0)->comment('Days since invoice date (recomputed by sp_recalculate_aging)');
            $table->integer('days_over')->default(0)->comment('Days past due = age - terms_days, floor 0');

            $table->decimal('not_yet_due', 15, 2)->default(0);
            $table->decimal('bucket_1_15', 15, 2)->default(0);
            $table->decimal('bucket_16_30', 15, 2)->default(0);
            $table->decimal('bucket_31_45', 15, 2)->default(0);
            $table->decimal('bucket_46_60', 15, 2)->default(0);
            $table->decimal('bucket_61_plus', 15, 2)->default(0);
            $table->string('aging_bucket', 20)->nullable()
                ->comment('NOT YET DUE | 1 TO 15 | 16 TO 30 | 31 TO 45 | 46 TO 60 | 61 AND ABOVE');

            $table->foreignId('pillar_id')->nullable()->constrained('tbl_pillars')->nullOnDelete();
            $table->string('profit_center', 30)->nullable();
            $table->string('profit_center_desc', 150)->nullable();
            $table->string('salesman_code', 30)->nullable();
            $table->string('salesman_name', 150)->nullable();
            $table->string('team', 100)->nullable();
            $table->string('assignment_field', 100)->nullable();
            $table->string('company_code', 20)->nullable();

            $table->string('original_invoice', 50)->nullable();
            $table->date('orig_invoice_date')->nullable();
            $table->string('delivery_order_no', 50)->nullable();

            $table->decimal('remaining_amount', 15, 2)->default(0);
            $table->decimal('original_invoice_amount', 15, 2)->default(0);

            $table->text('text_remarks')->nullable();
            $table->string('reference', 100)->nullable();
            $table->string('entry', 50)->nullable()->comment('e.g. NON-MIGRATION');

            $table->foreignId('upload_batch_id')->nullable()
                ->constrained('tbl_upload_batches')->nullOnDelete();
            $table->foreignId('uploaded_by')->nullable()
                ->constrained('tbl_users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->boolean('notified_overdue')->default(false)
                ->comment('Set true once CMCU has been notified this invoice is past due; reset when paid/re-aged');

            $table->timestamps();

            $table->index(['bp_code', 'aging_bucket'], 'idx_aging_bp_bucket');
            $table->index(['customer_id'], 'idx_aging_customer');
            $table->index(['pillar_id', 'aging_bucket'], 'idx_aging_pillar_bucket');
            $table->unique(['invoice_no', 'bp_code'], 'uq_aging_invoice_bp');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_aging');
    }
};
