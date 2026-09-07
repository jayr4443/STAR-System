<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tbl_picklists', function (Blueprint $table) {
            $table->id();
            $table->string('picklist_number')->unique(); // PL-YYYYMMDD-XXXX
            $table->foreignId('booking_id')->constrained('tbl_bookings')->cascadeOnDelete();
            $table->string('do_number', 100);
            $table->foreignId('created_by')->constrained('tbl_users')->cascadeOnDelete();
            $table->string('status', 20)->default('draft'); // draft|printed|completed
            $table->timestamp('printed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('do_number');
            $table->index('status');
        });
    }
    public function down(): void { Schema::dropIfExists('tbl_picklists'); }
};
