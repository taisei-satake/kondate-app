<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('dishes', function (Blueprint $table) {
            $table->boolean('is_spring')->default(false);
            $table->boolean('is_summer')->default(false);
            $table->boolean('is_autumn')->default(false);
            $table->boolean('is_winter')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dishes', function (Blueprint $table) {
            $table->dropColumn(['is_spring', 'is_summer', 'is_autumn', 'is_winter']);
        });
    }
};
