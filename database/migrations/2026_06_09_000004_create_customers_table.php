<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tbl_customers', function (Blueprint $table) {
            $table->id();
            $table->string('acct_group', 50)->default('Sold-to Party');
            $table->string('company', 20)->nullable();
            $table->foreignId('pillar_id')->nullable()->constrained('tbl_pillars')->nullOnDelete();
            $table->unsignedBigInteger('bp_code')->nullable();
            $table->string('title', 50)->nullable();
            $table->string('name', 255);
            $table->string('address', 500)->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->string('tax_id', 50)->nullable();
            $table->string('payment_terms', 100)->nullable();
            $table->string('payment_method', 50)->nullable();
            $table->string('acct_at_customer', 50)->nullable();
            $table->string('region', 100)->nullable();
            $table->string('province', 100)->nullable();
            $table->string('city_municipality', 100)->nullable();
            $table->string('sales_agent_code', 20)->nullable();
            $table->string('sales_agent_name', 100)->nullable();
            $table->string('contact_person', 100)->nullable();
            $table->string('mobile_number', 50)->nullable();
            $table->string('tel_number', 50)->nullable();
            $table->string('email_address', 150)->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('bp_code');
            $table->index('pillar_id');
            $table->index('name');
        });
    }

    public function down(): void { Schema::dropIfExists('tbl_customers'); }
};
