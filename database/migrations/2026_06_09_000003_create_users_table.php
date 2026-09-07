<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tbl_users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique()->nullable();
            $table->string('username')->unique()->nullable();
            $table->string('company')->nullable();
            $table->string('position')->nullable();
            $table->string('department')->nullable();
            $table->string('employee_id')->nullable();
            $table->foreignId('role_id')->nullable()->constrained('tbl_roles')->nullOnDelete();
            // LdapRecord sync columns
            $table->string('guid')->unique()->nullable();
            $table->string('domain')->nullable();
            $table->boolean('is_active')->default(true); // ADD THIS LINE
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('tbl_users'); }
};