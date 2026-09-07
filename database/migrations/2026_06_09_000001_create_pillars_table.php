<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_pillars', function (Blueprint $table) {
            $table->id();
            $table->string('pillar_number', 10)->unique();
            $table->string('pillar_name', 100);
            $table->string('pillar_key', 50)->unique(); // e.g. gentrade_20
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // Seed default pillars
        DB::table('tbl_pillars')->insert([
            ['pillar_number' => '10', 'pillar_name' => '10 – NM Consign',  'pillar_key' => 'new_market_10',  'is_active' => true, 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['pillar_number' => '20', 'pillar_name' => '20 – Gentrade',    'pillar_key' => 'gentrade_20',    'is_active' => true, 'sort_order' => 2, 'created_at' => now(), 'updated_at' => now()],
            ['pillar_number' => '70', 'pillar_name' => '70 – New Market',  'pillar_key' => 'new_market_70',  'is_active' => true, 'sort_order' => 3, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_pillars');
    }
};
