<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tbl_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('so_number')->unique();
            $table->string('do_number')->unique()->nullable();
            $table->string('sales_organization', 10);
            $table->foreignId('pillar_id')->constrained('tbl_pillars')->restrictOnDelete();
            $table->string('transaction_code', 10)->default('XFRO'); // XFRO|VA01|1XX
            $table->foreignId('customer_id')->nullable()->constrained('tbl_customers')->nullOnDelete(); // Sold-To customer
            $table->foreignId('ship_to_customer_id')->nullable()->constrained('tbl_customers')->nullOnDelete(); // Ship-To customer
            $table->string('customer_reference', 100)->nullable();
            $table->string('storage_location', 20);
            $table->string('status', 20)->default('pending'); // pending|booked|in_queue|completed|cancelled
            $table->foreignId('upload_batch_id')->nullable()->constrained('tbl_upload_batches')->nullOnDelete();
            $table->foreignId('created_by')->constrained('tbl_users')->cascadeOnDelete();
            $table->timestamp('booked_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('sales_organization');
            $table->index('pillar_id');
            $table->index('customer_id');
            $table->index('ship_to_customer_id');
        });
    }
    public function down(): void { Schema::dropIfExists('tbl_bookings'); }
};
