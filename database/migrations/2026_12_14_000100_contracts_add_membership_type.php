<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('membership_contracts', function (Blueprint $table) {
            $table->foreignId('membership_type_id')->nullable()->after('holder_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('membership_contracts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('membership_type_id');
        });
    }
};
