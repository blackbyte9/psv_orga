<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('contact_partner', function (Blueprint $table) {
            $table->foreignId('contact_id')->constrained('contacts')->cascadeOnDelete();
            $table->foreignId('partner_id')->constrained('contacts')->cascadeOnDelete();
            $table->unique(['contact_id', 'partner_id']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('contact_partner')->exists()) {
            throw new RuntimeException('Partner relationships exist; this migration cannot be safely reversed.');
        }

        Schema::dropIfExists('contact_partner');
    }
};
