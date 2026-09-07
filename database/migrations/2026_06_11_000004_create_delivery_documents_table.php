<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tbl_delivery_documents', function (Blueprint $table) {
            $table->id();
            $table->string('document_number')->unique();  // DLV-YYYYMMDD-XXXX or DR-YYYYMMDD-XXXX
            $table->foreignId('booking_id')->constrained('tbl_bookings')->cascadeOnDelete();
            $table->foreignId('picklist_id')->nullable()->constrained('tbl_picklists')->nullOnDelete();
            $table->string('type', 30);       // deliverable | dr_document
            $table->string('do_number', 100)->nullable();
            $table->string('so_number', 100);
            $table->string('sold_to', 100);
            $table->string('ship_to', 100)->nullable();
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->foreignId('generated_by')->constrained('tbl_users')->cascadeOnDelete();
            $table->string('status', 20)->default('generated'); // generated|printed|exported|completed
            $table->string('file_path')->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->timestamp('exported_at')->nullable();
            $table->timestamps();
            $table->index(['booking_id', 'type']);
            $table->index('status');
        });
    }
    public function down(): void { Schema::dropIfExists('tbl_delivery_documents'); }
};
