<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn(['weight_kg', 'height_cm', 'riding_experience']);
        });

        Schema::table('contact_guardian', function (Blueprint $table) {
            $table->boolean('is_household')->default(false)->after('is_legal_guardian');
        });
    }

    public function down(): void
    {
        Schema::table('contact_guardian', function (Blueprint $table) {
            $table->dropColumn('is_household');
        });

        Schema::table('contacts', function (Blueprint $table) {
            $table->unsignedSmallInteger('weight_kg')->nullable();
            $table->unsignedSmallInteger('height_cm')->nullable();
            $table->string('riding_experience')->nullable();
        });
    }
};
